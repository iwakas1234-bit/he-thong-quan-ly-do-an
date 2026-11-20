<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectGrade extends Model
{
    protected $fillable = [
        'topic_registration_id',
        'user_id',
        'advisor_score',
        'reviewer_score',
        'council_score',
        'total_score',
        'letter_grade',
        'comment',
        'status',
        'reject_reason',
        'submitted_by',
        'submitted_at',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function registration()
    {
        return $this->belongsTo(TopicRegistration::class, 'topic_registration_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // Quy đổi điểm tổng kết thang 10 sang điểm chữ hệ tín chỉ
    public static function toLetterGrade(float $score): string
    {
        return match (true) {
            $score >= 8.5 => 'A',
            $score >= 8.0 => 'B+',
            $score >= 7.0 => 'B',
            $score >= 6.5 => 'C+',
            $score >= 5.5 => 'C',
            $score >= 5.0 => 'D+',
            $score >= 4.0 => 'D',
            default => 'F',
        };
    }

    // Quy đổi điểm tổng kết thang 10 sang điểm hệ 4.0
    public static function toGpa4(float $score): float
    {
        return match (true) {
            $score >= 8.5 => 4.0,
            $score >= 8.0 => 3.5,
            $score >= 7.0 => 3.0,
            $score >= 6.5 => 2.5,
            $score >= 5.5 => 2.0,
            $score >= 5.0 => 1.5,
            $score >= 4.0 => 1.0,
            default => 0.0,
        };
    }
}