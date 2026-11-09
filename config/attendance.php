<?php

return [
    'geofence_max_accuracy_meters' => max(
        1,
        (int) env('ATTENDANCE_GEOFENCE_MAX_ACCURACY_METERS', 100)
    ),
];
