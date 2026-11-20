<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    protected $fillable = ['code', 'name', 'description'];

    public function majors()
    {
        return $this->hasMany(Major::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }
}