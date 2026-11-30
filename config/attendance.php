<?php

return [
    'office_start_time' => env('ATTENDANCE_OFFICE_START_TIME', '09:00'),
    'late_grace_minutes' => (int) env('ATTENDANCE_LATE_GRACE_MINUTES', 15),
    'half_day_cutoff_time' => env('ATTENDANCE_HALF_DAY_CUTOFF_TIME', '13:00'),
    'office_end_time' => env('ATTENDANCE_OFFICE_END_TIME', '18:00'),
    'overtime_after_minutes' => (int) env('ATTENDANCE_OVERTIME_AFTER_MINUTES', 30),
    'office_timezone' => env('ATTENDANCE_TIMEZONE', 'Asia/Kolkata'),
];
