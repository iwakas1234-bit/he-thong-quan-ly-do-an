<?php

namespace App\Services;

use App\Models\ProjectGrade;
use App\Models\Topic;
use App\Models\TopicRegistration;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NotificationBellService
{
    public static function getForUser(User $user): array
    {
        $items = collect();
        $role = $user->role;

        // =====================================================================
        // 1. THÔNG BÁO DÀNH CHO SINH VIÊN (student)
        // =====================================================================
        if ($role === 'student') {
            // 1.1 Lời mời tham gia nhóm đồ án
            $invitations = TopicRegistration::with(['topic', 'leader'])
                ->where('status', 'inviting')
                ->whereHas('members', function ($q) use ($user) {
                    $q->where('users.id', $user->id)
                      ->where('topic_registration_members.status', 'pending');
                })
                ->latest('updated_at')
                ->get();

            foreach ($invitations as $inv) {
                $items->push([
                    'icon'    => 'fa-user-plus',
                    'color'   => 'warning',
                    'title'   => 'Bạn vừa được mời vào nhóm đồ án',
                    'message' => ($inv->leader->name ?? 'Nhóm trưởng') . " mời bạn tham gia đề tài [{$inv->topic->code}] {$inv->topic->title}.",
                    'time'    => $inv->updated_at,
                    'url'     => route('student.topics.index'),
                    'urgent'  => true,
                ]);
            }

            // 1.2 Kết quả duyệt đơn đăng ký đề tài
            $myRegs = TopicRegistration::with('topic')
                ->whereIn('status', ['approved', 'rejected'])
                ->whereHas('members', fn($q) => $q->where('users.id', $user->id))
                ->latest('updated_at')
                ->take(4)
                ->get();

            foreach ($myRegs as $reg) {
                $isOk = $reg->status === 'approved';
                $items->push([
                    'icon'    => $isOk ? 'fa-circle-check' : 'fa-circle-xmark',
                    'color'   => $isOk ? 'success' : 'danger',
                    'title'   => $isOk ? 'Đăng ký đề tài đã được GVHD duyệt' : 'Đơn đăng ký đề tài bị từ chối',
                    'message' => "Đề tài [{$reg->topic->code}] {$reg->topic->title}.",
                    'time'    => $reg->updated_at,
                    'url'     => $isOk ? route('student.progress.index') : route('student.topics.index'),
                    'urgent'  => false,
                ]);
            }

            // 1.3 Giảng viên tạo mốc tiến độ mới / nhận xét báo cáo tiến độ
            $approvedRegIds = $myRegs->where('status', 'approved')->pluck('id');
            if ($approvedRegIds->isNotEmpty()) {
                if (Schema::hasTable('progress_milestones')) {
                    $milestones = DB::table('progress_milestones')
                        ->whereIn('topic_registration_id', $approvedRegIds)
                        ->orderByDesc('created_at')
                        ->take(3)
                        ->get();

                    foreach ($milestones as $ms) {
                        $items->push([
                            'icon'    => 'fa-flag-checkered',
                            'color'   => 'info',
                            'title'   => 'Giảng viên vừa giao mốc tiến độ mới',
                            'message' => $ms->title ?? 'Kiểm tra hạn nộp báo cáo tiến độ mới.',
                            'time'    => $ms->created_at,
                            'url'     => route('student.progress.index'),
                            'urgent'  => false,
                        ]);
                    }
                }

                if (Schema::hasTable('progress_reports') && Schema::hasColumn('progress_reports', 'status')) {
                    $reviewedReports = DB::table('progress_reports')
                        ->whereIn('topic_registration_id', $approvedRegIds)
                        ->whereIn('status', ['approved', 'reviewed', 'rejected', 'needs_revision'])
                        ->orderByDesc('updated_at')
                        ->take(3)
                        ->get();

                    foreach ($reviewedReports as $rep) {
                        $items->push([
                            'icon'    => 'fa-comment-dots',
                            'color'   => 'primary',
                            'title'   => 'GVHD đã nhận xét báo cáo tiến độ',
                            'message' => $rep->title ?? 'Báo cáo tiến độ của nhóm đã được giảng viên phản hồi.',
                            'time'    => $rep->updated_at,
                            'url'     => route('student.progress.index'),
                            'urgent'  => false,
                        ]);
                    }
                }
            }

            // 1.4 Điểm đồ án chính thức đã được công bố
            $approvedGrades = ProjectGrade::with('registration.topic')
                ->where('user_id', $user->id)
                ->where('status', 'approved')
                ->latest('approved_at')
                ->take(2)
                ->get();

            foreach ($approvedGrades as $gr) {
                $topicCode = $gr->registration->topic->code ?? '';
                $items->push([
                    'icon'    => 'fa-award',
                    'color'   => 'success',
                    'title'   => 'Điểm đồ án chính thức đã được công bố',
                    'message' => "Đề tài [{$topicCode}] — Tổng kết: " . number_format($gr->total_score, 2) . " ({$gr->letter_grade}).",
                    'time'    => $gr->approved_at ?? $gr->updated_at,
                    'url'     => route('grading.student'),
                    'urgent'  => true,
                ]);
            }
        }

        // =====================================================================
        // 2. THÔNG BÁO DÀNH CHO GIẢNG VIÊN (lecturer)
        // =====================================================================
        elseif ($role === 'lecturer') {
            // 2.1 Đề tài của bạn được Bộ môn duyệt hoặc yêu cầu chỉnh sửa
            $topicDecisions = Topic::where('lecturer_id', $user->id)
                ->whereIn('status', ['approved', 'rejected'])
                ->latest('updated_at')
                ->take(4)
                ->get();

            foreach ($topicDecisions as $t) {
                $isApproved = $t->status === 'approved';
                $items->push([
                    'icon'    => $isApproved ? 'fa-circle-check' : 'fa-rotate-left',
                    'color'   => $isApproved ? 'success' : 'danger',
                    'title'   => $isApproved ? 'Đề tài của bạn đã được Bộ môn duyệt' : 'Đề tài cần chỉnh sửa theo góp ý Bộ môn',
                    'message' => "[{$t->code}] {$t->title}",
                    'time'    => $t->approved_at ?? $t->updated_at,
                    'url'     => route('lecturer.topics.index', ['status' => $t->status]),
                    'urgent'  => !$isApproved,
                ]);
            }

            // 2.2 Đề tài của bạn vừa có nhóm sinh viên đăng ký
            $newRegistrations = TopicRegistration::with(['topic', 'leader'])
                ->where('status', 'pending')
                ->whereHas('topic', fn($q) => $q->where('lecturer_id', $user->id))
                ->latest('updated_at')
                ->get();

            foreach ($newRegistrations as $reg) {
                $items->push([
                    'icon'    => 'fa-user-check',
                    'color'   => 'warning',
                    'title'   => 'Đề tài của bạn vừa có sinh viên đăng ký',
                    'message' => "Nhóm trưởng " . ($reg->leader->name ?? '') . " đăng ký đề tài [{$reg->topic->code}] {$reg->topic->title}.",
                    'time'    => $reg->updated_at,
                    'url'     => route('lecturer.registrations.index'),
                    'urgent'  => true,
                ]);
            }

            // 2.3 Sinh viên vừa nộp báo cáo tiến độ mới
            if (Schema::hasTable('progress_reports')) {
                $myRegIds = TopicRegistration::where('status', 'approved')
                    ->whereHas('topic', fn($q) => $q->where('lecturer_id', $user->id))
                    ->pluck('id');

                if ($myRegIds->isNotEmpty()) {
                    $newReports = DB::table('progress_reports')
                        ->whereIn('topic_registration_id', $myRegIds)
                        ->orderByDesc('created_at')
                        ->take(4)
                        ->get();

                    foreach ($newReports as $rep) {
                        $items->push([
                            'icon'    => 'fa-file-arrow-up',
                            'color'   => 'info',
                            'title'   => 'Sinh viên vừa nộp báo cáo tiến độ',
                            'message' => $rep->title ?? 'Có báo cáo tiến độ mới cần giảng viên xem xét.',
                            'time'    => $rep->created_at,
                            'url'     => route('lecturer.progress.index'),
                            'urgent'  => false,
                        ]);
                    }
                }
            }

            // 2.4 Bảng điểm bị Bộ môn trả lại yêu cầu sửa
            $rejectedGrades = TopicRegistration::with('topic')
                ->whereHas('topic', fn($q) => $q->where('lecturer_id', $user->id))
                ->whereHas('grades', fn($q) => $q->where('status', 'rejected'))
                ->latest('updated_at')
                ->get();

            foreach ($rejectedGrades as $rg) {
                $items->push([
                    'icon'    => 'fa-triangle-exclamation',
                    'color'   => 'danger',
                    'title'   => 'Bộ môn trả lại bảng điểm yêu cầu chỉnh sửa',
                    'message' => "Nhóm đề tài [{$rg->topic->code}] {$rg->topic->title}.",
                    'time'    => $rg->updated_at,
                    'url'     => route('grading.lecturer', ['status' => 'rejected']),
                    'urgent'  => true,
                ]);
            }
        }

        // =====================================================================
        // 3. THÔNG BÁO DÀNH CHO QUẢN LÝ BỘ MÔN (department_head)
        // =====================================================================
        elseif ($role === 'department_head') {
            $deptId = $user->department_id;

            // 3.1 Đề tài mới do Giảng viên gửi lên chờ phê duyệt
            $pendingTopics = Topic::with('lecturer')
                ->where('status', 'pending')
                ->when($deptId, fn($q) => $q->where('department_id', $deptId))
                ->latest('updated_at')
                ->get();

            foreach ($pendingTopics as $t) {
                $items->push([
                    'icon'    => 'fa-clipboard-check',
                    'color'   => 'warning',
                    'title'   => 'Đề tài mới đang chờ Bộ môn phê duyệt',
                    'message' => "[{$t->code}] {$t->title} — GV: " . ($t->lecturer->name ?? ''),
                    'time'    => $t->updated_at,
                    'url'     => route('department.topics.index', ['status' => 'pending']),
                    'urgent'  => true,
                ]);
            }

            // 3.2 Bảng điểm mới do GVHD gửi lên chờ Bộ môn duyệt
            $pendingGradeGroups = TopicRegistration::with('topic.lecturer')
                ->where('status', 'approved')
                ->when($deptId, fn($q) => $q->whereHas('topic', fn($tq) => $tq->where('department_id', $deptId)))
                ->whereHas('grades', fn($q) => $q->where('status', 'submitted'))
                ->latest('updated_at')
                ->get();

            foreach ($pendingGradeGroups as $pg) {
                $items->push([
                    'icon'    => 'fa-stamp',
                    'color'   => 'danger',
                    'title'   => 'Bảng điểm mới đang chờ duyệt công bố',
                    'message' => "Đề tài [{$pg->topic->code}] — GVHD: " . ($pg->topic->lecturer->name ?? ''),
                    'time'    => $pg->updated_at,
                    'url'     => route('grading.department', ['status' => 'pending']),
                    'urgent'  => true,
                ]);
            }
        }

        // =====================================================================
        // 4. THÔNG BÁO DÀNH CHO QUẢN TRỊ VIÊN (admin)
        // =====================================================================
        else {
            // 4.1 Đề tài chờ duyệt toàn trường
            $pendingTopics = Topic::with('lecturer')
                ->where('status', 'pending')
                ->latest('updated_at')
                ->take(5)
                ->get();

            foreach ($pendingTopics as $t) {
                $items->push([
                    'icon'    => 'fa-file-circle-question',
                    'color'   => 'warning',
                    'title'   => 'Đề tài toàn trường đang chờ duyệt',
                    'message' => "[{$t->code}] {$t->title} — GV: " . ($t->lecturer->name ?? ''),
                    'time'    => $t->updated_at,
                    'url'     => route('department.topics.index', ['status' => 'pending']),
                    'urgent'  => true,
                ]);
            }

            // 4.2 Bảng điểm chờ duyệt toàn trường
            $pendingGrades = TopicRegistration::with('topic.lecturer')
                ->where('status', 'approved')
                ->whereHas('grades', fn($q) => $q->where('status', 'submitted'))
                ->latest('updated_at')
                ->take(5)
                ->get();

            foreach ($pendingGrades as $pg) {
                $items->push([
                    'icon'    => 'fa-stamp',
                    'color'   => 'danger',
                    'title'   => 'Bảng điểm đang chờ phê duyệt',
                    'message' => "Đề tài [{$pg->topic->code}] — GVHD: " . ($pg->topic->lecturer->name ?? ''),
                    'time'    => $pg->updated_at,
                    'url'     => route('grading.department', ['status' => 'pending']),
                    'urgent'  => true,
                ]);
            }

            // 4.3 Người dùng mới tạo gần đây
            $recentUsers = User::latest('created_at')->take(3)->get();
            foreach ($recentUsers as $u) {
                $items->push([
                    'icon'    => 'fa-user-shield',
                    'color'   => 'primary',
                    'title'   => 'Tài khoản người dùng mới trong hệ thống',
                    'message' => "{$u->name} ({$u->email}) — Vai trò: {$u->role}",
                    'time'    => $u->created_at,
                    'url'     => route('admin.users.index'),
                    'urgent'  => false,
                ]);
            }
        }

        // Sắp xếp mới nhất lên đầu và tính trạng thái đã đọc dựa trên session
        $readAt = session('notifications_read_at');
        $readTimestamp = $readAt ? Carbon::parse($readAt) : null;

        $sorted = $items
            ->filter(fn($i) => !empty($i['time']))
            ->sortByDesc('time')
            ->take(12)
            ->map(function ($i) use ($readTimestamp) {
                $itemTime = Carbon::parse($i['time']);
                $i['is_unread'] = !$readTimestamp || $itemTime->gt($readTimestamp);
                $i['time_ago'] = $itemTime->locale('vi')->diffForHumans();
                return $i;
            })
            ->values();

        return [
            'items'        => $sorted,
            'unread_count' => $sorted->where('is_unread', true)->count(),
        ];
    }
}