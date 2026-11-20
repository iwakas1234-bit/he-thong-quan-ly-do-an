<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\ProjectPeriod;
use App\Models\Topic;
use App\Models\TopicRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RegistrationApprovalController extends Controller
{
    public function index(Request $request)
    {
        $lecturer = Auth::user();
        $statusFilter = $request->has('status') ? $request->status : 'pending';

   $baseQuery = TopicRegistration::with(['topic', 'period', 'leader', 'members'])
            ->where('status', '!=', 'inviting')
            ->whereHas('topic', fn($q) => $q->where('lecturer_id', $lecturer->id));

        $counts = [
            'pending' => (clone $baseQuery)->where('status', 'pending')->count(),
            'approved' => (clone $baseQuery)->where('status', 'approved')->count(),
            'rejected' => (clone $baseQuery)->where('status', 'rejected')->count(),
            'all' => (clone $baseQuery)->count(),
        ];

        $query = clone $baseQuery;

        if (!empty($statusFilter) && $statusFilter !== 'all') {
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

        if ($registration->status === 'approved') {
            return back()->with('error', 'Nhóm sinh viên này đã được chấp nhận trước đó.');
        }

        // Nếu nhóm từng bị từ chối và giờ duyệt lại, kiểm tra xem đề tài còn đủ chỗ không
       // Nếu nhóm từng bị từ chối và giờ duyệt lại, kiểm tra xem đề tài đã có nhóm khác nhận chưa
        if ($registration->status === 'rejected' && $topic->isTaken()) {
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
}