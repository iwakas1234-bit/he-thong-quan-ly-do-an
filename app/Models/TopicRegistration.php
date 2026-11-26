<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TopicRegistration extends Model
{
  protected $fillable = [
        'topic_id',
        'project_period_id',
        'leader_id',
        'note',
        'status',
        'current_progress',
        'advisor_weight',
        'reviewer_weight',
        'council_weight',
        'reject_reason',
        'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function topic()
    {
        return $this->belongsTo(Topic::class);
    }

    public function period()
    {
        return $this->belongsTo(ProjectPeriod::class, 'project_period_id');
    }

    public function leader()
    {
        return $this->belongsTo(User::class, 'leader_id');
    }

    public function members()
    {
        return $this->belongsToMany(User::class, 'topic_registration_members')
            ->withPivot(['is_leader', 'status'])
            ->withTimestamps();
    }

    // Các thành viên đang chính thức thuộc nhóm (đã đồng ý)
    public function acceptedMembers()
    {
        return $this->belongsToMany(User::class, 'topic_registration_members')
            ->wherePivot('status', 'accepted')
            ->withPivot(['is_leader', 'status'])
            ->withTimestamps();
    }
    public function progressReports()
    {
        return $this->hasMany(ProgressReport::class)->latest();
    }
    public function grades()
    {
        return $this->hasMany(ProjectGrade::class);
    }
    public function leaveRequests()
    {
        return $this->hasMany(TopicLeaveRequest::class, 'topic_registration_id')->latest();
    }
}