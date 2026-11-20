<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProgressReport extends Model
{
    protected $fillable = [
        'topic_registration_id',
        'progress_milestone_id',
        'submitted_by',
        'milestone_title',
        'content',
        'repo_link',
        'file_path',
        'file_name',
        'progress_percent',
        'status',
        'lecturer_feedback',
        'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function registration()
    {
        return $this->belongsTo(TopicRegistration::class, 'topic_registration_id');
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }
    public function milestone()
    {
        return $this->belongsTo(ProgressMilestone::class, 'progress_milestone_id');
    }
}