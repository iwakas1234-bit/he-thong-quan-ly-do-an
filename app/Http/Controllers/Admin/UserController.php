<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Major;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    // Hàm dùng chung bộ lọc cho cả trang danh sách và xuất Excel
    private function buildFilterQuery(Request $request)
    {
        $query = User::with(['roleInfo', 'department', 'major']);

        if ($request->filled('search')) {
            $kw = trim($request->search);
            $query->where(function ($q) use ($kw) {
                $q->where('name', 'like', "%{$kw}%")
                  ->orWhere('email', 'like', "%{$kw}%")
                  ->orWhere('code', 'like', "%{$kw}%")
                  ->orWhere('class_name', 'like', "%{$kw}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('major_id')) {
            $query->where('major_id', $request->major_id);
        }

        if ($request->filled('class_name')) {
            $query->where('class_name', $request->class_name);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return $query;
    }

    public function index(Request $request)
    {
        $users = $this->buildFilterQuery($request)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $roles = Role::all();
        $departments = Department::all();
        $majors = Major::all();
        $classes = User::whereNotNull('class_name')
            ->where('class_name', '!=', '')
            ->distinct()
            ->orderBy('class_name')
            ->pluck('class_name');

        return view('admin.users.index', compact('users', 'roles', 'departments', 'majors', 'classes'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => 'nullable|string|max:30|unique:users,code',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'class_name' => 'nullable|string|max:50',
            'academic_rank' => 'nullable|string|max:50',
            'role' => 'required|exists:roles,slug',
            'department_id' => 'nullable|exists:departments,id',
            'major_id' => 'nullable|exists:majors,id',
            'password' => 'nullable|string|min:6',
        ], [
            'email.unique' => 'Email này đã tồn tại trong hệ thống.',
            'code.unique' => 'Mã số SV/GV này đã tồn tại.',
        ]);

        $plainPassword = $data['password'] ?: '12345678';

        User::create([
            'code' => $data['code'] ?? null,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'class_name' => $data['class_name'] ?? null,
            'academic_rank' => $data['academic_rank'] ?? null,
            'role' => $data['role'],
            'department_id' => $data['department_id'] ?? null,
            'major_id' => $data['major_id'] ?? null,
            'password' => Hash::make($plainPassword),
            'status' => 'active',
            'require_password_change' => true,
        ]);

        return back()->with('success', "Đã tạo tài khoản cho {$data['name']} (Mật khẩu: {$plainPassword}).");
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:30', Rule::unique('users', 'code')->ignore($user->id)],
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => 'nullable|string|max:20',
            'class_name' => 'nullable|string|max:50',
            'academic_rank' => 'nullable|string|max:50',
            'role' => 'required|exists:roles,slug',
            'department_id' => 'nullable|exists:departments,id',
            'major_id' => 'nullable|exists:majors,id',
            'status' => 'required|in:active,blocked',
        ]);

        if ($user->id === Auth::id() && $data['status'] === 'blocked') {
            return back()->with('error', 'Bạn không thể tự khóa tài khoản của chính mình!');
        }

        $user->update($data);

        return back()->with('success', "Đã cập nhật thông tin tài khoản {$user->name}.");
    }

    public function toggleStatus(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Không thể tự khóa tài khoản đang đăng nhập!');
        }

        $user->status = ($user->status === 'active') ? 'blocked' : 'active';
        $user->save();

        $msg = $user->status === 'blocked'
            ? "Đã khóa tài khoản {$user->name}."
            : "Đã mở khóa tài khoản {$user->name}.";

        return back()->with('success', $msg);
    }

    public function resetPassword(User $user)
    {
        $user->update([
            'password' => Hash::make('12345678'),
            'require_password_change' => true,
        ]);

        return back()->with('success', "Đã đặt lại mật khẩu của {$user->name} về 12345678 (yêu cầu đổi mật khẩu khi đăng nhập).");
    }

    public function destroy(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Không thể xóa tài khoản đang đăng nhập!');
        }

        $user->delete();
        return back()->with('success', 'Đã xóa tài khoản thành công.');
    }

    // Tải file mẫu nhập tài khoản
    public function downloadTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="mau_nhap_tai_khoan_ctut.csv"',
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($file, ['ma_so', 'ho_ten', 'email', 'so_dien_thoai', 'vai_tro', 'ma_bo_mon', 'ma_chuyen_nganh', 'lop_hoac_hoc_vi']);
            fputcsv($file, ['2200456', 'Lê Minh Tuấn', 'lmtuan2200456@student.ctuet.edu.vn', '0912345678', 'student', 'BM_CNTT', '7480201', 'CNTT2211']);
            fputcsv($file, ['GV009', 'Trần Thị Mai', 'ttmai@ctuet.edu.vn', '0987654321', 'lecturer', 'BM_KTPM', '', 'ThS.']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // Nhập hàng loạt từ file Excel (.xlsx) hoặc CSV (.csv)
    public function importExcel(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,csv,txt|max:5120',
        ], [
            'file.required' => 'Vui lòng chọn file Excel (.xlsx) hoặc CSV (.csv).',
            'file.mimes' => 'Chỉ hỗ trợ định dạng .xlsx hoặc .csv.',
        ]);

        $useRandomPassword = $request->boolean('random_password');
        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $rows = ($ext === 'xlsx')
            ? $this->parseXlsx($file->getRealPath())
            : $this->parseCsv($file->getRealPath());

        if (count($rows) < 2) {
            return back()->with('error', 'File trống hoặc không có dòng dữ liệu nào!');
        }

        array_shift($rows);

        $rolesMap = Role::pluck('name', 'slug')->toArray();
        $deptsMap = Department::pluck('id', 'code')->toArray();
        $deptsNameMap = Department::pluck('name', 'code')->toArray();
        $majorsMap = Major::pluck('id', 'code')->toArray();

        $created = 0;
        $skipped = 0;
        $errors = [];
        $importedAccounts = [];

        foreach ($rows as $index => $row) {
            $lineNum = $index + 2;
            $code = trim($row[0] ?? '');
            $name = trim($row[1] ?? '');
            $email = trim($row[2] ?? '');
            $phone = trim($row[3] ?? '');
            $roleInput = strtolower(trim($row[4] ?? 'student'));
            $deptCode = strtoupper(trim($row[5] ?? ''));
            $majorCode = trim($row[6] ?? '');
            $extra = trim($row[7] ?? '');

            if (empty($name) && empty($email)) {
                continue;
            }

            if (empty($name) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skipped++;
                $errors[] = "Dòng {$lineNum}: Thiếu họ tên hoặc email không hợp lệ ({$email}).";
                continue;
            }

            if (User::where('email', $email)->exists() || (!empty($code) && User::where('code', $code)->exists())) {
                $skipped++;
                $errors[] = "Dòng {$lineNum}: Email ({$email}) hoặc mã ({$code}) đã tồn tại.";
                continue;
            }

            $roleSlug = match ($roleInput) {
                'sv', 'sinhvien', 'sinh viên', 'student' => 'student',
                'gv', 'giangvien', 'giảng viên', 'lecturer' => 'lecturer',
                'bomon', 'truongbomon', 'department_head' => 'department_head',
                'admin' => 'admin',
                default => isset($rolesMap[$roleInput]) ? $roleInput : 'student',
            };

            $plainPassword = $useRandomPassword ? Str::upper(Str::random(8)) : '12345678';

            User::create([
                'code' => $code ?: null,
                'name' => $name,
                'email' => $email,
                'phone' => $phone ?: null,
                'role' => $roleSlug,
                'department_id' => $deptsMap[$deptCode] ?? null,
                'major_id' => $majorsMap[$majorCode] ?? null,
                'class_name' => $roleSlug === 'student' ? ($extra ?: null) : null,
                'academic_rank' => $roleSlug !== 'student' ? ($extra ?: null) : null,
                'password' => Hash::make($plainPassword),
                'status' => 'active',
                'require_password_change' => true,
            ]);

            $importedAccounts[] = [
                'code' => $code ?: '---',
                'name' => $name,
                'email' => $email,
                'password' => $plainPassword,
                'role_name' => $rolesMap[$roleSlug] ?? $roleSlug,
                'department_name' => $deptsNameMap[$deptCode] ?? '---',
                'extra' => $extra ?: '---',
            ];

            $created++;
        }

        if (!empty($importedAccounts)) {
            session(['imported_accounts' => $importedAccounts]);
        }

        $message = "Nhập hoàn tất: Đã tạo mới {$created} tài khoản.";
        if ($skipped > 0) {
            $message .= " Bỏ qua {$skipped} dòng lỗi/trùng: " . implode(' | ', array_slice($errors, 0, 3));
        }

        return back()->with($created > 0 ? 'success' : 'error', $message);
    }

    // Xuất file Excel danh sách tài khoản & mật khẩu vừa nhập
    public function exportImported()
    {
        $accounts = session('imported_accounts', []);
        if (empty($accounts)) {
            return back()->with('error', 'Không có danh sách tài khoản vừa nhập nào để xuất!');
        }

        $filename = 'danh_sach_tai_khoan_mat_khau_' . date('Ymd_His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($accounts) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($file, ['STT', 'Mã số', 'Họ và tên', 'Email đăng nhập', 'Mật khẩu khởi tạo', 'Vai trò', 'Bộ môn', 'Lớp / Học vị', 'Lưu ý']);
            foreach ($accounts as $idx => $acc) {
                fputcsv($file, [
                    $idx + 1,
                    $acc['code'],
                    $acc['name'],
                    $acc['email'],
                    $acc['password'],
                    $acc['role_name'],
                    $acc['department_name'],
                    $acc['extra'],
                    'Đổi mật khẩu ở lần đăng nhập đầu tiên',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // Xuất danh sách người dùng theo đúng bộ lọc hiện tại (Lớp, Chuyên ngành, Bộ môn, Vai trò...)
    public function exportUsers(Request $request)
    {
        $users = $this->buildFilterQuery($request)
            ->orderBy('role')
            ->orderBy('class_name')
            ->orderBy('code')
            ->get();

        $prefix = 'danh_sach_nguoi_dung';
        if ($request->filled('class_name')) {
            $prefix = 'danh_sach_lop_' . Str::slug($request->class_name, '_');
        } elseif ($request->filled('major_id')) {
            $major = Major::find($request->major_id);
            if ($major) {
                $prefix = 'danh_sach_nganh_' . Str::slug($major->code, '_');
            }
        }

        $filename = $prefix . '_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($users) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($file, ['STT', 'Mã số', 'Họ và tên', 'Email đăng nhập', 'Số điện thoại', 'Vai trò', 'Bộ môn', 'Chuyên ngành', 'Lớp / Học vị', 'Trạng thái', 'Tình trạng mật khẩu']);
            foreach ($users as $idx => $u) {
                fputcsv($file, [
                    $idx + 1,
                    $u->code ?? '---',
                    ($u->academic_rank && !str_starts_with($u->name, $u->academic_rank) ? $u->academic_rank . ' ' : '') . $u->name,
                    $u->email,
                    $u->phone ?? '',
                    $u->roleInfo->name ?? $u->role,
                    $u->department->name ?? '',
                    $u->major->name ?? '',
                    $u->class_name ?? $u->academic_rank ?? '',
                    $u->status === 'active' ? 'Hoạt động' : 'Đã khóa',
                    $u->require_password_change ? 'Chưa đổi mật khẩu lần đầu' : 'Đã đổi mật khẩu',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function parseCsv(string $path): array
    {
        $rows = [];
        $handle = fopen($path, 'r');
        $firstLine = fgets($handle);
        rewind($handle);
        $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';

        while (($data = fgetcsv($handle, 2000, $delimiter)) !== false) {
            if (isset($data[0])) {
                $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', $data[0]);
            }
            $rows[] = $data;
        }
        fclose($handle);
        return $rows;
    }

    private function parseXlsx(string $path): array
    {
        $rows = [];
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            return $rows;
        }

        $sharedStrings = [];
        if (($xmlStr = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $xml = simplexml_load_string($xmlStr);
            foreach ($xml->si as $si) {
                $text = '';
                foreach ($si->xpath('.//t') as $t) {
                    $text .= (string)$t;
                }
                $sharedStrings[] = $text;
            }
        }

        if (($sheetStr = $zip->getFromName('xl/worksheets/sheet1.xml')) !== false) {
            $sheetXml = simplexml_load_string($sheetStr);
            foreach ($sheetXml->sheetData->row as $row) {
                $rowData = [];
                foreach ($row->c as $c) {
                    $cellRef = (string)$c['r'];
                    preg_match('/^[A-Z]+/', $cellRef, $matches);
                    $colIndex = $this->colLettersToIndex($matches[0] ?? 'A');

                    $type = (string)$c['t'];
                    if ($type === 's') {
                        $val = $sharedStrings[(int)$c->v] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $val = (string)$c->is->t;
                    } else {
                        $val = (string)$c->v;
                    }
                    $rowData[$colIndex] = $val;
                }
                if (!empty($rowData)) {
                    $maxCol = max(array_keys($rowData));
                    $normalized = [];
                    for ($i = 0; $i <= $maxCol; $i++) {
                        $normalized[] = $rowData[$i] ?? '';
                    }
                    $rows[] = $normalized;
                }
            }
        }

        $zip->close();
        return $rows;
    }

    private function colLettersToIndex(string $letters): int
    {
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return $index - 1;
    }
}