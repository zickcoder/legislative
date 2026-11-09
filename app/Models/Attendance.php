<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'id',
    'hearing_id',
    'hearing_registration_id',
    'status',
    'attendance_timing',
    'check_in_at',
    'check_out_at',
    'notes',
    'check_in_type',
    'check_out_type',
    'checkout_state',
    'checkout_authorized_at',
])]
class Attendance extends Model
{
    use HasFactory;

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'checkout_authorized_at' => 'datetime',
        ];
    }

    /**
     * Get the hearing registration that the attendance belongs to.
     */
    public function hearingRegistration()
    {
        return $this->belongsTo(HearingRegistration::class);
    }
}