<?php

namespace App\Services;

use App\Models\Hearing;

class HearingGeofenceValidator
{
    private const EARTH_RADIUS_METERS = 6371000;

    /**
     * @return array{status: 'inside'|'outside'|'location_unavailable'}
     */
    public function verify(Hearing $hearing, float $latitude, float $longitude): array
    {
        $venueLatitude = $hearing->venue_latitude;
        $venueLongitude = $hearing->venue_longitude;
        $radius = $hearing->geofence_radius;

        if (
            !is_numeric($venueLatitude)
            || !is_numeric($venueLongitude)
            || (float) $venueLatitude < -90
            || (float) $venueLatitude > 90
            || (float) $venueLongitude < -180
            || (float) $venueLongitude > 180
            || filter_var($radius, FILTER_VALIDATE_INT) === false
            || (int) $radius < 1
        ) {
            return ['status' => 'location_unavailable'];
        }

        $latitudeDifference = deg2rad($latitude - (float) $venueLatitude);
        $longitudeDifference = deg2rad($longitude - (float) $venueLongitude);
        $venueLatitudeRadians = deg2rad((float) $venueLatitude);
        $participantLatitudeRadians = deg2rad($latitude);

        $haversine = sin($latitudeDifference / 2) ** 2
            + cos($venueLatitudeRadians)
            * cos($participantLatitudeRadians)
            * sin($longitudeDifference / 2) ** 2;
        $haversine = min(1, max(0, $haversine));
        $distance = round(
            self::EARTH_RADIUS_METERS
            * 2
            * atan2(sqrt($haversine), sqrt(1 - $haversine)),
            6
        );

        return [
            'status' => $distance <= (int) $radius ? 'inside' : 'outside',
        ];
    }
}
