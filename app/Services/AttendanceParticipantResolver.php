<?php

namespace App\Services;

use App\Models\HearingRegistration;
use Illuminate\Support\Facades\Session;

class AttendanceParticipantResolver
{
    public function resolveForHearing(int $hearingId): ?HearingRegistration
    {
        $registrationIds = Session::get('attendance_hearing_registration_ids', []);

        if (!is_array($registrationIds) || $registrationIds === []) {
            return null;
        }

        $registrationIds = array_values(array_unique(array_filter(
            $registrationIds,
            static fn ($id) => is_int($id) || (is_string($id) && ctype_digit($id))
        )));

        if ($registrationIds === []) {
            return null;
        }

        return HearingRegistration::query()
            ->whereIn('id', $registrationIds)
            ->where('hearing_id', $hearingId)
            ->where('registration_status', 'approved')
            ->first();
    }
}
