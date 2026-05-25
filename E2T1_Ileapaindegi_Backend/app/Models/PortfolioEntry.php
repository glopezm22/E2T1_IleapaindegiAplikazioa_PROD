<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortfolioEntry extends Model
{
    protected $fillable = [
        'student_id',
        'appointment_service_id',
        'type',
        'title',
        'description',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function appointmentService()
    {
        return $this->belongsTo(AppointmentService::class);
    }

    public function photos()
    {
        return $this->hasMany(PortfolioPhoto::class, 'portfolio_entry_id');
    }

    public function beforePhotos()
    {
        return $this->hasMany(PortfolioPhoto::class, 'portfolio_entry_id')
                    ->where('photo_type', 'before');
    }

    public function afterPhotos()
    {
        return $this->hasMany(PortfolioPhoto::class, 'portfolio_entry_id')
                    ->where('photo_type', 'after');
    }
}
