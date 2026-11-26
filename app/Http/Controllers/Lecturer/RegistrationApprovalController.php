<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\ProjectPeriod;
use App\Models\Topic;
use App\Models\TopicLeaveRequest;
use App\Models\TopicRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RegistrationApprovalController extends Controller
{
    public function index(Request $request)
    {
        $lecturer = Auth::user();
        $statusFilter = $request->has('status') ? $request->status : 'pending';

        $baseQuery = TopicRegistration::with(['topic', 'period', 'leader', 'members'])
            ->where('status', '!=', 'inviting')
            ->whereHas('topic', fn($q) => $q->where('lecturer_id', $lecturer->id));

        // Đếm số yêu cầu rời nhóm / hủy đồ án đang chờ duyệt
        $pendingLeaveCount = TopicLeaveRequest::where('status', 'pending')
            ->whereHas('registration.topic', fn($q) => $q->where('lecturer_id', $lecturer->id))
            ->count();

        $counts = [
            'pending' => (clone $baseQuery)->where('status', 'pending')->count(),
            'approved' => (clone $baseQuery)->where('status', 'approved')->count(),
            'rejected' => (clone $baseQuery)->where('status', 'rejected')->count(),
            'cancelled' => (clone $baseQuery)->where('status', 'cancelled')->count(),
            'leave_requests' => $pendingLeaveCount,
            'all' => (clone $baseQuery)->count(),
        ];

        $leaveRequests = collect();
        if ($statusFilter === 'leave_requests') {
            $leaveRequests = TopicLeaveRequest::with(['user', 'registration.topic', 'registration.acceptedMembers'])
                ->whereHas('registration.topic', fn($q) => $q->where('lecturer_id', $lecturer->id))
                ->orderByRaw("FIELD(status, 'pending', 'approved', 'rejected')")
                ->latest()
                ->get();
        }

        $query = clone $baseQuery;

        if (!empty($statusFilter) && !in_array($statusFilter, ['all', 'leave_requests'])) {
            $query->where('status', $statusFilter);
        }

        if ($request->filled('period_id')) {
            $query->where('project_period_id', $request->period_id);
        }

        if ($request->filled('topic_id')) {
            $query->where('topic_id', $request->topic_id);
        }

        $registrations = $query->latest()->paginate(15)->withQueryString();

        $periods = ProjectPeriod::orderByDesc('id')->get();
        $myTopics = Topic::where('lecturer_id', $lecturer->id)
            ->where('status', 'approved')
            ->orderByDesc('id')
            ->get();

        return view('lecturer.registrations.index', compact(
            'registrations',
            'leaveRequests',
            'counts',
            'statusFilter',
            'periods',
            'myTopics'
        ));
    }

    public function approve(TopicRegistration $registration)
    {
        $topic = $registration->topic;
        if (!$topic || $topic->lecturer_id !== Auth::id()) {
            abort(403);
        }

        if ($topic->status !== 'approved') {
            return back()->with('error', "Đề tài [{$topic->code}] không còn mở đăng ký.");
        }

        if ($registration->status === 'approved') {
            return back()->with('error', 'Nhóm sinh viên này đã được chấp nhận trước đó.');
        }

        if (in_array($registration->status, ['rejected', 'cancelled']) && $topic->isTaken()) {
            return back()->with('error', "Đề tài [{$topic->code}] hiện đã có nhóm khác đăng ký rồi!");
        }

        $registration->update([
            'status' => 'approved',
            'reject_reason' => null,
            'reviewed_at' => now(),
        ]);

        return back()->with('success', "Đã chấp nhận hướng dẫn nhóm sinh viên cho đề tài [{$topic->code}].");
    }

    public function reject(Request $request, TopicRegistration $registration)
    {
        $topic = $registration->topic;
        if (!$topic || $topic->lecturer_id !== Auth::id()) {
            abort(403);
        }

        $request->validate([
            'reject_reason' => 'required|string|max:1000',
        ], [
            'reject_reason.required' => 'Vui lòng nhập lý do từ chối để sinh viên nắm thông tin.',
        ]);

        $registration->update([
            'status' => 'rejected',
            'reject_reason' => $request->reject_reason,
            'reviewed_at' => now(),
        ]);

        return back()->with('success', "Đã từ chối đăng ký và trả lại chỗ trống cho đề tài [{$topic->code}].");
    }

    // Giảng viên đồng ý yêu cầu rời nhóm hoặc hủy đồ án của sinh viên
    public function approveLeaveRequest(Request $request, TopicLeaveRequest $leaveRequest)
    {
        $reg = $leaveRequest->registration;
        $topic = $reg->topic;

        if (!$topic || $topic->lecturer_id !== Auth::id()) {
            abort(403);
        }

        if ($leaveRequest->status !== 'pending') {
            return back()->with('error', 'Yêu cầu này đã được xử lý trước đó.');
        }

        if ($reg->grades()->exists()) {
            return back()->with('error', 'Nhóm đã có dữ liệu chấm điểm, không thể duyệt rút/hủy!');
        }

        DB::transaction(function () use ($request, $leaveRequest, $reg) {
            $acceptedMembers = $reg->acceptedMembers()->get();

            // Nếu là yêu cầu hủy toàn bộ đồ án HOẶC nhóm chỉ có 1 thành viên duy nhất
            if ($leaveRequest->type === 'cancel_project' || $acceptedMembers->count() <= 1) {
                $reg->update([
                    'status' => 'cancelled',
                    'reject_reason' => "Đã hủy theo yêu cầu của sinh viên ({$leaveRequest->user->name}). Lý do: {$leaveRequest->reason}",
                    'reviewed_at' => now(),
                ]);

                // Đóng tất cả yêu cầu chờ khác của nhóm này
                $reg->leaveRequests()->where('status', 'pending')->update([
                    'status' => 'approved',
                    'lecturer_note' => $request->lecturer_note ?: 'Đồng ý hủy đề tài của nhóm.',
                    'reviewed_at' => now(),
                ]);
            } else {
                // Nếu chỉ 1 thành viên rời nhóm (và nhóm vẫn còn >= 1 thành viên khác)
                $leavingUserId = $leaveRequest->user_id;

                // Xóa thành viên khỏi nhóm
                $reg->members()->detach($leavingUserId);

                // Nếu người rời đi là nhóm trưởng -> chuyển quyền nhóm trưởng cho thành viên còn lại đầu tiên
                if ($reg->leader_id === $leavingUserId) {
                    $newLeader = $reg->acceptedMembers()->first();
                    if ($newLeader) {
                        $reg->update(['leader_id' => $newLeader->id]);
                        $reg->members()->updateExistingPivot($newLeader->id, ['is_leader' => true]);
                    }
                }

                $leaveRequest->update([
                    'status' => 'approved',
                    'lecturer_note' => $request->lecturer_note ?: 'Đồng ý cho sinh viên rời nhóm.',
                    'reviewed_at' => now(),
                ]);
            }
        });

        $msg = $leaveRequest->type === 'cancel_project'
            ? "Đã duyệt hủy thực hiện đề tài [{$topic->code}] của nhóm và mở lại đề tài."
            : "Đã duyệt cho sinh viên {$leaveRequest->user->name} rời khỏi nhóm đề tài [{$topic->code}].";

        return back()->with('success', $msg);
    }

    // Giảng viên từ chối yêu cầu rời nhóm / hủy đồ án
    public function rejectLeaveRequest(Request $request, TopicLeaveRequest $leaveRequest)
    {
        $topic = $leaveRequest->registration->topic;
        if (!$topic || $topic->lecturer_id !== Auth::id()) {
            abort(403);
        }

        if ($leaveRequest->status !== 'pending') {
            return back()->with('error', 'Yêu cầu này đã được xử lý trước đó.');
        }

        $request->validate([
            'lecturer_note' => 'required|string|max:1000',
        ], [
            'lecturer_note.required' => 'Vui lòng nhập lý do từ chối yêu cầu để sinh viên biết.',
        ]);

        $leaveRequest->update([
            'status' => 'rejected',
            'lecturer_note' => $request->lecturer_note,
            'reviewed_at' => now(),
        ]);

        return back()->with('success', "Đã từ chối yêu cầu của sinh viên {$leaveRequest->user->name}.");
    }
}