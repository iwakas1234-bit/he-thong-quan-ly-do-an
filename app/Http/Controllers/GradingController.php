<?php

namespace App\Http\Controllers;

use App\Models\ProjectGrade;
use App\Models\ProjectPeriod;
use App\Models\TopicRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GradingController extends Controller
{
    // 1. MÀN HÌNH XEM ĐIỂM CỦA SINH VIÊN (grading.view)
    public function studentIndex()
    {
        $user = Auth::user();

        $myRegistrations = TopicRegistration::with([
                'topic.lecturer',
                'topic.department',
                'period',
                'acceptedMembers',
                'grades.student',
                'grades.approver',
            ])
            ->where('status', 'approved')
            ->whereHas('members', function ($q) use ($user) {
                $q->where('users.id', $user->id)
                  ->where('topic_registration_members.status', 'accepted');
            })
            ->latest()
            ->get();

        return view('grading.student', compact('user', 'myRegistrations'));
    }

    // 2. MÀN HÌNH CHẤM ĐIỂM CỦA GIẢNG VIÊN HƯỚNG DẪN (grading.score)
    public function lecturerIndex(Request $request)
    {
        $user = Auth::user();
        $periods = ProjectPeriod::orderByDesc('id')->get();
        $selectedPeriodId = $request->filled('period_id')
            ? $request->period_id
            : ($periods->first()->id ?? null);

        $query = TopicRegistration::with([
                'topic',
                'period',
                'acceptedMembers',
                'grades',
            ])
            ->where('status', 'approved')
            ->when($selectedPeriodId, fn($q) => $q->where('project_period_id', $selectedPeriodId))
            ->whereHas('topic', fn($q) => $q->where('lecturer_id', $user->id));

        if ($request->filled('search')) {
            $kw = trim($request->search);
            $query->where(function ($q) use ($kw) {
                $q->whereHas('topic', fn($tq) => $tq->where('code', 'like', "%{$kw}%")->orWhere('title', 'like', "%{$kw}%"))
                  ->orWhereHas('acceptedMembers', fn($mq) => $mq->where('name', 'like', "%{$kw}%")->orWhere('email', 'like', "%{$kw}%"));
            });
        }

        $allAdvisingGroups = $query->latest()->get();

        $lecturerStats = [
            'all' => $allAdvisingGroups->count(),
            'ungraded' => 0,
            'pending' => 0,
            'rejected' => 0,
            'approved' => 0,
        ];

        foreach ($allAdvisingGroups as $g) {
            $firstGrade = $g->grades->first();
            if (!$firstGrade) {
                $lecturerStats['ungraded']++;
            } elseif ($firstGrade->status === 'submitted') {
                $lecturerStats['pending']++;
            } elseif ($firstGrade->status === 'rejected') {
                $lecturerStats['rejected']++;
            } elseif ($firstGrade->status === 'approved') {
                $lecturerStats['approved']++;
            }
        }

        $statusFilter = $request->get('status', 'all');
        $advisingGroups = $allAdvisingGroups->filter(function ($g) use ($statusFilter) {
            $firstGrade = $g->grades->first();
            return match ($statusFilter) {
                'ungraded' => !$firstGrade,
                'pending' => $firstGrade && $firstGrade->status === 'submitted',
                'rejected' => $firstGrade && $firstGrade->status === 'rejected',
                'approved' => $firstGrade && $firstGrade->status === 'approved',
                default => true,
            };
        });

        return view('grading.lecturer', compact(
            'user',
            'periods',
            'selectedPeriodId',
            'advisingGroups',
            'lecturerStats',
            'statusFilter'
        ));
    }

   // 3. MÀN HÌNH DUYỆT BẢNG ĐIỂM CỦA QUẢN LÝ BỘ MÔN (grading.approve)
    public function departmentIndex(Request $request)
    {
        $user = Auth::user();
        $periods = ProjectPeriod::orderByDesc('id')->get();
        $selectedPeriodId = $request->filled('period_id')
            ? $request->period_id
            : ($periods->first()->id ?? null);

        // Danh sách giảng viên thuộc bộ môn để đưa vào dropdown lọc
        $lecturers = \App\Models\User::whereIn('role', ['lecturer', 'department_head'])
            ->when($user->role === 'department_head' && $user->department_id, function ($q) use ($user) {
                $q->where('department_id', $user->department_id);
            })
            ->orderBy('name')
            ->get();

        $deptQuery = TopicRegistration::with([
                'topic.lecturer',
                'topic.department',
                'period',
                'acceptedMembers',
                'grades.student',
            ])
            ->where('status', 'approved')
            ->when($selectedPeriodId, fn($q) => $q->where('project_period_id', $selectedPeriodId))
            ->when($user->role === 'department_head' && $user->department_id, function ($q) use ($user) {
                $q->whereHas('topic', fn($tq) => $tq->where('department_id', $user->department_id));
            })
            ->when($request->filled('lecturer_id'), function ($q) use ($request) {
                $q->whereHas('topic', fn($tq) => $tq->where('lecturer_id', $request->lecturer_id));
            });

        if ($request->filled('search')) {
            $kw = trim($request->search);
            $deptQuery->where(function ($q) use ($kw) {
                $q->whereHas('topic', function ($tq) use ($kw) {
                    $tq->where('code', 'like', "%{$kw}%")
                       ->orWhere('title', 'like', "%{$kw}%")
                       ->orWhereHas('lecturer', fn($lq) => $lq->where('name', 'like', "%{$kw}%"));
                })->orWhereHas('acceptedMembers', fn($mq) => $mq->where('name', 'like', "%{$kw}%"));
            });
        }

        $allDeptGroups = $deptQuery->latest()->get();

        $deptStats = ['pending_approval' => 0, 'approved' => 0, 'ungraded' => 0, 'all' => $allDeptGroups->count()];
        foreach ($allDeptGroups as $g) {
            $firstGrade = $g->grades->first();
            if (!$firstGrade) {
                $deptStats['ungraded']++;
            } elseif ($firstGrade->status === 'submitted') {
                $deptStats['pending_approval']++;
            } elseif ($firstGrade->status === 'approved') {
                $deptStats['approved']++;
            }
        }

        $statusFilter = $request->get('status', 'all');
        $departmentGroups = $allDeptGroups->filter(function ($g) use ($statusFilter) {
            $firstGrade = $g->grades->first();
            return match ($statusFilter) {
                'pending' => $firstGrade && $firstGrade->status === 'submitted',
                'approved' => $firstGrade && $firstGrade->status === 'approved',
                'ungraded' => !$firstGrade,
                default => true,
            };
        });

        return view('grading.department', compact(
            'user',
            'periods',
            'selectedPeriodId',
            'lecturers',
            'departmentGroups',
            'deptStats',
            'statusFilter'
        ));
    }

    // GIẢNG VIÊN LƯU CẤU HÌNH % & ĐIỂM SINH VIÊN
    public function storeGrades(Request $request, TopicRegistration $registration)
    {
        $user = Auth::user();
        $registration->load(['topic', 'acceptedMembers', 'grades']);

        if ($registration->topic->lecturer_id !== $user->id && $user->role !== 'admin') {
            abort(403, 'Chỉ Giảng viên hướng dẫn nhóm này mới có quyền cấu hình và nhập điểm.');
        }

        if ($registration->grades->where('status', 'approved')->isNotEmpty() && $user->role !== 'admin') {
            return back()->with('error', 'Bảng điểm nhóm này đã được Bộ môn phê duyệt công bố nên không thể chỉnh sửa!');
        }

        $weightData = $request->validate([
            'advisor_weight' => 'required|integer|min:0|max:100',
            'reviewer_weight' => 'required|integer|min:0|max:100',
            'council_weight' => 'required|integer|min:0|max:100',
        ]);

        $wAdvisor = (int) $weightData['advisor_weight'];
        $wReviewer = (int) $weightData['reviewer_weight'];
        $wCouncil = (int) $weightData['council_weight'];

        if (($wAdvisor + $wReviewer + $wCouncil) !== 100) {
            return back()->with('error', 'Tổng tỷ lệ 3 cột điểm (GVHD + Phản biện + Hội đồng) phải bằng đúng 100%!');
        }

        $rules = [
            'grades' => 'required|array',
            'grades.*.advisor_score' => ($wAdvisor > 0 ? 'required' : 'nullable') . '|numeric|min:0|max:10',
            'grades.*.reviewer_score' => ($wReviewer > 0 ? 'required' : 'nullable') . '|numeric|min:0|max:10',
            'grades.*.council_score' => ($wCouncil > 0 ? 'required' : 'nullable') . '|numeric|min:0|max:10',
            'grades.*.comment' => 'nullable|string|max:1000',
        ];

        $messages = [
            'grades.*.advisor_score.required' => 'Vui lòng nhập đầy đủ điểm GVHD.',
            'grades.*.reviewer_score.required' => 'Vui lòng nhập đầy đủ điểm Phản biện.',
            'grades.*.council_score.required' => 'Vui lòng nhập đầy đủ điểm Hội đồng.',
            'grades.*.*.numeric' => 'Điểm phải là số hợp lệ từ 0 đến 10.',
            'grades.*.*.min' => 'Điểm tối thiểu là 0.',
            'grades.*.*.max' => 'Điểm tối đa là 10.',
        ];

        $validated = $request->validate($rules, $messages);

        DB::transaction(function () use ($registration, $validated, $wAdvisor, $wReviewer, $wCouncil, $user) {
            $registration->update([
                'advisor_weight' => $wAdvisor,
                'reviewer_weight' => $wReviewer,
                'council_weight' => $wCouncil,
            ]);

            foreach ($registration->acceptedMembers as $member) {
                $row = $validated['grades'][$member->id] ?? null;
                if (!$row) {
                    continue;
                }

                $adv = $wAdvisor > 0 ? (float) $row['advisor_score'] : null;
                $rev = $wReviewer > 0 ? (float) $row['reviewer_score'] : null;
                $cou = $wCouncil > 0 ? (float) $row['council_score'] : null;

                $total = round(
                    (($adv ?? 0) * $wAdvisor + ($rev ?? 0) * $wReviewer + ($cou ?? 0) * $wCouncil) / 100,
                    2
                );

                ProjectGrade::updateOrCreate(
                    [
                        'topic_registration_id' => $registration->id,
                        'user_id' => $member->id,
                    ],
                    [
                        'advisor_score' => $adv,
                        'reviewer_score' => $rev,
                        'council_score' => $cou,
                        'total_score' => $total,
                        'letter_grade' => ProjectGrade::toLetterGrade($total),
                        'comment' => $row['comment'] ?? null,
                        'status' => 'submitted',
                        'reject_reason' => null,
                        'submitted_by' => $user->id,
                        'submitted_at' => now(),
                    ]
                );
            }
        });

        return back()->with('success', "Đã lưu cấu hình tỷ lệ ({$wAdvisor}% - {$wReviewer}% - {$wCouncil}%) cùng bảng điểm nhóm [{$registration->topic->code}] và gửi Quản lý Bộ môn duyệt!");
    }

    // QUẢN LÝ BỘ MÔN PHÊ DUYỆT & CÔNG BỐ ĐIỂM
    public function approveGroup(TopicRegistration $registration)
    {
        $user = Auth::user();
        if ($user->role === 'department_head' && $user->department_id && $registration->topic->department_id !== $user->department_id) {
            abort(403);
        }

        if ($registration->grades()->count() === 0) {
            return back()->with('error', 'Giảng viên hướng dẫn chưa nhập điểm cho nhóm này.');
        }

        $registration->grades()->update([
            'status' => 'approved',
            'reject_reason' => null,
            'approved_by' => $user->id,
            'approved_at' => now(),
        ]);

        return back()->with('success', "Đã phê duyệt và công bố điểm chính thức cho nhóm [{$registration->topic->code}]!");
    }

    // QUẢN LÝ BỘ MÔN TRẢ LẠI BẢNG ĐIỂM
    public function rejectGroup(Request $request, TopicRegistration $registration)
    {
        $user = Auth::user();
        if ($user->role === 'department_head' && $user->department_id && $registration->topic->department_id !== $user->department_id) {
            abort(403);
        }

        $request->validate([
            'reject_reason' => 'required|string|max:1000',
        ], [
            'reject_reason.required' => 'Vui lòng nhập lý do trả lại bảng điểm.',
        ]);

        $registration->grades()->update([
            'status' => 'rejected',
            'reject_reason' => $request->reject_reason,
            'approved_by' => null,
            'approved_at' => null,
        ]);

        return back()->with('success', "Đã trả lại bảng điểm nhóm [{$registration->topic->code}] cho Giảng viên hướng dẫn chỉnh sửa.");
    }
}