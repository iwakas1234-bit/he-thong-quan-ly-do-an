<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\ProjectGrade;
use App\Models\ProjectPeriod;
use App\Models\Topic;
use App\Models\TopicRegistration;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $role = $user->role;
        $periodQuery = ProjectPeriod::orderByDesc('id');
        if (Schema::hasColumn('project_periods', 'status')) {
            $activePeriods = (clone $periodQuery)
                ->whereIn('status', ['active', 'open', 'ongoing', 'in_progress', '1', 1])
                ->get();
            if ($activePeriods->isEmpty()) {
                $activePeriods = (clone $periodQuery)
                    ->whereNotIn('status', ['closed', 'ended', 'completed', 'inactive', '0', 0])
                    ->get();
            }
        } elseif (Schema::hasColumn('project_periods', 'is_active')) {
            $activePeriods = (clone $periodQuery)->where('is_active', true)->get();
        } else {
            $activePeriods = $periodQuery->get();
        }

        $kpis = [];
        $actionItems = [];
        $activities = collect();
        $roleData = [];

        // =====================================================================
        // 1. DỮ LIỆU DÀNH CHO SINH VIÊN (student)
        // =====================================================================
        if ($role === 'student') {
            $activeReg = TopicRegistration::with([
                    'topic.lecturer',
                    'topic.department',
                    'period',
                    'leader',
                    'acceptedMembers',
                    'grades',
                ])
                ->where('status', 'approved')
                ->whereHas('members', function ($q) use ($user) {
                    $q->where('users.id', $user->id)
                      ->where('topic_registration_members.status', 'accepted');
                })
                ->latest()
                ->first();

            $pendingInvitations = TopicRegistration::with(['topic', 'leader'])
                ->where('status', 'inviting')
                ->whereHas('members', function ($q) use ($user) {
                    $q->where('users.id', $user->id)
                      ->where('topic_registration_members.status', 'pending');
                })
                ->get();

            $pendingReg = !$activeReg ? TopicRegistration::with(['topic.lecturer', 'members'])
                ->whereIn('status', ['inviting', 'pending'])
                ->whereHas('members', fn($q) => $q->where('users.id', $user->id))
                ->latest()
                ->first() : null;

            $myGrade = $activeReg ? $activeReg->grades->firstWhere('user_id', $user->id) : null;
            $isApprovedGrade = $myGrade && $myGrade->status === 'approved';
            $progress = $activeReg ? (int) ($activeReg->current_progress ?? 0) : 0;

            $reportsCount = 0;
            if ($activeReg && Schema::hasTable('progress_reports')) {
                $reportsCount = DB::table('progress_reports')
                    ->where('topic_registration_id', $activeReg->id)
                    ->count();
            }

            $kpis = [
                [
                    'label' => 'Đề tài tham gia',
                    'value' => $activeReg ? $activeReg->topic->code : ($pendingReg ? 'Đang chờ' : 'Chưa có'),
                    'sub'   => $activeReg ? 'Đã được GVHD tiếp nhận' : ($pendingReg ? 'Đơn đăng ký đang xử lý' : 'Chưa đăng ký đề tài'),
                    'icon'  => 'fa-book-bookmark',
                    'color' => 'primary',
                    'url'   => route('student.topics.index'),
                ],
                [
                    'label' => 'Tiến độ hoàn thành',
                    'value' => $activeReg ? $progress . '%' : '0%',
                    'sub'   => "Đã nộp {$reportsCount} báo cáo tiến độ",
                    'icon'  => 'fa-bars-progress',
                    'color' => 'info',
                    'url'   => route('student.progress.index'),
                ],
                [
                    'label' => 'Thành viên nhóm',
                    'value' => $activeReg ? $activeReg->acceptedMembers->count() . ' SV' : '---',
                    'sub'   => $activeReg ? 'Nhóm trưởng: ' . ($activeReg->leader->name ?? '') : 'Tối đa theo quy định đề tài',
                    'icon'  => 'fa-user-group',
                    'color' => 'warning',
                    'url'   => route('student.topics.index'),
                ],
                [
                    'label' => 'Kết quả đánh giá',
                    'value' => $isApprovedGrade ? number_format($myGrade->total_score, 2) . ' (' . $myGrade->letter_grade . ')' : ($myGrade ? 'Chờ duyệt' : 'Chưa có'),
                    'sub'   => $isApprovedGrade
                        ? 'Hệ 4.0: ' . number_format(ProjectGrade::toGpa4((float) $myGrade->total_score), 1)
                        : 'Công bố sau khi Bộ môn duyệt',
                    'icon'  => 'fa-award',
                    'color' => 'success',
                    'url'   => route('grading.student'),
                ],
            ];

            // Việc cần làm của Sinh viên
            if ($pendingInvitations->count() > 0) {
                $actionItems[] = [
                    'title' => "Bạn có {$pendingInvitations->count()} lời mời tham gia nhóm đồ án",
                    'desc'  => 'Vào mục Đăng ký đề tài để xác nhận Đồng ý hoặc Từ chối lời mời.',
                    'badge' => 'Cần phản hồi',
                    'color' => 'warning',
                    'url'   => route('student.topics.index'),
                ];
            }
            if (!$activeReg && !$pendingReg) {
                $actionItems[] = [
                    'title' => 'Bạn chưa đăng ký đề tài cho đợt hiện tại',
                    'desc'  => 'Xem danh sách đề tài đã được Bộ môn phê duyệt và lập nhóm đăng ký ngay.',
                    'badge' => 'Quan trọng',
                    'color' => 'danger',
                    'url'   => route('student.topics.index'),
                ];
            }
            if ($activeReg && $progress < 100) {
                $actionItems[] = [
                    'title' => "Cập nhật báo cáo tiến độ đồ án (Hiện tại: {$progress}%)",
                    'desc'  => 'Nộp tệp báo cáo hoặc liên kết mã nguồn để Giảng viên hướng dẫn theo dõi.',
                    'badge' => 'Đang thực hiện',
                    'color' => 'primary',
                    'url'   => route('student.progress.index'),
                ];
            }
            if ($isApprovedGrade) {
                $actionItems[] = [
                    'title' => 'Bảng điểm đồ án chính thức đã được công bố',
                    'desc'  => 'Xem chi tiết điểm thành phần và nhận xét đánh giá từ Giảng viên.',
                    'badge' => 'Hoàn tất',
                    'color' => 'success',
                    'url'   => route('grading.student'),
                ];
            }

            // Nhật ký hoạt động của Sinh viên
            if ($activeReg) {
                $activities->push([
                    'icon'  => 'fa-circle-check',
                    'color' => 'success',
                    'title' => "Đã được nhận vào đề tài [{$activeReg->topic->code}]",
                    'desc'  => $activeReg->topic->title,
                    'time'  => $activeReg->updated_at,
                    'url'   => route('student.topics.index'),
                ]);
                if ($myGrade) {
                    $activities->push([
                        'icon'  => 'fa-award',
                        'color' => $isApprovedGrade ? 'primary' : 'warning',
                        'title' => $isApprovedGrade ? 'Điểm đồ án đã được Bộ môn công bố' : 'Giảng viên đã chấm điểm, đang chờ Bộ môn duyệt',
                        'desc'  => "Đề tài [{$activeReg->topic->code}]",
                        'time'  => $myGrade->updated_at,
                        'url'   => route('grading.student'),
                    ]);
                }
            }

            $roleData = compact('activeReg', 'pendingReg', 'pendingInvitations', 'myGrade', 'isApprovedGrade', 'progress');
        }

        // =====================================================================
        // 2. DỮ LIỆU DÀNH CHO GIẢNG VIÊN HƯỚNG DẪN (lecturer)
        // =====================================================================
        elseif ($role === 'lecturer') {
            $myTopics = Topic::where('lecturer_id', $user->id)->get();
            $advisingGroups = TopicRegistration::with(['topic', 'acceptedMembers', 'grades'])
                ->where('status', 'approved')
                ->whereHas('topic', fn($q) => $q->where('lecturer_id', $user->id))
                ->latest()
                ->get();

            $pendingRegCount = TopicRegistration::where('status', 'pending')
                ->whereHas('topic', fn($q) => $q->where('lecturer_id', $user->id))
                ->count();

            $ungradedGroupsCount = $advisingGroups->filter(fn($g) => $g->grades->isEmpty())->count();
            $rejectedGradesCount = $advisingGroups->filter(fn($g) => $g->grades->where('status', 'rejected')->isNotEmpty())->count();
            $totalStudents = $advisingGroups->sum(fn($g) => $g->acceptedMembers->count());
            $avgProgress = $advisingGroups->count() > 0
                ? round($advisingGroups->avg(fn($g) => (int) ($g->current_progress ?? 0)), 1)
                : 0;

            $kpis = [
                [
                    'label' => 'Đề tài đã đề xuất',
                    'value' => $myTopics->count(),
                    'sub'   => $myTopics->where('status', 'approved')->count() . ' đã duyệt • ' . $myTopics->where('status', 'pending')->count() . ' chờ duyệt',
                    'icon'  => 'fa-lightbulb',
                    'color' => 'primary',
                    'url'   => route('lecturer.topics.index'),
                ],
                [
                    'label' => 'Nhóm đang hướng dẫn',
                    'value' => $advisingGroups->count() . ' nhóm',
                    'sub'   => "Tổng cộng {$totalStudents} sinh viên tham gia",
                    'icon'  => 'fa-users-rectangle',
                    'color' => 'info',
                    'url'   => route('lecturer.progress.index'),
                ],
                [
                    'label' => 'Tiến độ trung bình',
                    'value' => $avgProgress . '%',
                    'sub'   => 'Tính trên các nhóm đã tiếp nhận',
                    'icon'  => 'fa-bars-progress',
                    'color' => 'warning',
                    'url'   => route('lecturer.progress.index'),
                ],
                [
                    'label' => 'Nhóm chờ chấm điểm',
                    'value' => $ungradedGroupsCount,
                    'sub'   => $rejectedGradesCount > 0 ? "{$rejectedGradesCount} bảng điểm Bộ môn yêu cầu sửa" : 'Cấu hình % & chấm nhanh hệ 4',
                    'icon'  => 'fa-star-half-stroke',
                    'color' => 'success',
                    'url'   => route('grading.lecturer'),
                ],
            ];

            if ($pendingRegCount > 0) {
                $actionItems[] = [
                    'title' => "Có {$pendingRegCount} nhóm sinh viên đang chờ duyệt đăng ký đề tài",
                    'desc'  => 'Kiểm tra danh sách thành viên nhóm và phê duyệt tiếp nhận hướng dẫn.',
                    'badge' => "{$pendingRegCount} đơn mới",
                    'color' => 'warning',
                    'url'   => route('lecturer.registrations.index'),
                ];
            }
            if ($rejectedGradesCount > 0) {
                $actionItems[] = [
                    'title' => "Có {$rejectedGradesCount} bảng điểm bị Bộ môn trả lại yêu cầu chỉnh sửa",
                    'desc'  => 'Xem lý do góp ý của Bộ môn và cập nhật lại điểm cho sinh viên.',
                    'badge' => 'Cần sửa gấp',
                    'color' => 'danger',
                    'url'   => route('grading.lecturer', ['status' => 'rejected']),
                ];
            }
            if ($myTopics->where('status', 'rejected')->count() > 0) {
                $cnt = $myTopics->where('status', 'rejected')->count();
                $actionItems[] = [
                    'title' => "Có {$cnt} đề tài cần chỉnh sửa theo góp ý của Bộ môn",
                    'desc'  => 'Cập nhật lại nội dung/tài liệu đề cương và gửi duyệt lại.',
                    'badge' => 'Cần chỉnh sửa',
                    'color' => 'danger',
                    'url'   => route('lecturer.topics.index', ['status' => 'rejected']),
                ];
            }
            if ($ungradedGroupsCount > 0) {
                $actionItems[] = [
                    'title' => "Còn {$ungradedGroupsCount} nhóm hướng dẫn chưa nhập điểm đánh giá",
                    'desc'  => 'Thiết lập tỷ lệ % và nhập điểm tổng kết để gửi Bộ môn phê duyệt.',
                    'badge' => 'Chưa chấm',
                    'color' => 'primary',
                    'url'   => route('grading.lecturer', ['status' => 'ungraded']),
                ];
            }

            foreach ($myTopics->sortByDesc('updated_at')->take(3) as $t) {
                $activities->push([
                    'icon'  => $t->status === 'approved' ? 'fa-circle-check' : ($t->status === 'rejected' ? 'fa-rotate-left' : 'fa-file-lines'),
                    'color' => $t->status === 'approved' ? 'success' : ($t->status === 'rejected' ? 'danger' : 'primary'),
                    'title' => "Đề tài [{$t->code}] — " . match ($t->status) {
                        'approved' => 'Đã được Bộ môn phê duyệt',
                        'rejected' => 'Bộ môn yêu cầu chỉnh sửa',
                        'pending'  => 'Đang chờ Bộ môn phê duyệt',
                        default    => 'Đã lưu bản nháp',
                    },
                    'desc'  => $t->title,
                    'time'  => $t->updated_at,
                    'url'   => route('lecturer.topics.index'),
                ]);
            }
            foreach ($advisingGroups->take(3) as $g) {
                $activities->push([
                    'icon'  => 'fa-user-check',
                    'color' => 'info',
                    'title' => "Nhóm thực hiện đề tài [{$g->topic->code}] (Tiến độ: " . ($g->current_progress ?? 0) . "%)",
                    'desc'  => 'Thành viên: ' . $g->acceptedMembers->pluck('name')->join(', '),
                    'time'  => $g->updated_at,
                    'url'   => route('lecturer.progress.index'),
                ]);
            }

            $roleData = compact('advisingGroups', 'myTopics');
        }

        // =====================================================================
        // 3. DỮ LIỆU DÀNH CHO QUẢN LÝ BỘ MÔN (department_head)
        // =====================================================================
        elseif ($role === 'department_head') {
            $deptId = $user->department_id;
            $deptTopics = Topic::with('lecturer')
                ->where('status', '!=', 'draft')
                ->when($deptId, fn($q) => $q->where('department_id', $deptId))
                ->latest()
                ->get();

            $deptGroups = TopicRegistration::with(['topic.lecturer', 'acceptedMembers', 'grades'])
                ->where('status', 'approved')
                ->when($deptId, fn($q) => $q->whereHas('topic', fn($tq) => $tq->where('department_id', $deptId)))
                ->latest()
                ->get();

            $pendingTopicsCount = $deptTopics->where('status', 'pending')->count();
            $pendingGradesCount = $deptGroups->filter(fn($g) => $g->grades->where('status', 'submitted')->isNotEmpty())->count();
            $approvedGradesCount = $deptGroups->filter(fn($g) => $g->grades->where('status', 'approved')->isNotEmpty())->count();
            $totalStudents = $deptGroups->sum(fn($g) => $g->acceptedMembers->count());

            $kpis = [
                [
                    'label' => 'Đề tài chờ phê duyệt',
                    'value' => $pendingTopicsCount,
                    'sub'   => 'Tổng ' . $deptTopics->where('status', 'approved')->count() . ' đề tài đã duyệt trong Bộ môn',
                    'icon'  => 'fa-clipboard-check',
                    'color' => 'warning',
                    'url'   => route('department.topics.index', ['status' => 'pending']),
                ],
                [
                    'label' => 'Nhóm & SV thực hiện',
                    'value' => $deptGroups->count() . ' nhóm',
                    'sub'   => "Tổng cộng {$totalStudents} sinh viên đang làm đồ án",
                    'icon'  => 'fa-people-group',
                    'color' => 'primary',
                    'url'   => route('reports.index'),
                ],
                [
                    'label' => 'Bảng điểm chờ duyệt',
                    'value' => $pendingGradesCount,
                    'sub'   => "Đã công bố chính thức {$approvedGradesCount} nhóm",
                    'icon'  => 'fa-stamp',
                    'color' => 'danger',
                    'url'   => route('grading.department', ['status' => 'pending']),
                ],
                [
                    'label' => 'Tiến độ TB Bộ môn',
                    'value' => ($deptGroups->count() > 0 ? round($deptGroups->avg(fn($g) => (int) ($g->current_progress ?? 0)), 1) : 0) . '%',
                    'sub'   => 'Xem báo cáo & xuất Excel / PDF',
                    'icon'  => 'fa-chart-pie',
                    'color' => 'success',
                    'url'   => route('reports.index'),
                ],
            ];

            if ($pendingTopicsCount > 0) {
                $actionItems[] = [
                    'title' => "Có {$pendingTopicsCount} đề tài mới do Giảng viên đề xuất đang chờ duyệt",
                    'desc'  => 'Kiểm tra nội dung, tải tệp đề cương và phê duyệt công bố cho sinh viên.',
                    'badge' => "{$pendingTopicsCount} chờ duyệt",
                    'color' => 'warning',
                    'url'   => route('department.topics.index', ['status' => 'pending']),
                ];
            }
            if ($pendingGradesCount > 0) {
                $actionItems[] = [
                    'title' => "Có {$pendingGradesCount} bảng điểm nhóm đồ án đang chờ Bộ môn phê duyệt",
                    'desc'  => 'Rà soát tỷ lệ % và điểm số để công bố chính thức cho sinh viên.',
                    'badge' => "{$pendingGradesCount} bảng điểm",
                    'color' => 'danger',
                    'url'   => route('grading.department', ['status' => 'pending']),
                ];
            }

            foreach ($deptTopics->take(4) as $t) {
                $activities->push([
                    'icon'  => $t->status === 'approved' ? 'fa-circle-check' : 'fa-file-circle-plus',
                    'color' => $t->status === 'approved' ? 'success' : 'warning',
                    'title' => "[{$t->code}] " . ($t->status === 'pending' ? 'Đề tài mới chờ duyệt' : 'Đã cập nhật trạng thái đề tài'),
                    'desc'  => "{$t->title} — GV: " . ($t->lecturer->name ?? ''),
                    'time'  => $t->updated_at,
                    'url'   => route('department.topics.index'),
                ]);
            }

            $pendingTopicsList = $deptTopics->where('status', 'pending')->take(5);
            $roleData = compact('pendingTopicsList', 'deptGroups');
        }

        // =====================================================================
        // 4. DỮ LIỆU DÀNH CHO QUẢN TRỊ VIÊN HỆ THỐNG (admin)
        // =====================================================================
        else {
            $totalUsers = User::count();
            $blockedUsers = User::where('status', 'blocked')->count();
            $totalTopics = Topic::count();
            $pendingTopicsCount = Topic::where('status', 'pending')->count();
            $approvedGroupsCount = TopicRegistration::where('status', 'approved')->count();
            $pendingGradesCount = TopicRegistration::where('status', 'approved')
                ->whereHas('grades', fn($q) => $q->where('status', 'submitted'))
                ->count();

            $userRoleStats = [
                'student'         => User::where('role', 'student')->count(),
                'lecturer'        => User::where('role', 'lecturer')->count(),
                'department_head' => User::where('role', 'department_head')->count(),
                'admin'           => User::where('role', 'admin')->count(),
            ];

            $kpis = [
                [
                    'label' => 'Tổng tài khoản hệ thống',
                    'value' => $totalUsers,
                    'sub'   => "{$userRoleStats['student']} SV • {$userRoleStats['lecturer']} GV • {$blockedUsers} bị khóa",
                    'icon'  => 'fa-users-gear',
                    'color' => 'primary',
                    'url'   => route('admin.users.index'),
                ],
                [
                    'label' => 'Tổng đề tài toàn trường',
                    'value' => $totalTopics,
                    'sub'   => Topic::where('status', 'approved')->count() . " đã duyệt • {$pendingTopicsCount} chờ duyệt",
                    'icon'  => 'fa-layer-group',
                    'color' => 'info',
                    'url'   => route('department.topics.index'),
                ],
                [
                    'label' => 'Nhóm đồ án hoạt động',
                    'value' => $approvedGroupsCount,
                    'sub'   => 'Đang triển khai trong các bộ môn',
                    'icon'  => 'fa-diagram-project',
                    'color' => 'warning',
                    'url'   => route('reports.index'),
                ],
                [
                    'label' => 'Bảng điểm chờ duyệt',
                    'value' => $pendingGradesCount,
                    'sub'   => Department::count() . ' Bộ môn • ' . ProjectPeriod::count() . ' Đợt đồ án',
                    'icon'  => 'fa-stamp',
                    'color' => 'success',
                    'url'   => route('grading.department'),
                ],
            ];

            if ($pendingTopicsCount > 0) {
                $actionItems[] = [
                    'title' => "Toàn hệ thống có {$pendingTopicsCount} đề tài đang chờ phê duyệt",
                    'desc'  => 'Có thể kiểm tra và phê duyệt trực tiếp tại phân hệ Phê duyệt đề tài.',
                    'badge' => "{$pendingTopicsCount} đề tài",
                    'color' => 'warning',
                    'url'   => route('department.topics.index', ['status' => 'pending']),
                ];
            }
            if ($pendingGradesCount > 0) {
                $actionItems[] = [
                    'title' => "Có {$pendingGradesCount} bảng điểm đang chờ phê duyệt công bố",
                    'desc'  => 'Kiểm tra danh sách điểm các nhóm đồ án đã chấm.',
                    'badge' => "{$pendingGradesCount} bảng điểm",
                    'color' => 'danger',
                    'url'   => route('grading.department', ['status' => 'pending']),
                ];
            }
            if ($blockedUsers > 0) {
                $actionItems[] = [
                    'title' => "Hiện có {$blockedUsers} tài khoản đang ở trạng thái bị khóa",
                    'desc'  => 'Quản lý trạng thái mở khóa hoặc cấp lại mật khẩu cho người dùng.',
                    'badge' => 'Tài khoản',
                    'color' => 'secondary',
                    'url'   => route('admin.users.index'),
                ];
            }

            foreach (Topic::with('lecturer')->latest('updated_at')->take(3)->get() as $t) {
                $activities->push([
                    'icon'  => 'fa-book',
                    'color' => $t->status === 'approved' ? 'success' : 'primary',
                    'title' => "Đề tài [{$t->code}] ({$t->status})",
                    'desc'  => "{$t->title} — GV: " . ($t->lecturer->name ?? ''),
                    'time'  => $t->updated_at,
                    'url'   => route('department.topics.index'),
                ]);
            }
            foreach (TopicRegistration::with(['topic', 'leader'])->latest('updated_at')->take(3)->get() as $r) {
                $activities->push([
                    'icon'  => 'fa-user-plus',
                    'color' => 'info',
                    'title' => "Đăng ký nhóm đề tài [" . ($r->topic->code ?? '') . "]",
                    'desc'  => "Nhóm trưởng: " . ($r->leader->name ?? '') . " • Trạng thái: {$r->status}",
                    'time'  => $r->updated_at,
                    'url'   => route('reports.index'),
                ]);
            }

            $roleData = compact('userRoleStats');
        }

        $activities = $activities
            ->filter(fn($item) => !empty($item['time']))
            ->sortByDesc('time')
            ->take(6)
            ->values();

        return view('dashboard', array_merge([
            'user'          => $user,
            'role'          => $role,
           'activePeriods' => $activePeriods,
            'kpis'          => $kpis,
            'actionItems'   => $actionItems,
            'activities'    => $activities,
        ], $roleData));
    }
}