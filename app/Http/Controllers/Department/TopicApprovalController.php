<?php

namespace App\Http\Controllers\Department;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\ProjectPeriod;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TopicApprovalController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        // Mặc định mở tab Chờ duyệt nếu không truyền tham số status
        $statusFilter = $request->has('status') ? $request->status : 'pending';

        $baseQuery = Topic::with(['period', 'department', 'major', 'researchField', 'lecturer', 'approver'])
            ->where('status', '!=', 'draft');

        // Trưởng bộ môn chỉ duyệt đề tài thuộc Bộ môn của mình (Admin xem được tất cả)
        if ($user->role !== 'admin') {
            if (!$user->department_id) {
                return back()->with('error', 'Tài khoản Đại diện Bộ môn của bạn chưa được gán Bộ môn quản lý!');
            }
            $baseQuery->where('department_id', $user->department_id);
        } elseif ($request->filled('department_id')) {
            $baseQuery->where('department_id', $request->department_id);
        }

        // Đếm số lượng theo từng trạng thái để làm badge trên tab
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

        if ($request->filled('lecturer_id')) {
            $query->where('lecturer_id', $request->lecturer_id);
        }

        $topics = $query->latest()->paginate(15)->withQueryString();

        $periods = ProjectPeriod::orderByDesc('id')->get();
        $departments = Department::all();
        $lecturers = User::whereIn('role', ['lecturer', 'department_head'])
            ->when($user->role !== 'admin' && $user->department_id, fn($q) => $q->where('department_id', $user->department_id))
            ->orderBy('name')
            ->get();

        return view('department.topics.index', compact(
            'topics', 'counts', 'statusFilter', 'periods', 'departments', 'lecturers'
        ));
    }

    public function approve(Topic $topic)
    {
        $user = Auth::user();
        if ($user->role !== 'admin' && $topic->department_id !== $user->department_id) {
            abort(403, 'Bạn không có quyền duyệt đề tài của bộ môn khác.');
        }

        $topic->update([
            'status' => 'approved',
            'approved_by' => $user->id,
            'approved_at' => now(),
            'reject_reason' => null,
        ]);

        return back()->with('success', "Đã phê duyệt đề tài [{$topic->code}] - {$topic->title}.");
    }

    public function reject(Request $request, Topic $topic)
    {
        $user = Auth::user();
        if ($user->role !== 'admin' && $topic->department_id !== $user->department_id) {
            abort(403, 'Bạn không có quyền xử lý đề tài của bộ môn khác.');
        }

        $request->validate([
            'reject_reason' => 'required|string|max:1000',
        ], [
            'reject_reason.required' => 'Vui lòng nhập lý do từ chối hoặc nội dung yêu cầu giảng viên chỉnh sửa.',
        ]);

        $topic->update([
            'status' => 'rejected',
            'approved_by' => $user->id,
            'approved_at' => now(),
            'reject_reason' => $request->reject_reason,
        ]);

        return back()->with('success', "Đã trả về đề tài [{$topic->code}] kèm góp ý chỉnh sửa.");
    }

    public function bulkApprove(Request $request)
    {
        $ids = $request->input('topic_ids', []);
        if (empty($ids)) {
            return back()->with('error', 'Vui lòng chọn ít nhất 1 đề tài để duyệt hàng loạt!');
        }

        $user = Auth::user();
        $query = Topic::whereIn('id', $ids)->where('status', 'pending');
        if ($user->role !== 'admin') {
            $query->where('department_id', $user->department_id);
        }

        $updated = $query->update([
            'status' => 'approved',
            'approved_by' => $user->id,
            'approved_at' => now(),
            'reject_reason' => null,
        ]);

        return back()->with('success', "Đã phê duyệt nhanh {$updated} đề tài!");
    }
}