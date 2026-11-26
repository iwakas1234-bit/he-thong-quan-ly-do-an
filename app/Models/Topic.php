<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Topic extends Model
{
   protected $fillable = [
        'code',
        'title',
        'description',
        'requirements',
        'attachment_path',
        'attachment_name',
        'project_period_id',
        'department_id',
        'major_id',
        'research_field_id',
        'lecturer_id',
        'max_students',
        'status',
        'approved_by',
        'approved_at',
        'reject_reason',
        'cancel_reason',
        'cancelled_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function period()
    {
        return $this->belongsTo(ProjectPeriod::class, 'project_period_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function major()
    {
        return $this->belongsTo(Major::class);
    }

    public function researchField()
    {
        return $this->belongsTo(ResearchField::class);
    }

    public function lecturer()
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
    public function registrations()
    {
        return $this->hasMany(TopicRegistration::class);
    }

    // Tổng số sinh viên đang giữ chỗ (đang chờ duyệt + đã được nhận)
   // Tổng số sinh viên đang giữ chỗ (đang mời nhóm + chờ GV duyệt + đã được nhận)
// Kiểm tra đề tài đã có nhóm nào đang giữ chỗ chưa (đang mời nhóm / chờ GV duyệt / đã nhận)
    public function isTaken(): bool
    {
        return $this->registrations()
            ->whereIn('status', ['inviting', 'pending', 'approved'])
            ->exists();
    }

    // Số thành viên tối đa có thể đăng ký cho đề tài này (0 nếu đã có người đăng ký)
    public function remainingSlots(): int
    {
        return $this->isTaken() ? 0 : (int) $this->max_students;
    }
    // Tự động lấy thông tin file đính kèm của đề tài
    public function getAttachmentInfo(): ?array
    {
        $path = null;
        foreach (['attachment_path', 'file_path', 'attachment', 'file', 'document_path', 'proposal_file'] as $col) {
            if (!empty($this->{$col})) {
                $path = $this->{$col};
                break;
            }
        }

        if (!$path) {
            return null;
        }

        $name = null;
        foreach (['attachment_name', 'file_name', 'original_name'] as $nameCol) {
            if (!empty($this->{$nameCol})) {
                $name = $this->{$nameCol};
                break;
            }
        }
        $name = $name ?: basename($path);

        // Xác định vị trí lưu file thực tế (storage/app/public, storage/app hoặc public/)
        $disk = null;
        $fullPath = null;

        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            $disk = 'public';
            $fullPath = \Illuminate\Support\Facades\Storage::disk('public')->path($path);
        } elseif (\Illuminate\Support\Facades\Storage::disk('local')->exists($path)) {
            $disk = 'local';
            $fullPath = \Illuminate\Support\Facades\Storage::disk('local')->path($path);
        } elseif (file_exists(public_path($path))) {
            $fullPath = public_path($path);
        } elseif (file_exists(storage_path('app/' . ltrim($path, '/')))) {
            $fullPath = storage_path('app/' . ltrim($path, '/'));
        }

        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $sizeKb = ($fullPath && file_exists($fullPath)) ? round(filesize($fullPath) / 1024, 1) : null;

        return [
            'path' => $path,
            'name' => $name,
            'ext' => $ext,
            'disk' => $disk,
            'full_path' => $fullPath,
            'size_kb' => $sizeKb,
            'can_preview' => in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp']),
        ];
    }
}