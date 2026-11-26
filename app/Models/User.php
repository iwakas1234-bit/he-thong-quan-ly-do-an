<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'email',
        'phone',
        'class_name',
        'academic_rank',
        'google_id',
        'password',
        'role',
        'is_head_admin',
        'department_id',
        'major_id',
        'status',
        'require_password_change',
        'admin_pin'
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'admin_pin'
    ];

    // Cache danh sách quyền của từng role trong 1 lượt tải trang
    protected static array $rolePermissionsCache = [];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'require_password_change' => 'boolean',
            'is_head_admin' => 'boolean',
        ];
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function major()
    {
        return $this->belongsTo(Major::class);
    }

    public function roleInfo()
    {
        return $this->belongsTo(Role::class, 'role', 'slug');
    }

    // Hàm kiểm tra xem user hiện tại có được phép dùng chức năng $permissionSlug không
    public function hasPermission(string $permissionSlug): bool
    {
        // Duy nhất Head Admin mới được truy cập trang Quản lý Vai trò & Phân quyền
        if ($permissionSlug === 'admin.roles') {
            return (bool) $this->is_head_admin;
        }

        if (!isset(static::$rolePermissionsCache[$this->role])) {
            $roleModel = Role::with('permissions')
                ->where('slug', $this->role)
                ->where('is_active', true) // Vai trò bị vô hiệu hóa sẽ mất hiệu lực quyền
                ->first();

            static::$rolePermissionsCache[$this->role] = $roleModel
                ? $roleModel->permissions->pluck('slug')->toArray()
                : [];
        }

        return in_array($permissionSlug, static::$rolePermissionsCache[$this->role]);
    }
}