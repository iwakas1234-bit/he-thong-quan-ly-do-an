@extends('layouts.app')

@section('title', 'Xem điểm đồ án')
@section('page_title', 'Kết quả & Bảng điểm Đồ án Cá nhân')

@section('content')

@php
    $getUserCode = fn($u) => $u->student_code ?? $u->code ?? $u->user_code ?? '';
    $gradeBadgeColor = fn($letter) => match ($letter) {
        'A' => 'bg-success',
        'B+', 'B' => 'bg-primary',
        'C+', 'C' => 'bg-info text-dark',
        'D+', 'D' => 'bg-warning text-dark',
        'F' => 'bg-danger',
        default => 'bg-secondary',
    };
@endphp

@forelse($myRegistrations as $reg)
    @php
        $myGrade = $reg->grades->firstWhere('user_id', $user->id);
        $wAdv = $reg->advisor_weight ?? 30;
        $wRev = $reg->reviewer_weight ?? 30;
        $wCou = $reg->council_weight ?? 40;
    @endphp
    <div class="card border-0 shadow-sm mb-4 border-start border-4 {{ $myGrade && $myGrade->status === 'approved' ? 'border-success' : 'border-warning' }}">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <span class="badge bg-primary me-1">{{ $reg->topic->code }}</span>
                <span class="fw-bold text-dark">{{ $reg->topic->title }}</span>
                <div class="small text-muted mt-1">
                    Đợt: <strong>{{ $reg->period->name ?? '' }}</strong> •
                    GVHD: <strong>{{ ($reg->topic->lecturer->academic_rank ?? '') . ' ' . ($reg->topic->lecturer->name ?? '') }}</strong>
                </div>
            </div>
            <div>
                @if($myGrade && $myGrade->status === 'approved')
                    <span class="badge bg-success fs-6"><i class="fa-solid fa-circle-check me-1"></i> Đã công bố điểm chính thức</span>
                @elseif($myGrade)
                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i> Đang chờ Bộ môn phê duyệt điểm</span>
                @else
                    <span class="badge bg-secondary">Chưa có điểm</span>
                @endif
            </div>
        </div>

        <div class="card-body">
            <div class="small text-muted mb-3">
                <strong>Cơ cấu tính điểm đề tài:</strong>
                GVHD ({{ $wAdv }}%)
                @if($wRev > 0) + Giảng viên phản biện ({{ $wRev }}%) @endif
                @if($wCou > 0) + Hội đồng bảo vệ ({{ $wCou }}%) @endif
            </div>

            @if($myGrade && $myGrade->status === 'approved')
                @php
                    $gpa4 = \App\Models\ProjectGrade::toGpa4((float) $myGrade->total_score);
                @endphp
                <div class="table-responsive">
                    <table class="table table-bordered align-middle text-center mb-2">
                        <thead class="table-light small text-uppercase">
                            <tr>
                                <th>Sinh viên</th>
                                @if($wAdv > 0) <th>Điểm GVHD ({{ $wAdv }}%)</th> @endif
                                @if($wRev > 0) <th>Điểm Phản biện ({{ $wRev }}%)</th> @endif
                                @if($wCou > 0) <th>Điểm Hội đồng ({{ $wCou }}%)</th> @endif
                                <th class="bg-primary-subtle">Hệ 10</th>
                                <th class="bg-primary-subtle">Hệ 4.0</th>
                                <th class="bg-primary-subtle">Điểm Chữ</th>
                                <th>Kết quả</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="text-start fw-bold">
                                    {{ $user->name }}
                                    @if($getUserCode($user)) <span class="text-muted fw-normal">({{ $getUserCode($user) }})</span> @endif
                                </td>
                                @if($wAdv > 0) <td class="fw-semibold">{{ number_format($myGrade->advisor_score, 2) }}</td> @endif
                                @if($wRev > 0) <td class="fw-semibold">{{ number_format($myGrade->reviewer_score, 2) }}</td> @endif
                                @if($wCou > 0) <td class="fw-semibold">{{ number_format($myGrade->council_score, 2) }}</td> @endif
                                <td class="fw-bold fs-5 text-primary">{{ number_format($myGrade->total_score, 2) }}</td>
                                <td class="fw-bold fs-5 text-dark">{{ number_format($gpa4, 1) }}</td>
                                <td>
                                    <span class="badge {{ $gradeBadgeColor($myGrade->letter_grade) }} fs-6 px-3">
                                        {{ $myGrade->letter_grade }}
                                    </span>
                                </td>
                                <td>
                                    @if($myGrade->total_score >= 4.0)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Đạt</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Không đạt</span>
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                @if($myGrade->comment)
                    <div class="alert alert-light border small mb-0 mt-2">
                        <strong><i class="fa-solid fa-comment-dots text-primary me-1"></i> Nhận xét đánh giá:</strong>
                        {{ $myGrade->comment }}
                    </div>
                @endif
            @else
                <div class="text-center py-3 text-muted small">
                    Điểm chi tiết sẽ hiển thị ngay sau khi Giảng viên hoàn tất chấm điểm và Quản lý Bộ môn phê duyệt công bố.
                </div>
            @endif
        </div>
    </div>
@empty
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5 text-muted">
            Bạn chưa tham gia đề tài đồ án nào trong hệ thống.
        </div>
    </div>
@endforelse
@endsection