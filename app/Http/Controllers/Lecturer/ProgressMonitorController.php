<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\ProgressMilestone;
use App\Models\ProgressReport;
use App\Models\ProjectPeriod;
use App\Models\TopicRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProgressMonitorController extends Controller
{
    public function index(Request $request)
    {
        $lecturer = Auth::user();

        $query = TopicRegistration::with([
                'topic',
                'period',
                'acceptedMembers',
                'progressReports.submitter',
            ])
            ->where('status', 'approved')
            ->whereHas('topic', fn($q) => $q->where('lecturer_id', $lecturer->id));

        if ($request->filled('period_id')) {
            $query->where('project_period_id', $request->period_id);
        }

        if ($request->filled('search')) {
            $kw = trim($request->search);
            $query->where(function ($q) use ($kw) {
                $q->whereHas('topic', fn($tq) => $tq->where('title', 'like', "%{$kw}%")->orWhere('code', 'like', "%{$kw}%"))
                  ->orWhereHas('acceptedMembers', fn($mq) => $mq->where('name', 'like', "%{$kw}%")->orWhere('email', 'like', "%{$kw}%"));
            });
        }

        $groups = $query->latest()->get();
        $periods = ProjectPeriod::orderByDesc('id')->get();

        // Danh sách các mốc tiến độ Giảng viên đã tạo
        $milestones = ProgressMilestone::with(['period', 'registration.topic'])
            ->where('lecturer_id', $lecturer->id)
            ->when($request->filled('period_id'), fn($q) => $q->where('project_period_id', $request->period_id))
            ->orderBy('deadline')
            ->orderBy('id')
            ->get();

        $pendingReportsCount = ProgressReport::where('status', 'pending')
            ->whereHas('registration.topic', fn($q) => $q->where('lecturer_id', $lecturer->id))
            ->count();

        return view('lecturer.progress.index', compact(
            'groups',
            'periods',
            'milestones',
            'pendingReportsCount'
        ));
    }

    public function storeMilestone(Request $request)
    {
        $lecturer = Auth::user();

        $data = $request->validate([
            'project_period_id' => 'required|exists:project_periods,id',
            'topic_registration_id' => 'nullable|exists:topic_registrations,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:3000',
            'target_percent' => 'required|integer|min:1|max:100',
            'deadline' => 'nullable|date',
        ], [
            'project_period_id.required' => 'Vui lòng chọn đợt đồ án.',
            'title.required' => 'Vui lòng nhập tên mốc / giai đoạn nộp bài.',
        ]);

        // Nếu chọn giao riêng cho 1 nhóm, kiểm tra nhóm đó có thuộc GV này không
        if (!empty($data['topic_registration_id'])) {
            $reg = TopicRegistration::with('topic')->findOrFail($data['topic_registration_id']);
            if ($reg->topic->lecturer_id !== $lecturer->id) {
                abort(403);
            }
            $data['project_period_id'] = $reg->project_period_id;
        }

        ProgressMilestone::create([
            'lecturer_id' => $lecturer->id,
            'project_period_id' => $data['project_period_id'],
            'topic_registration_id' => $data['topic_registration_id'] ?? null,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'target_percent' => $data['target_percent'],
            'deadline' => $data['deadline'] ?? null,
        ]);

        return back()->with('success', "Đã tạo mốc nộp bài [{$data['title']}] cho sinh viên!");
    }

    public function updateMilestone(Request $request, ProgressMilestone $milestone)
    {
        if ($milestone->lecturer_id !== Auth::id()) {
            abort(403);
        }

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:3000',
            'target_percent' => 'required|integer|min:1|max:100',
            'deadline' => 'nullable|date',
        ]);

        $milestone->update([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'target_percent' => $data['target_percent'],
            'deadline' => $data['deadline'] ?? null,
        ]);

        return back()->with('success', "Đã cập nhật mốc tiến độ [{$milestone->title}].");
    }

    public function destroyMilestone(ProgressMilestone $milestone)
    {
        if ($milestone->lecturer_id !== Auth::id()) {
            abort(403);
        }

        $milestone->delete();
        return back()->with('success', 'Đã xóa mốc tiến độ.');
    }

    public function review(Request $request, ProgressReport $report)
    {
        $registration = $report->registration;
        if (!$registration || $registration->topic->lecturer_id !== Auth::id()) {
            abort(403);
        }

        $data = $request->validate([
            'status' => 'required|in:approved,revision_required',
            'progress_percent' => 'required|integer|min:0|max:100',
            'lecturer_feedback' => 'nullable|string|max:2000',
        ]);

        if ($data['status'] === 'revision_required' && empty(trim($data['lecturer_feedback'] ?? ''))) {
            return back()->with('error', 'Vui lòng nhập nội dung góp ý khi yêu cầu sinh viên chỉnh sửa!');
        }

        $report->update([
            'status' => $data['status'],
            'progress_percent' => $data['progress_percent'],
            'lecturer_feedback' => $data['lecturer_feedback'] ?? null,
            'reviewed_at' => now(),
        ]);

        if ($data['status'] === 'approved') {
            $registration->update([
                'current_progress' => $data['progress_percent'],
            ]);
        }

        $msg = $data['status'] === 'approved'
            ? "Đã xác nhận đạt báo cáo tiến độ ({$data['progress_percent']}%) cho nhóm [{$registration->topic->code}]."
            : "Đã gửi yêu cầu chỉnh sửa báo cáo cho nhóm [{$registration->topic->code}].";

        return back()->with('success', $msg);
    }
}