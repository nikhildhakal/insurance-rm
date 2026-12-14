<?php

return [
    'attendance' => [
        // Office shifts are wall-clock times in this zone; the app itself runs in UTC.
        'timezone' => env('ATTENDANCE_TIMEZONE', 'Asia/Kathmandu'),
        // Largest check-in/out photo accepted, in kilobytes.
        'photo_max_kb' => (int) env('ATTENDANCE_PHOTO_MAX_KB', 5120),
        // Employees with this attendance_type may only check in from an office IP (ip_settings).
        'ip_restricted_type' => 'ip_based',
    ],
];
