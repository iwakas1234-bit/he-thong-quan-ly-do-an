<?php
use App\Http\Controllers\Admin\AdminAuthController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChangePasswordController;
use App\Models\User;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Lecturer\TopicController;
use App\Http\Controllers\Department\TopicApprovalController;
use App\Http\Controllers\Student\TopicRegistrationController;
use App\Http\Controllers\Lecturer\RegistrationApprovalController;
use App\Http\Controllers\Student\ProgressController;
use App\Http\Controllers\Lecturer\ProgressMonitorController;
use App\Http\Controllers\GradingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\DashboardController;
// 1. Trang chủ tự động chuyển hướng vào dashboard
Route::get('/', function () {
    return redirect('/dashboard');
});

// 2. Đăng nhập / Đăng xuất
Route::get('/dang-nhap', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/dang-nhap', [AuthController::class, 'login']);
Route::get('/quen-mat-khau', [ForgotPasswordController::class, 'showForm'])->name('password.forgot');
Route::post('/quen-mat-khau', [ForgotPasswordController::class, 'sendNewPassword'])->name('password.email');
Route::match(['get', 'post'], '/dang-xuat', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// 3. Đăng nhập bằng Google (Chỉ cho phép tài khoản đã có trong CSDL)
Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('google.login');
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('google.callback');
// 4. Các trang yêu cầu đăng nhập
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::post('/notifications/mark-read', function () {
        session(['notifications_read_at' => now()->toDateTimeString()]);
        return response()->json(['ok' => true]);
    })->name('notifications.read');

    Route::get('/doi-mat-khau', [ChangePasswordController::class, 'showForm']);
    Route::post('/doi-mat-khau', [ChangePasswordController::class, 'update']);
});
// Route trang đăng nhập riêng cho Admin
// Cổng đăng nhập riêng của Quản trị viên (2 lớp: Mật khẩu + Mã PIN 6 số)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');
    Route::post('/login/verify-pin', [AdminAuthController::class, 'verifyPin'])->name('pin.verify');
    Route::post('/login/setup-pin', [AdminAuthController::class, 'setupPin'])->name('pin.setup');
    Route::post('/login/cancel-pin', [AdminAuthController::class, 'cancelPin'])->name('pin.cancel');

    Route::middleware('auth')->post('/pin/update', [AdminAuthController::class, 'updatePin'])->name('pin.update');
});
// 5. Khu vực Quản trị viên (Chỉ Head Admin mới qua được permission:admin.roles)
Route::middleware(['auth', 'permission:admin.roles'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
    Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::patch('/roles/{role}/toggle-status', [RoleController::class, 'toggleStatus'])->name('roles.toggle-status');
    Route::post('/roles/{role}/migrate-and-action', [RoleController::class, 'migrateAndAction'])->name('roles.migrate-action');
    Route::patch('/roles/{id}/restore', [RoleController::class, 'restore'])->name('roles.restore');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
});
// 6. Quản lý Người dùng & Nhập Excel (Admin)
Route::middleware(['auth', 'permission:admin.users'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::patch('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::get('/users/template', [UserController::class, 'downloadTemplate'])->name('users.template');
    Route::post('/users/import', [UserController::class, 'importExcel'])->name('users.import');
    Route::get('/users/export-imported', [UserController::class, 'exportImported'])->name('users.export-imported');
    Route::get('/users/export', [UserController::class, 'exportUsers'])->name('users.export');
    Route::patch('/users/{id}/restore', [UserController::class, 'restore'])->name('users.restore');
    Route::post('/users/bulk-action', [UserController::class, 'bulkAction'])->name('users.bulk-action');
});
// 7. Quản lý Danh mục & Đợt đồ án (Admin)
Route::middleware(['auth', 'permission:admin.categories'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');

    Route::post('/categories/periods', [CategoryController::class, 'storePeriod'])->name('categories.periods.store');
    Route::put('/categories/periods/{period}', [CategoryController::class, 'updatePeriod'])->name('categories.periods.update');
    Route::delete('/categories/periods/{period}', [CategoryController::class, 'destroyPeriod'])->name('categories.periods.destroy');

    Route::post('/categories/departments', [CategoryController::class, 'storeDepartment'])->name('categories.departments.store');
    Route::put('/categories/departments/{department}', [CategoryController::class, 'updateDepartment'])->name('categories.departments.update');
    Route::delete('/categories/departments/{department}', [CategoryController::class, 'destroyDepartment'])->name('categories.departments.destroy');

    Route::post('/categories/majors', [CategoryController::class, 'storeMajor'])->name('categories.majors.store');
    Route::put('/categories/majors/{major}', [CategoryController::class, 'updateMajor'])->name('categories.majors.update');
    Route::delete('/categories/majors/{major}', [CategoryController::class, 'destroyMajor'])->name('categories.majors.destroy');

    Route::post('/categories/fields', [CategoryController::class, 'storeField'])->name('categories.fields.store');
    Route::put('/categories/fields/{field}', [CategoryController::class, 'updateField'])->name('categories.fields.update');
    Route::delete('/categories/fields/{field}', [CategoryController::class, 'destroyField'])->name('categories.fields.destroy');
});
// 7. Giảng viên đề xuất & quản lý đề tài
Route::middleware(['auth', 'permission:topics.manage'])->prefix('lecturer')->name('lecturer.')->group(function () {
    Route::get('/topics', [TopicController::class, 'index'])->name('topics.index');
    Route::post('/topics', [TopicController::class, 'store'])->name('topics.store');
    Route::put('/topics/{topic}', [TopicController::class, 'update'])->name('topics.update');
    Route::patch('/topics/{topic}/submit', [TopicController::class, 'submitForApproval'])->name('topics.submit');
    Route::patch('/topics/{topic}/cancel', [TopicController::class, 'cancel'])->name('topics.cancel'); // <-- THÊM DÒNG NÀY
    Route::delete('/topics/{topic}', [TopicController::class, 'destroy'])->name('topics.destroy');
});

// 8. Đại diện Bộ môn phê duyệt đề tài
Route::middleware(['auth', 'permission:topics.approve'])->prefix('department')->name('department.')->group(function () {
    Route::get('/topics', [TopicApprovalController::class, 'index'])->name('topics.index');
    Route::patch('/topics/{topic}/approve', [TopicApprovalController::class, 'approve'])->name('topics.approve');
    Route::patch('/topics/{topic}/reject', [TopicApprovalController::class, 'reject'])->name('topics.reject');
    Route::post('/topics/bulk-approve', [TopicApprovalController::class, 'bulkApprove'])->name('topics.bulk-approve');
});
// Tải file đính kèm đề tài (cho phép mọi tài khoản đã đăng nhập tải về xem)
Route::get('/topics/{topic}/download', [TopicController::class, 'downloadAttachment'])
    ->middleware('auth')
    ->name('topics.download');
   // 9. Giảng viên duyệt sinh viên đăng ký đề tài
Route::middleware(['auth', 'permission:topics.manage'])->prefix('lecturer')->name('lecturer.')->group(function () {
    Route::get('/registrations', [RegistrationApprovalController::class, 'index'])->name('registrations.index');
    Route::patch('/registrations/{registration}/approve', [RegistrationApprovalController::class, 'approve'])->name('registrations.approve');
    Route::patch('/registrations/{registration}/reject', [RegistrationApprovalController::class, 'reject'])->name('registrations.reject');
    Route::patch('/leave-requests/{leaveRequest}/approve', [RegistrationApprovalController::class, 'approveLeaveRequest'])->name('leave-requests.approve'); // <-- THÊM DÒNG NÀY
    Route::patch('/leave-requests/{leaveRequest}/reject', [RegistrationApprovalController::class, 'rejectLeaveRequest'])->name('leave-requests.reject');   // <-- THÊM DÒNG NÀY
});

// 10. Sinh viên xem danh sách đề tài đã duyệt & đăng ký thực hiện
Route::middleware(['auth', 'permission:topic.register'])->prefix('student')->name('student.')->group(function () {
    Route::get('/topics', [TopicRegistrationController::class, 'index'])->name('topics.index');
    Route::post('/topics/{topic}/register', [TopicRegistrationController::class, 'store'])->name('topics.register');
    Route::post('/registrations/{registration}/respond', [TopicRegistrationController::class, 'respondInvitation'])->name('registrations.respond');
    Route::patch('/registrations/{registration}/submit-now', [TopicRegistrationController::class, 'submitNow'])->name('registrations.submit-now');
    Route::delete('/registrations/{registration}/cancel', [TopicRegistrationController::class, 'cancel'])->name('registrations.cancel');
});
// 11. Giai đoạn 3: Quản lý & Theo dõi tiến độ đồ án
Route::get('/progress-reports/{report}/download', [ProgressController::class, 'download'])
    ->middleware('auth')
    ->name('progress.download');

Route::middleware(['auth', 'permission:progress.student'])->prefix('student')->name('student.')->group(function () {
    Route::get('/progress', [ProgressController::class, 'index'])->name('progress.index');
    Route::post('/progress', [ProgressController::class, 'store'])->name('progress.store');
    Route::post('/progress/leave-request', [ProgressController::class, 'requestLeaveOrCancel'])->name('progress.leave-request'); // <-- THÊM DÒNG NÀY
    Route::delete('/progress/{report}', [ProgressController::class, 'destroy'])->name('progress.destroy');
});

Route::middleware(['auth', 'permission:progress.monitor'])->prefix('lecturer')->name('lecturer.')->group(function () {
    Route::get('/progress', [ProgressMonitorController::class, 'index'])->name('progress.index');
    Route::post('/progress/milestones', [ProgressMonitorController::class, 'storeMilestone'])->name('progress.milestones.store');
    Route::put('/progress/milestones/{milestone}', [ProgressMonitorController::class, 'updateMilestone'])->name('progress.milestones.update');
    Route::delete('/progress/milestones/{milestone}', [ProgressMonitorController::class, 'destroyMilestone'])->name('progress.milestones.destroy');
    Route::patch('/progress/{report}/review', [ProgressMonitorController::class, 'review'])->name('progress.review');
});
// 12. Giai đoạn 4: Tách 3 phân quyền riêng biệt cho Chấm điểm - Duyệt điểm - Xem điểm
Route::middleware(['auth', 'permission:grading.view'])->group(function () {
    Route::get('/student/grades', [GradingController::class, 'studentIndex'])->name('grading.student');
});

Route::middleware(['auth', 'permission:grading.score'])->prefix('lecturer/grading')->name('grading.')->group(function () {
    Route::get('/', [GradingController::class, 'lecturerIndex'])->name('lecturer');
    Route::post('/{registration}/scores', [GradingController::class, 'storeGrades'])->name('scores.store');
});

Route::middleware(['auth', 'permission:grading.approve'])->prefix('department/grading')->name('grading.')->group(function () {
    Route::get('/', [GradingController::class, 'departmentIndex'])->name('department');
    Route::patch('/{registration}/approve', [GradingController::class, 'approveGroup'])->name('approve');
    Route::patch('/{registration}/reject', [GradingController::class, 'rejectGroup'])->name('reject');
});
// 13. Giai đoạn 5: Thống kê & Xuất báo cáo (Excel / PDF)
Route::middleware(['auth', 'permission:reports.view'])->prefix('reports')->name('reports.')->group(function () {
    Route::get('/', [ReportController::class, 'index'])->name('index');
    Route::get('/export-excel', [ReportController::class, 'exportExcel'])->name('export-excel');
    Route::get('/print', [ReportController::class, 'printReport'])->name('print');
});