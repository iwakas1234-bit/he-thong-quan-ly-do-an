<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Major;
use App\Models\ProjectPeriod;
use App\Models\ResearchField;
use App\Models\Topic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TopicController extends Controller
{
    private array $allowedExtensions = [
        'php', 'doc', 'docx', 'pdf', 'zip', 'rar', '7z', 'txt', 'xls', 'xlsx', 'ppt', 'pptx'
    ];

    public function index(Request $request)
    {
        $user = Auth::user();

        $query = Topic::with(['period', 'department', 'major', 'researchField', 'approver'])
            ->where('lecturer_id', $user->id);

        if ($request->filled('search')) {
            $kw = trim($request->search);
            $query->where(function ($q) use ($kw) {
                $q->where('title', 'like', "%{$kw}%")
                  ->orWhere('code', 'like', "%{$kw}%");
            });
        }

        if ($request->filled('period_id')) {
            $query->where('project_period_id', $request->period_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $topics = $query->latest()->paginate(12)->withQueryString();

        $stats = [
            'total' => Topic::where('lecturer_id', $user->id)->count(),
            'pending' => Topic::where('lecturer_id', $user->id)->where('status', 'pending')->count(),
            'approved' => Topic::where('lecturer_id', $user->id)->where('status', 'approved')->count(),
            'rejected' => Topic::where('lecturer_id', $user->id)->where('status', 'rejected')->count(),
            'cancelled' => Topic::where('lecturer_id', $user->id)->where('status', 'cancelled')->count(),
        ];

        $periods = ProjectPeriod::orderByDesc('id')->get();
        $departments = Department::all();
        $majors = Major::all();
        $researchFields = ResearchField::all();

        return view('lecturer.topics.index', compact(
            'topics', 'stats', 'periods', 'departments', 'majors', 'researchFields'
        ));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $allowed = $this->allowedExtensions;

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'project_period_id' => 'required|exists:project_periods,id',
            'department_id' => 'nullable|exists:departments,id',
            'major_id' => 'nullable|exists:majors,id',
            'research_field_id' => 'nullable|exists:research_fields,id',
            'max_students' => 'required|integer|min:1|max:5',
            'description' => 'nullable|string',
            'requirements' => 'nullable|string',
            'action_type' => 'required|in:submit,draft',
            'attachment' => [
                'nullable',
                'file',
                'max:20480', // 20MB
                function ($attribute, $value, $fail) use ($allowed) {
                    $ext = strtolower($value->getClientOriginalExtension());
                    if (!in_array($ext, $allowed)) {
                        $fail('Định dạng tệp không hỗ trợ. Chỉ chấp nhận: ' . implode(', ', $allowed) . '.');
                    }
                },
            ],
        ], [
            'title.required' => 'Vui lòng nhập tên đề tài.',
            'project_period_id.required' => 'Vui lòng chọn đợt đồ án / thực tập.',
            'attachment.max' => 'Dung lượng tệp đính kèm tối đa là 20MB.',
        ]);

        $deptId = $data['department_id'] ?: $user->department_id;
        if (!$deptId) {
            return back()->withInput()->with('error', 'Tài khoản của bạn chưa được gán Bộ môn. Vui lòng chọn Bộ môn tiếp nhận đề tài!');
        }

        $attachmentPath = null;
        $attachmentName = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attachmentName = $file->getClientOriginalName();
            $attachmentPath = $file->store('topic_attachments');
        }

        do {
            $code = 'DT' . date('y') . '-' . Str::upper(Str::random(4));
        } while (Topic::where('code', $code)->exists());

        $status = ($data['action_type'] === 'draft') ? 'draft' : 'pending';

        Topic::create([
            'code' => $code,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'requirements' => $data['requirements'] ?? null,
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
            'project_period_id' => $data['project_period_id'],
            'department_id' => $deptId,
            'major_id' => $data['major_id'] ?? null,
            'research_field_id' => $data['research_field_id'] ?? null,
            'lecturer_id' => $user->id,
            'max_students' => $data['max_students'],
            'status' => $status,
        ]);

        $msg = $status === 'pending'
            ? "Đã đề xuất đề tài [{$code}] và gửi lên Bộ môn chờ phê duyệt!"
            : "Đã lưu bản nháp đề tài [{$code}].";

        return back()->with('success', $msg);
    }

    public function update(Request $request, Topic $topic)
    {
        if ($topic->lecturer_id !== Auth::id()) {
            abort(403);
        }

        if ($topic->status === 'approved') {
            return back()->with('error', 'Đề tài đã được Bộ môn phê duyệt, không thể tự ý chỉnh sửa!');
        }

        $allowed = $this->allowedExtensions;
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'project_period_id' => 'required|exists:project_periods,id',
            'department_id' => 'required|exists:departments,id',
            'major_id' => 'nullable|exists:majors,id',
            'research_field_id' => 'nullable|exists:research_fields,id',
            'max_students' => 'required|integer|min:1|max:5',
            'description' => 'nullable|string',
            'requirements' => 'nullable|string',
            'action_type' => 'required|in:submit,draft',
            'remove_attachment' => 'nullable|boolean',
            'attachment' => [
                'nullable',
                'file',
                'max:20480',
                function ($attribute, $value, $fail) use ($allowed) {
                    $ext = strtolower($value->getClientOriginalExtension());
                    if (!in_array($ext, $allowed)) {
                        $fail('Định dạng tệp không hỗ trợ. Chỉ chấp nhận: ' . implode(', ', $allowed) . '.');
                    }
                },
            ],
        ], [
            'attachment.max' => 'Dung lượng tệp đính kèm tối đa là 20MB.',
        ]);

        $attachmentPath = $topic->attachment_path;
        $attachmentName = $topic->attachment_name;

        if ($request->boolean('remove_attachment')) {
            if ($attachmentPath && Storage::exists($attachmentPath)) {
                Storage::delete($attachmentPath);
            }
            $attachmentPath = null;
            $attachmentName = null;
        }

        if ($request->hasFile('attachment')) {
            if ($attachmentPath && Storage::exists($attachmentPath)) {
                Storage::delete($attachmentPath);
            }
            $file = $request->file('attachment');
            $attachmentName = $file->getClientOriginalName();
            $attachmentPath = $file->store('topic_attachments');
        }

        $newStatus = ($data['action_type'] === 'draft') ? 'draft' : 'pending';

        $topic->update([
            'title' => $data['title'],
            'project_period_id' => $data['project_period_id'],
            'department_id' => $data['department_id'],
            'major_id' => $data['major_id'] ?? null,
            'research_field_id' => $data['research_field_id'] ?? null,
            'max_students' => $data['max_students'],
            'description' => $data['description'] ?? null,
            'requirements' => $data['requirements'] ?? null,
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
            'status' => $newStatus,
            'reject_reason' => ($newStatus === 'pending') ? null : $topic->reject_reason,
        ]);

        $msg = $newStatus === 'pending'
            ? "Đã cập nhật và gửi đề tài [{$topic->code}] lên Bộ môn duyệt!"
            : "Đã lưu cập nhật bản nháp [{$topic->code}].";

        return back()->with('success', $msg);
    }

    public function submitForApproval(Topic $topic)
    {
        if ($topic->lecturer_id !== Auth::id()) {
            abort(403);
        }

        if ($topic->status === 'approved') {
            return back()->with('error', 'Đề tài này đã được duyệt rồi.');
        }

        $topic->update([
            'status' => 'pending',
            'reject_reason' => null,
        ]);

        return back()->with('success', "Đã gửi đề tài [{$topic->code}] lên Bộ môn chờ phê duyệt.");
    }

    public function destroy(Topic $topic)
    {
        if ($topic->lecturer_id !== Auth::id()) {
            abort(403);
        }

        if ($topic->status === 'approved') {
            return back()->with('error', 'Không thể xóa đề tài đã được Bộ môn phê duyệt!');
        }

        if ($topic->attachment_path && Storage::exists($topic->attachment_path)) {
            Storage::delete($topic->attachment_path);
        }

        $topic->delete();
        return back()->with('success', 'Đã xóa đề tài thành công.');
    }

    // Giảng viên hủy đề tài sau khi đã được duyệt hoặc đã có sinh viên đăng ký
    public function cancel(Request $request, Topic $topic)
    {
        if ($topic->lecturer_id !== Auth::id()) {
            abort(403);
        }

        if ($topic->status !== 'approved') {
            return back()->with('error', 'Chỉ có thể thực hiện hủy đối với đề tài đang ở trạng thái Đã phê duyệt.');
        }

        $request->validate([
            'cancel_reason' => 'required|string|max:1000',
        ], [
            'cancel_reason.required' => 'Vui lòng nhập lý do hủy đề tài để thông báo cho sinh viên và Bộ môn.',
        ]);

        // Kiểm tra xem có nhóm nào đã được chấm điểm chưa
        $hasGrades = $topic->registrations()
            ->whereHas('grades')
            ->exists();

        if ($hasGrades) {
            return back()->with('error', 'Đề tài này đã có dữ liệu chấm điểm, không thể hủy! Vui lòng liên hệ Trưởng Bộ môn nếu cần xử lý.');
        }

        DB::transaction(function () use ($topic, $request) {
            $reason = trim($request->cancel_reason);

            // 1. Chuyển trạng thái đề tài sang Đã hủy
            $topic->update([
                'status' => 'cancelled',
                'cancel_reason' => $reason,
                'cancelled_at' => now(),
            ]);

            // 2. Hủy các lượt đăng ký đang giữ chỗ (inviting / pending / approved) để giải phóng cho SV đăng ký đề tài khác
            $activeRegs = $topic->registrations()
                ->whereIn('status', ['inviting', 'pending', 'approved'])
                ->get();

            foreach ($activeRegs as $reg) {
                $reg->update([
                    'status' => 'cancelled',
                    'reject_reason' => "Giảng viên đã hủy đề tài [{$topic->code}]. Lý do: {$reason}",
                    'reviewed_at' => now(),
                ]);

                // Đóng luôn các yêu cầu rời nhóm đang chờ (nếu có)
                $reg->leaveRequests()->where('status', 'pending')->update([
                    'status' => 'approved',
                    'lecturer_note' => 'Tự động đóng do giảng viên hủy đề tài.',
                    'reviewed_at' => now(),
                ]);
            }
        });

        return back()->with('success', "Đã hủy đề tài [{$topic->code}] và giải phóng các sinh viên liên quan (nếu có) để đăng ký đề tài khác.");
    }

    // Tải file đính kèm của đề tài (dùng chung cho GV, Bộ môn, Admin & SV)
    public function downloadAttachment(Topic $topic)
    {
        if (!$topic->attachment_path || !Storage::exists($topic->attachment_path)) {
            return back()->with('error', 'Đề tài này không có file đính kèm hoặc file đã bị xóa.');
        }

        return Storage::download($topic->attachment_path, $topic->attachment_name);
    }
}