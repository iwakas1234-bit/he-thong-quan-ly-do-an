<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TopicLeaveRequest extends Model
{
    protected $fillable = [
        'topic_registration_id',
        'user_id',
        'type',
        'reason',
        'status',
        'lecturer_note',
        'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function registration()
    {
        return $this->belongsTo(TopicRegistration::class, 'topic_registration_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}