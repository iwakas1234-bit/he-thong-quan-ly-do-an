<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectPeriod extends Model
{
    protected $fillable = [
        'name', 'type', 'academic_year', 'semester',
        'start_date', 'end_date', 'registration_deadline',
        'submission_deadline', 'status',
        'advisor_weight',
        'reviewer_weight',
        'council_weight'

    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'registration_deadline' => 'datetime',
        'submission_deadline' => 'datetime',
    ];
}