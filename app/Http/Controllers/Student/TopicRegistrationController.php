<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Major;
use App\Models\ProjectPeriod;
use App\Models\ResearchField;
use App\Models\Topic;
use App\Models\TopicRegistration;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TopicRegistrationController extends Controller
{
    public function index(Request $request)
    {
        $student = Auth::user();
        $periods = ProjectPeriod::orderByDesc('id')->get();

        $selectedPeriodId = $request->filled('period_id')
            ? $request->period_id
            : ($periods->first()->id ?? null);

        // 1. Lời mời tham gia nhóm đang chờ sinh viên này phản hồi
        $pendingInvitations = TopicRegistration::with(['topic.lecturer', 'topic.department', 'period', 'members', 'leader'])
            ->where('status', 'inviting')
            ->whereHas('members', function ($q) use ($student) {
                $q->where('users.id', $student->id)
                  ->where('topic_registration_members.status', 'invited');
            })
            ->when($selectedPeriodId, fn($q) => $q->where('project_period_id', $selectedPeriodId))
            ->latest()
            ->get();

        // 2. Các đăng ký mà sinh viên này đã xác nhận tham gia (hoặc làm nhóm trưởng)
        $myRegistrations = TopicRegistration::with(['topic.lecturer', 'topic.department', 'topic.major', 'period', 'members', 'leader'])
            ->whereHas('members', function ($q) use ($student) {
                $q->where('users.id', $student->id)
                  ->where('topic_registration_members.status', 'accepted');
            })
            ->when($selectedPeriodId, fn($q) => $q->where('project_period_id', $selectedPeriodId))
            ->latest()
            ->get();

        $activeRegistration = $myRegistrations->whereIn('status', ['inviting', 'pending', 'approved'])->first();
        $isLockedFromRegistering = $activeRegistration !== null || $pendingInvitations->isNotEmpty();

        // 3. Danh sách đề tài đã được Bộ môn phê duyệt
        $query = Topic::with(['period', 'department', 'major', 'researchField', 'lecturer'])
            ->where('status', 'approved');

        if ($selectedPeriodId) {
            $query->where('project_period_id', $selectedPeriodId);
        }

        if ($request->filled('search')) {
            $kw = trim($request->search);
            $query->where(function ($q) use ($kw) {
                $q->where('title', 'like', "%{$kw}%")
                  ->orWhere('code', 'like', "%{$kw}%");
            });
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('major_id')) {
            $query->where(function ($q) use ($request) {
                $q->where('major_id', $request->major_id)
                  ->orWhereNull('major_id');
            });
        }

        if ($request->filled('lecturer_id')) {
            $query->where('lecturer_id', $request->lecturer_id);
        }

        $topics = $query->latest()->paginate(12)->withQueryString();

       if ($request->boolean('only_available')) {
          $topics->setCollection(
              $topics->getCollection()->filter(fn($t) => !$t->isTaken())
          );
      }

        $departments = Department::all();
        $majors = Major::all();
        $researchFields = ResearchField::all();
        $lecturers = User::whereIn('role', ['lecturer', 'department_head'])->orderBy('name')->get();

        return view('student.topics.index', compact(
            'topics',
            'periods',
            'selectedPeriodId',
            'pendingInvitations',
            'myRegistrations',
            'activeRegistration',
            'isLockedFromRegistering',
            'departments',
            'majors',
            'researchFields',
            'lecturers'
        ));
    }

    public function store(Request $request, Topic $topic)
    {
        $student = Auth::user();

        if ($student->role !== 'student') {
            return back()->with('error', 'Chỉ tài khoản Sinh viên mới có thể thực hiện đăng ký đề tài!');
        }

        if ($topic->status !== 'approved') {
            return back()->with('error', 'Đề tài này chưa được Bộ môn phê duyệt nên chưa thể đăng ký.');
        }

        $request->validate([
            'note' => 'nullable|string|max:1000',
            'teammates' => 'nullable|array',
            'teammates.*' => 'nullable|string|max:100',
        ]);

        $memberUsers = collect([$student]);
        $rawTeammates = array_filter(array_map('trim', $request->input('teammates', [])));

        foreach ($rawTeammates as $identifier) {
            $mate = User::where('role', 'student')
                ->where(function ($q) use ($identifier) {
                    $q->where('email', $identifier);
                    if (Schema::hasColumn('users', 'student_code')) {
                        $q->orWhere('student_code', $identifier);
                    }
                    if (Schema::hasColumn('users', 'code')) {
                        $q->orWhere('code', $identifier);
                    }
                    if (Schema::hasColumn('users', 'user_code')) {
                        $q->orWhere('user_code', $identifier);
                    }
                })
                ->first();

            if (!$mate) {
                return back()->with('error', "Không tìm thấy sinh viên có MSSV hoặc Email: '{$identifier}'.");
            }

            if ($mate->status !== 'active') {
                return back()->with('error', "Tài khoản sinh viên {$mate->name} đang bị khóa, không thể thêm vào nhóm.");
            }

            if ($memberUsers->contains('id', $mate->id)) {
                return back()->with('error', "Sinh viên {$mate->name} bị trùng lặp trong danh sách thành viên.");
            }

            $memberUsers->push($mate);
        }

        if ($memberUsers->count() > $topic->max_students) {
            return back()->with('error', "Đề tài [{$topic->code}] chỉ cho phép tối đa {$topic->max_students} sinh viên.");
        }

        // Kiểm tra từng thành viên xem đã đăng ký hoặc đang có lời mời nhóm khác chưa
        foreach ($memberUsers as $m) {
            $alreadyInvolved = TopicRegistration::where('project_period_id', $topic->project_period_id)
                ->whereIn('status', ['inviting', 'pending', 'approved'])
                ->whereHas('members', function ($q) use ($m) {
                    $q->where('users.id', $m->id)
                      ->whereIn('topic_registration_members.status', ['accepted', 'invited']);
                })
                ->exists();

            if ($alreadyInvolved) {
                return back()->with('error', "Sinh viên {$m->name} ({$m->email}) đã đăng ký đề tài khác hoặc đang có lời mời vào nhóm khác trong đợt này!");
            }
        }

        $isGroup = $memberUsers->count() > 1;
        $initialStatus = $isGroup ? 'inviting' : 'pending';

     try {
          DB::transaction(function () use ($topic, $student, $memberUsers, $request, $initialStatus) {
              $lockedTopic = Topic::where('id', $topic->id)->lockForUpdate()->first();

              if ($lockedTopic->isTaken()) {
                  throw new \RuntimeException("Rất tiếc! Đề tài [{$lockedTopic->code}] đã có sinh viên/nhóm khác đăng ký trước rồi.");
              }

              $registration = TopicRegistration::create([
                  'topic_id' => $lockedTopic->id,
                  'project_period_id' => $lockedTopic->project_period_id,
                  'leader_id' => $student->id,
                  'note' => $request->note,
                  'status' => $initialStatus,
              ]);

              foreach ($memberUsers as $index => $m) {
                  $registration->members()->attach($m->id, [
                      'is_leader' => ($index === 0),
                      'status' => ($index === 0) ? 'accepted' : 'invited',
                  ]);
              }
          });
      } catch (\RuntimeException $e) {
          return back()->with('error', $e->getMessage());
      }
        $msg = $isGroup
            ? "Đã tạo nhóm đăng ký đề tài [{$topic->code}] và gửi lời mời! Khi các thành viên đăng nhập bấm xác nhận, hệ thống sẽ tự động chuyển đơn lên Giảng viên duyệt."
            : "Đã gửi đăng ký đề tài [{$topic->code}] thành công! Vui lòng chờ Giảng viên hướng dẫn xác nhận.";

        return back()->with('success', $msg);
    }

    // Thành viên được mời bấm Đồng ý hoặc Từ chối vào nhóm
    public function respondInvitation(Request $request, TopicRegistration $registration)
    {
        $student = Auth::user();
        $request->validate([
            'decision' => 'required|in:accept,decline',
        ]);

        if ($registration->status !== 'inviting') {
            return back()->with('error', 'Lời mời nhóm này không còn hiệu lực.');
        }

        $memberPivot = $registration->members()->where('users.id', $student->id)->first();
        if (!$memberPivot || $memberPivot->pivot->status !== 'invited') {
            return back()->with('error', 'Bạn không có lời mời đang chờ xử lý ở nhóm này.');
        }

        if ($request->decision === 'accept') {
            $registration->members()->updateExistingPivot($student->id, ['status' => 'accepted']);

            $hasStillInvited = $registration->members()->wherePivot('status', 'invited')->exists();
            $hasDeclined = $registration->members()->wherePivot('status', 'declined')->exists();

            if (!$hasStillInvited && !$hasDeclined) {
                $registration->update(['status' => 'pending']);
                return back()->with('success', "Bạn đã đồng ý tham gia nhóm! Tất cả thành viên đã xác nhận nên đăng ký đề tài [{$registration->topic->code}] đã tự động gửi lên Giảng viên duyệt.");
            }

            return back()->with('success', 'Bạn đã xác nhận tham gia nhóm thành công!');
        }

        // Từ chối lời mời
        $registration->members()->updateExistingPivot($student->id, ['status' => 'declined']);
        return back()->with('success', 'Bạn đã từ chối lời mời tham gia nhóm.');
    }

    // Nhóm trưởng chốt danh sách các thành viên đã xác nhận để gửi thẳng lên Giảng viên
    public function submitNow(TopicRegistration $registration)
    {
        if ($registration->leader_id !== Auth::id()) {
            abort(403, 'Chỉ nhóm trưởng mới có quyền thực hiện thao tác này.');
        }

        if ($registration->status !== 'inviting') {
            return back()->with('error', 'Đơn đăng ký này đã được gửi đi rồi.');
        }

        // Hủy các lời mời chưa phản hồi để trả lại chỗ trống
        DB::table('topic_registration_members')
            ->where('topic_registration_id', $registration->id)
            ->where('status', 'invited')
            ->update(['status' => 'declined', 'updated_at' => now()]);

        $registration->update(['status' => 'pending']);

        return back()->with('success', "Đã chốt danh sách thành viên xác nhận và gửi đề tài [{$registration->topic->code}] lên Giảng viên duyệt!");
    }

    public function cancel(TopicRegistration $registration)
    {
        if ($registration->leader_id !== Auth::id()) {
            abort(403, 'Chỉ trưởng nhóm mới có quyền hủy đăng ký.');
        }

        if (!in_array($registration->status, ['inviting', 'pending'])) {
            return back()->with('error', 'Không thể hủy đăng ký đã được Giảng viên xử lý.');
        }

        $code = $registration->topic->code ?? '';
        $registration->delete();

        return back()->with('success', "Đã hủy đăng ký đề tài [{$code}]. Bạn có thể chọn đăng ký đề tài khác.");
    }
}