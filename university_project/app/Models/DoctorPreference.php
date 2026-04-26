<?php

namespace App\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DoctorPreference extends Model
{
    use HasFactory;

    protected $fillable = [
        'doctor_id',
        'course_id',
        'day',
        'start_time',
        'end_time',
        'semester',
    ];

    public function doctor()
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }
}
