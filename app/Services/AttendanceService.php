<?php

namespace App\Services;

use App\Exceptions\AlreadyCheckedOutException;
use App\Exceptions\NotCheckedInException;
use App\Models\Attendance;
use App\Models\Employee;

class AttendanceService
{
    public function checkIn(Employee $employee): Attendance
    {
        $now = now();
        $attendance = $employee->attendances()->make()->forceFill([
            'work_date' => $now->copy()->timezone('Asia/Kolkata')->toDateString(),
            'check_in_time' => $now,
        ]);
        $attendance->save();

        return $attendance;
    }

    public function checkOut(Employee $employee): Attendance
    {
        $now = now();
        $attendance = $this->todayAttendance($employee);
        if (! $attendance) {
            throw new NotCheckedInException;
        } elseif ($attendance->check_out_time !== null) {
            throw new AlreadyCheckedOutException;
        }
        $attendance->update([
            'check_out_time' => $now,
        ]);

        return $attendance;
    }

    public function todayAttendance(Employee $employee): ?Attendance
    {
        $todayISTDate = now()->timezone('Asia/Kolkata')->toDateString();
        $attendance = $employee->attendances()->whereDate('work_date', $todayISTDate)->first();

        return $attendance;
    }
}
