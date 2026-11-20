<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\ProjectGrade;
use App\Models\ProjectPeriod;
use App\Models\Topic;
use App\Models\TopicRegistration;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    private function buildReportData(Request $request): array
    {
        $user = Auth::user();
        $periods = ProjectPeriod::orderByDesc('id')->get();
        $departments = Department::orderBy('name')->get();

        // Mặc định chọn đợt mới nhất nếu chưa chọn
        $selectedPeriodId = $request->has('period_id')
            ? $request->period_id
            : ($periods->first()->id ?? '');

        $selectedDepartmentId = $user->role === 'department_head'
            ? $user->department_id
            : $request->get('department_id', '');

        $selectedLecturerId = $user->role === 'lecturer'
            ? $user->id
            : $request->get('lecturer_id', '');

        $lecturers = User::whereIn('role', ['lecturer', 'department_head'])
            ->when($selectedDepartmentId, fn($q) => $q->where('department_id', $selectedDepartmentId))
            ->orderBy('name')
            ->get();

        // 1. Truy vấn Đề tài
        $topicsQuery = Topic::with(['period', 'department', 'major', 'researchField', 'lecturer'])
            ->when($selectedPeriodId, fn($q) => $q->where('project_period_id', $selectedPeriodId))
            ->when($selectedDepartmentId, fn($q) => $q->where('department_id', $selectedDepartmentId))
            ->when($selectedLecturerId, fn($q) => $q->where('lecturer_id', $selectedLecturerId));

        $topics = $topicsQuery->latest()->get();

        // 2. Truy vấn Nhóm đăng ký đã duyệt & Bảng điểm
        $registrationsQuery = TopicRegistration::with([
                'topic.lecturer',
                'topic.department',
                'topic.major',
                'period',
                'leader',
                'acceptedMembers',
                'grades.student',
            ])
            ->where('status', 'approved')
            ->when($selectedPeriodId, fn($q) => $q->where('project_period_id', $selectedPeriodId))
            ->when($selectedDepartmentId, fn($q) => $q->whereHas('topic', fn($tq) => $tq->where('department_id', $selectedDepartmentId)))
            ->when($selectedLecturerId, fn($q) => $q->whereHas('topic', fn($tq) => $tq->where('lecturer_id', $selectedLecturerId)));

        $registrations = $registrationsQuery->latest()->get();

        // 3. Tổng hợp số liệu KPI & Biểu đồ
        $totalStudents = 0;
        $progressSum = 0;
        $progressBuckets = [
            'not_started' => 0, // 0%
            'in_progress' => 0, // 1 - 49%
            'good'        => 0, // 50 - 79%
            'completed'   => 0, // 80 - 100%
        ];

        $gradeDistribution = [
            'A' => 0, 'B+' => 0, 'B' => 0, 'C+' => 0,
            'C' => 0, 'D+' => 0, 'D' => 0, 'F' => 0,
        ];

        $gradedRows = collect();
        $scoreSum = 0;
        $passedCount = 0;

        foreach ($registrations as $reg) {
            $memberCount = $reg->acceptedMembers->count();
            $totalStudents += $memberCount;

            $prog = (int) ($reg->current_progress ?? 0);
            $progressSum += $prog;

            if ($prog === 0) {
                $progressBuckets['not_started']++;
            } elseif ($prog < 50) {
                $progressBuckets['in_progress']++;
            } elseif ($prog < 80) {
                $progressBuckets['good']++;
            } else {
                $progressBuckets['completed']++;
            }

            foreach ($reg->acceptedMembers as $member) {
                $grade = $reg->grades->firstWhere('user_id', $member->id);
                $gradedRows->push([
                    'registration' => $reg,
                    'student' => $member,
                    'grade' => $grade,
                ]);

                if ($grade && $grade->total_score !== null) {
                    $score = (float) $grade->total_score;
                    $scoreSum += $score;
                    if ($score >= 4.0) {
                        $passedCount++;
                    }
                    $letter = $grade->letter_grade ?: ProjectGrade::toLetterGrade($score);
                    if (isset($gradeDistribution[$letter])) {
                        $gradeDistribution[$letter]++;
                    }
                }
            }
        }

        $gradedCount = $gradedRows->filter(fn($r) => $r['grade'] !== null)->count();

        $kpis = [
            'total_topics'    => $topics->count(),
            'approved_topics' => $topics->where('status', 'approved')->count(),
            'pending_topics'  => $topics->where('status', 'pending')->count(),
            'total_groups'    => $registrations->count(),
            'total_students'  => $totalStudents,
            'avg_progress'    => $registrations->count() > 0 ? round($progressSum / $registrations->count(), 1) : 0,
            'graded_students' => $gradedCount,
            'avg_score'       => $gradedCount > 0 ? round($scoreSum / $gradedCount, 2) : 0,
            'pass_rate'       => $gradedCount > 0 ? round(($passedCount / $gradedCount) * 100, 1) : 0,
        ];

        // 4. Bảng thống kê theo từng Giảng viên hướng dẫn
        $lecturerStats = [];
        foreach ($topics as $t) {
            $gvId = $t->lecturer_id ?? 0;
            if (!isset($lecturerStats[$gvId])) {
                $lecturerStats[$gvId] = [
                    'lecturer' => $t->lecturer,
                    'topics_count' => 0,
                    'approved_topics' => 0,
                    'groups_count' => 0,
                    'students_count' => 0,
                    'progress_sum' => 0,
                    'graded_count' => 0,
                    'score_sum' => 0,
                    'passed_count' => 0,
                ];
            }
            $lecturerStats[$gvId]['topics_count']++;
            if ($t->status === 'approved') {
                $lecturerStats[$gvId]['approved_topics']++;
            }
        }

        foreach ($registrations as $reg) {
            $gvId = $reg->topic->lecturer_id ?? 0;
            if (!isset($lecturerStats[$gvId])) {
                $lecturerStats[$gvId] = [
                    'lecturer' => $reg->topic->lecturer,
                    'topics_count' => 0,
                    'approved_topics' => 0,
                    'groups_count' => 0,
                    'students_count' => 0,
                    'progress_sum' => 0,
                    'graded_count' => 0,
                    'score_sum' => 0,
                    'passed_count' => 0,
                ];
            }
            $lecturerStats[$gvId]['groups_count']++;
            $lecturerStats[$gvId]['students_count'] += $reg->acceptedMembers->count();
            $lecturerStats[$gvId]['progress_sum'] += (int) ($reg->current_progress ?? 0);

            foreach ($reg->acceptedMembers as $member) {
                $g = $reg->grades->firstWhere('user_id', $member->id);
                if ($g && $g->total_score !== null) {
                    $lecturerStats[$gvId]['graded_count']++;
                    $lecturerStats[$gvId]['score_sum'] += (float) $g->total_score;
                    if ((float) $g->total_score >= 4.0) {
                        $lecturerStats[$gvId]['passed_count']++;
                    }
                }
            }
        }

        $selectedPeriod = $selectedPeriodId ? $periods->firstWhere('id', $selectedPeriodId) : null;
        $selectedDepartment = $selectedDepartmentId ? $departments->firstWhere('id', $selectedDepartmentId) : null;

        return compact(
            'user',
            'periods',
            'departments',
            'lecturers',
            'selectedPeriodId',
            'selectedDepartmentId',
            'selectedLecturerId',
            'selectedPeriod',
            'selectedDepartment',
            'topics',
            'registrations',
            'gradedRows',
            'kpis',
            'progressBuckets',
            'gradeDistribution',
            'lecturerStats'
        );
    }

    public function index(Request $request)
    {
        $data = $this->buildReportData($request);
        return view('reports.index', $data);
    }

    // Xuất báo cáo Excel (.xls định dạng chuẩn CTUT)
    public function exportExcel(Request $request)
    {
        $type = $request->get('type', 'grades');
        $data = $this->buildReportData($request);

        $fileMap = [
            'grades'   => 'Bang_Diem_Tong_Ket_Do_An',
            'topics'   => 'Danh_Sach_De_Tai_Nhom_SV',
            'progress' => 'Bao_Cao_Tien_Do_Do_An',
        ];
        $prefix = $fileMap[$type] ?? 'Bao_Cao_Do_An';
        $filename = $prefix . '_' . date('Ymd_His') . '.xls';

        $html = view('reports.print', array_merge($data, [
            'reportType' => $type,
            'isExcel' => true,
        ]))->render();

        return response("\xEF\xBB\xBF" . $html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    // Trang xem & In / Lưu PDF chính thức khổ A4
    public function printReport(Request $request)
    {
        $type = $request->get('type', 'grades');
        $data = $this->buildReportData($request);

        return view('reports.print', array_merge($data, [
            'reportType' => $type,
            'isExcel' => false,
        ]));
    }
}