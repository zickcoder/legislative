<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'title',
    'description',
    'legislative_matter',
    'hearing_date',
    'start_time',
    'end_time',
    'venue',
    'room_type',
    'venue_room',
    'venue_latitude',
    'venue_longitude',
    'geofence_radius',
    'agenda',
    'status',
    'notes',
    'created_by'
])]
class Hearing extends Model
{
    use HasFactory;

    protected $attributes = [
        'status' => 'scheduled',
    ];

    protected $casts = [
        'hearing_date' => 'date',
    ];

    /**
     * Determine if the hearing is upcoming (has not started yet).
     *
     * @return bool
     */
    public function isUpcoming()
    {
        $now = \Illuminate\Support\Carbon::now();
        $startDateTime = $this->getStartDateTime();

        return $now->lessThan($startDateTime);
    }

    /**
     * Determine if the hearing is ongoing (currently happening).
     *
     * @return bool
     */
    public function isOngoing()
    {
        $now = \Illuminate\Support\Carbon::now();
        $startDateTime = $this->getStartDateTime();
        $endDateTime = $this->getEndDateTime();

        return $now->greaterThanOrEqualTo($startDateTime) && $now->lessThan($endDateTime);
    }

    /**
     * Determine if the hearing is past (has ended).
     *
     * @return bool
     */
    public function isPast()
    {
        $now = \Illuminate\Support\Carbon::now();
        $endDateTime = $this->getEndDateTime();

        return $now->greaterThanOrEqualTo($endDateTime);
    }

    /**
     * Get the temporal state of the hearing based on current time.
     *
     * @return string ('upcoming', 'ongoing', or 'past')
     */
    public function getTemporalState()
    {
        if ($this->isOngoing()) {
            return 'ongoing';
        } elseif ($this->isPast()) {
            return 'past';
        } else {
            return 'upcoming';
        }
    }

    /**
     * Get the hearing start date and time as a Carbon instance.
     *
     * @return \Illuminate\Support\Carbon
     */
    protected function getStartDateTime()
    {
        return \Illuminate\Support\Carbon::createFromFormat(
            'Y-m-d H:i:s',
            $this->hearing_date->format('Y-m-d') . ' ' . $this->start_time,
            config('app.timezone', 'Asia/Manila')
        );
    }

    /**
     * Get the hearing end date and time as a Carbon instance.
     *
     * @return \Illuminate\Support\Carbon
     */
    protected function getEndDateTime()
    {
        return \Illuminate\Support\Carbon::createFromFormat(
            'Y-m-d H:i:s',
            $this->hearing_date->format('Y-m-d') . ' ' . $this->end_time,
            config('app.timezone', 'Asia/Manila')
        );
    }

    /**
     * Get the registrations for the hearing.
     */
    public function registrations()
    {
        return $this->hasMany(HearingRegistration::class, 'hearing_id');
    }

    /**
     * Get the dynamic QR sessions for the hearing.
     */
    public function dynamicQrSessions()
    {
        return $this->hasMany(DynamicQrSession::class);
    }

    /**
     * Get the effective status of the hearing.
     * For scheduled hearings, this returns 'scheduled', 'ongoing', or 'completed' based on time.
     * For other statuses, returns the stored status.
     *
     * @return string
     */
    public function getEffectiveStatusAttribute()
    {
        if ($this->attributes['status'] === 'scheduled') {
            if ($this->isOngoing()) {
                return 'ongoing';
            } elseif ($this->isPast()) {
                return 'completed';
            } else {
                return 'scheduled';
            }
        }

        return $this->attributes['status'];
    }
}