<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'hearing_id',
    'stakeholder_id',
    'participant_name',
    'participant_email',
    'participant_phone',
    'organization',
    'participant_type',
    'registration_status',
    'registered_at',
    'approved_at',
    'notes'])]
class HearingRegistration extends Model
{
    use HasFactory;

    /**
     * Get the hearing that the registration belongs to.
     */
    public function hearing()
    {
        return $this->belongsTo(Hearing::class, 'hearing_id');
    }

    /**
     * Get the stakeholder that the registration belongs to.
     */
    public function stakeholder()
    {
        return $this->belongsTo(Stakeholder::class, 'stakeholder_id');
    }

    /**
     * Get the attendance record for the registration.
     */
    public function attendance()
    {
        return $this->hasOne(Attendance::class);
    }

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'registered_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }
}