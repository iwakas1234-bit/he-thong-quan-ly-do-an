<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Báo cáo Tổng hợp Đồ án - CTUT</title>
    <style>
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 13pt;
            color: #000;
            margin: 20px;
        }
        table.header-table { width: 100%; border: none; margin-bottom: 15px; }
        table.header-table td { border: none; vertical-align: top; text-align: center; }
        .school-name { font-weight: bold; font-size: 12pt; text-transform: uppercase; }
        .dept-name { font-weight: bold; font-size: 12pt; text-transform: uppercase; text-decoration: underline; }
        .motto { font-weight: bold; font-size: 12pt; }
        .report-title { text-align: center; font-weight: bold; font-size: 15pt; text-transform: uppercase; margin: 15px 0 5px; }
        .report-sub { text-align: center; font-style: italic; font-size: 12pt; margin-bottom: 15px; }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11.5pt;
        }
        table.data-table th, table.data-table td {
            border: 1px solid #000;
            padding: 6px 8px;
        }
        table.data-table th {
            background-color: #e9ecef;
            font-weight: bold;
            text-align: center;
        }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .fw-bold { font-weight: bold; }

        table.sign-table { width: 100%; border: none; margin-top: 25px; }
        table.sign-table td { border: none; text-align: center; width: 50%; vertical-align: top; }

        @media print {
            .no-print { display: none !important; }
            body { margin: 0; }
        }
    </style>
</head>
<body>

@php
    $getUserCode = fn($u) => $u->student_code ?? $u->code ?? $u->user_code ?? '';
    $titles = [
        'grades'   => 'BẢNG TỔNG HỢP ĐIỂM ĐỒ ÁN / THỰC TẬP TỐT NGHIỆP',
        'topics'   => 'DANH SÁCH PHÂN CÔNG ĐỀ TÀI VÀ NHÓM SINH VIÊN THỰC HIỆN',
        'progress' => 'BÁO CÁO TỔNG HỢP TIẾN ĐỘ THỰC HIỆN ĐỒ ÁN',
    ];
    $reportTitle = $titles[$reportType] ?? $titles['grades'];
@endphp

@if(!$isExcel)
    <div class="no-print" style="background:#f8f9fa; padding:10px 15px; border:1px solid #dee2e6; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center; font-family: Arial, sans-serif;">
        <span style="font-size:14px;"><strong>Xem trước bản in A4:</strong> Bấm nút bên phải để in trực tiếp hoặc chọn <em>"Save as PDF / Lưu dưới dạng PDF"</em>.</span>
        <button onclick="window.print()" style="background:#0d6efd; color:#fff; border:none; padding:8px 16px; border-radius:4px; cursor:pointer; font-weight:bold;">
            In / Lưu file PDF
        </button>
    </div>
@endif

<table class="header-table">
    <tr>
        <td style="width: 48%;">
            <div class="school-name">TRƯỜNG ĐẠI HỌC KỸ THUẬT - CÔNG NGHỆ CẦN THƠ</div>
            <div class="dept-name">{{ $selectedDepartment ? $selectedDepartment->name : 'KHOA CÔNG NGHỆ THÔNG TIN' }}</div>
        </td>
        <td style="width: 52%;">
            <div class="motto">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
            <div style="font-weight:bold; text-decoration: underline;">Độc lập - Tự do - Hạnh phúc</div>
        </td>
    </tr>
</table>

<div class="report-title">{{ $reportTitle }}</div>
<div class="report-sub">
    Đợt: {{ $selectedPeriod ? $selectedPeriod->name . ' (' . $selectedPeriod->academic_year . ')' : 'Tất cả các đợt' }}
    • Ngày xuất báo cáo: {{ date('d/m/Y') }}
</div>

