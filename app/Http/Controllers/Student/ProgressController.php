<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ProgressMilestone;
use App\Models\ProgressReport;
use App\Models\TopicRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ProgressController extends Controller
{
    private array $allowedExtensions = [
        'pdf', 'doc', 'docx', 'zip', 'rar', '7z', 'php', 'ppt', 'pptx', 'xls', 'xlsx', 'txt'
    ];

    public function index()
    {
        $student = Auth::user();

        $registration = TopicRegistration::with([
                'topic.lecturer',
                'topic.department',
                'topic.major',
                'period',
                'acceptedMembers',
                'progressReports.submitter',
                'progressReports.milestone',
            ])
            ->where('status', 'approved')
            ->whereHas('members', function ($q) use ($student) {
                $q->where('users.id', $student->id)
                  ->where('topic_registration_members.status', 'accepted');
            })
            ->latest()
            ->first();

        $milestones = collect();
        if ($registration && $registration->topic) {
            // Lấy các mốc do GVHD giao chung cho đợt HOẶC giao riêng cho nhóm này
            $milestones = ProgressMilestone::where('lecturer_id', $registration->topic->lecturer_id)
                ->where('project_period_id', $registration->project_period_id)
                ->where(function ($q) use ($registration) {
                    $q->whereNull('topic_registration_id')
                      ->orWhere('topic_registration_id', $registration->id);
                })
                ->orderBy('deadline')
                ->orderBy('id')
                ->get();
        }

        return view('student.progress.index', compact('registration', 'milestones'));
    }

    public function store(Request $request)
    {
        $student = Auth::user();

        $registration = TopicRegistration::with('topic')
            ->where('status', 'approved')
            ->whereHas('members', function ($q) use ($student) {
                $q->where('users.id', $student->id)
                  ->where('topic_registration_members.status', 'accepted');
            })
            ->latest()
            ->first();

        if (!$registration) {
            return back()->with('error', 'Bạn chưa có đề tài được Giảng viên chấp nhận hướng dẫn.');
        }

        $allowed = $this->allowedExtensions;
        $data = $request->validate([
            'progress_milestone_id' => 'nullable|exists:progress_milestones,id',
            'milestone_title' => 'required|string|max:255',
            'content' => 'required|string|max:5000',
            'repo_link' => 'nullable|url|max:500',
            'progress_percent' => 'required|integer|min:0|max:100',
            'report_file' => [
                'nullable',
                'file',
                'max:30720', // 30MB
                function ($attribute, $value, $fail) use ($allowed) {
                    $ext = strtolower($value->getClientOriginalExtension());
                    if (!in_array($ext, $allowed)) {
                        $fail('Định dạng file không hỗ trợ. Chỉ chấp nhận: ' . implode(', ', $allowed) . '.');
                    }
                },
            ],
        ], [
            'milestone_title.required' => 'Vui lòng nhập tên giai đoạn / tuần báo cáo.',
            'content.required' => 'Vui lòng mô tả nội dung công việc đã thực hiện.',
            'repo_link.url' => 'Đường dẫn GitHub / Drive phải bắt đầu bằng http:// hoặc https://.',
            'report_file.max' => 'Dung lượng file báo cáo tối đa là 30MB.',
        ]);

        // Kiểm tra tính hợp lệ của mốc nếu sinh viên nộp theo mốc
        $milestoneId = $data['progress_milestone_id'] ?? null;
        if ($milestoneId) {
            $ms = ProgressMilestone::find($milestoneId);
            if (!$ms || $ms->lecturer_id !== $registration->topic->lecturer_id) {
                return back()->with('error', 'Mốc tiến độ không hợp lệ.');
            }
        }

        $filePath = null;
        $fileName = null;
        if ($request->hasFile('report_file')) {
            $file = $request->file('report_file');
            $fileName = $file->getClientOriginalName();
            $filePath = $file->store('progress_reports');
        }

        ProgressReport::create([
            'topic_registration_id' => $registration->id,
            'progress_milestone_id' => $milestoneId,
            'submitted_by' => $student->id,
            'milestone_title' => $data['milestone_title'],
            'content' => $data['content'],
            'repo_link' => $data['repo_link'] ?? null,
            'file_path' => $filePath,
            'file_name' => $fileName,
            'progress_percent' => $data['progress_percent'],
            'status' => 'pending',
        ]);

        return back()->with('success', 'Đã nộp báo cáo tiến độ thành công! Vui lòng chờ Giảng viên hướng dẫn nhận xét.');
    }

    public function destroy(ProgressReport $report)
    {
        $student = Auth::user();
        $isMember = $report->registration->acceptedMembers()->where('users.id', $student->id)->exists();

        if (!$isMember) {
            abort(403);
        }

        if ($report->status === 'approved') {
            return back()->with('error', 'Không thể xóa báo cáo đã được Giảng viên xác nhận đạt!');
        }

        if ($report->file_path && Storage::exists($report->file_path)) {
            Storage::delete($report->file_path);
        }

        $report->delete();
        return back()->with('success', 'Đã xóa bản báo cáo tiến độ.');
    }

    public function download(ProgressReport $report)
    {
        $user = Auth::user();
        $reg = $report->registration;

        $isMember = $reg->acceptedMembers()->where('users.id', $user->id)->exists();
        $isAdvisor = ($reg->topic->lecturer_id === $user->id);
        $isDeptHead = ($user->role === 'department_head' && $reg->topic->department_id === $user->department_id);
        $isAdmin = ($user->role === 'admin');

        if (!$isMember && !$isAdvisor && !$isDeptHead && !$isAdmin) {
            abort(403, 'Bạn không có quyền tải tài liệu của nhóm này.');
        }

        if (!$report->file_path || !Storage::exists($report->file_path)) {
            return back()->with('error', 'Báo cáo này không có file đính kèm hoặc file đã bị xóa.');
        }

        return Storage::download($report->file_path, $report->file_name);
    }
}