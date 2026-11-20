<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProgressMilestone extends Model
{
    protected $fillable = [
        'lecturer_id',
        'project_period_id',
        'topic_registration_id',
        'title',
        'description',
        'target_percent',
        'deadline',
    ];

    protected $casts = [
        'deadline' => 'datetime',
    ];

    public function lecturer()
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }

    public function period()
    {
        return $this->belongsTo(ProjectPeriod::class, 'project_period_id');
    }

    public function registration()
    {
        return $this->belongsTo(TopicRegistration::class, 'topic_registration_id');
    }

    public function reports()
    {
        return $this->hasMany(ProgressReport::class, 'progress_milestone_id');
    }
}