@if($reportType === 'grades')
    <table class="data-table">
        <thead>
            <tr>
                <th style="width:40px;">STT</th>
                <th style="width:105px;">MSSV</th>
                <th>Họ và tên Sinh viên</th>
                <th>Mã ĐT</th>
                <th>Tên đề tài</th>
                <th>GVHD</th>
                <th>GVHD</th>
                <th>PB</th>
                <th>HĐ</th>
                <th>Hệ 10</th>
                <th>Hệ 4</th>
                <th>Chữ</th>
                <th>Kết quả</th>
            </tr>
        </thead>
        <tbody>
            @forelse($gradedRows as $idx => $row)
                @php
                    $reg = $row['registration'];
                    $st = $row['student'];
                    $g = $row['grade'];
                    $gpa4 = $g ? \App\Models\ProjectGrade::toGpa4((float)$g->total_score) : null;
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-center">{{ $getUserCode($st) }}</td>
                    <td class="text-left fw-bold">{{ $st->name }}</td>
                    <td class="text-center">{{ $reg->topic->code }}</td>
                    <td class="text-left">{{ $reg->topic->title }}</td>
                    <td class="text-left">{{ $reg->topic->lecturer->name ?? '' }}</td>
                    <td class="text-center">{{ $g && $g->advisor_score !== null ? number_format($g->advisor_score, 2) : '-' }}</td>
                    <td class="text-center">{{ $g && $g->reviewer_score !== null ? number_format($g->reviewer_score, 2) : '-' }}</td>
                    <td class="text-center">{{ $g && $g->council_score !== null ? number_format($g->council_score, 2) : '-' }}</td>
                    <td class="text-center fw-bold">{{ $g ? number_format($g->total_score, 2) : '' }}</td>
                    <td class="text-center">{{ $g ? number_format($gpa4, 1) : '' }}</td>
                    <td class="text-center fw-bold">{{ $g->letter_grade ?? '' }}</td>
                    <td class="text-center">
                        @if($g)
                            {{ $g->total_score >= 4.0 ? 'Đạt' : 'Không đạt' }}
                        @else
                            Chưa chấm
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="13" class="text-center">Không có dữ liệu bảng điểm.</td></tr>
            @endforelse
        </tbody>
    </table>

@elseif($reportType === 'topics')
    <table class="data-table">
        <thead>
            <tr>
                <th style="width:40px;">STT</th>
                <th style="width:105px;">Mã ĐT</th>
                <th>Tên đề tài</th>
                <th>Giảng viên hướng dẫn</th>
                <th>MSSV</th>
                <th>Sinh viên thực hiện</th>
                <th>Vai trò</th>
            </tr>
        </thead>
        <tbody>
            @php $stt = 1; @endphp
            @forelse($registrations as $reg)
                @foreach($reg->acceptedMembers as $m)
                    <tr>
                        <td class="text-center">{{ $stt++ }}</td>
                        <td class="text-center fw-bold">{{ $reg->topic->code }}</td>
                        <td class="text-left">{{ $reg->topic->title }}</td>
                        <td class="text-left">{{ ($reg->topic->lecturer->academic_rank ?? '') . ' ' . ($reg->topic->lecturer->name ?? '') }}</td>
                        <td class="text-center">{{ $getUserCode($m) }}</td>
                        <td class="text-left fw-bold">{{ $m->name }}</td>
                        <td class="text-center">{{ $m->id === $reg->leader_id ? 'Nhóm trưởng' : 'Thành viên' }}</td>
                    </tr>
                @endforeach
            @empty
                <tr><td colspan="7" class="text-center">Không có dữ liệu nhóm thực hiện.</td></tr>
            @endforelse
        </tbody>
    </table>

@else
    <table class="data-table">
        <thead>
            <tr>
                <th style="width:40px;">STT</th>
                <th style="width:105px;">Mã ĐT</th>
                <th>Tên đề tài</th>
                <th>Giảng viên hướng dẫn</th>
                <th>Danh sách Sinh viên</th>
                <th style="width:110px;">Tiến độ (%)</th>
                <th style="width:130px;">Đánh giá</th>
            </tr>
        </thead>
        <tbody>
            @forelse($registrations as $idx => $reg)
                @php $prog = (int) ($reg->current_progress ?? 0); @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-center fw-bold">{{ $reg->topic->code }}</td>
                    <td class="text-left">{{ $reg->topic->title }}</td>
                    <td class="text-left">{{ ($reg->topic->lecturer->academic_rank ?? '') . ' ' . ($reg->topic->lecturer->name ?? '') }}</td>
                    <td class="text-left">{{ $reg->acceptedMembers->pluck('name')->join(', ') }}</td>
                    <td class="text-center fw-bold">{{ $prog }}%</td>
                    <td class="text-center">
                        {{ $prog >= 80 ? 'Đạt tiến độ' : ($prog >= 40 ? 'Đang triển khai' : 'Cần đôn đốc') }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center">Không có dữ liệu tiến độ.</td></tr>
            @endforelse
        </tbody>
    </table>
@endif

<table class="sign-table">
    <tr>
        <td>
            <div class="fw-bold">NGƯỜI LẬP BIỂU</div>
            <div style="font-style: italic; font-size: 11pt;">(Ký và ghi rõ họ tên)</div>
            <br><br><br>
            <div class="fw-bold">{{ $user->name }}</div>
        </td>
        <td>
            <div style="font-style: italic; font-size: 11pt;">Cần Thơ, ngày {{ date('d') }} tháng {{ date('m') }} năm {{ date('Y') }}</div>
            <div class="fw-bold">TRƯỞNG BỘ MÔN / KHOA</div>
            <div style="font-style: italic; font-size: 11pt;">(Ký, đóng dấu và ghi rõ họ tên)</div>
        </td>
    </tr>
</table>

</body>
</html>