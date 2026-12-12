<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Exceptions\AlreadyCheckedOutException;
use App\Exceptions\NotCheckedInException;
use App\Models\Attendance;
use App\Models\Employee;
use Carbon\Carbon;

class AttendanceService
{
    public function checkIn(Employee $employee): Attendance
    {
        $now = now();
        $nowIST = $now->copy()->timezone(config('attendance.office_timezone'));
        $totalAllowedLateTime = $nowIST->copy()
            ->setTimeFromTimeString(config('attendance.office_start_time'))
            ->addMinutes(config('attendance.late_grace_minutes'));
        if ($nowIST->lte($totalAllowedLateTime)) {
            $status = AttendanceStatus::Present;
            $is_late = false;
        } elseif ($nowIST->lt($nowIST->copy()->setTimeFromTimeString(config('attendance.half_day_cutoff_time')))) {
            $status = AttendanceStatus::Present;
            $is_late = true;
        } else {
            $status = AttendanceStatus::HalfDay;
            $is_late = true;
        }
        $attendance = $employee->attendances()->make()->forceFill([
            'work_date' => $nowIST->toDateString(),
            'check_in_time' => $now,
            'status' => $status,
            'is_late' => $is_late,
        ]);
        $attendance->save();

        return $attendance;
    }

    public function checkOut(Employee $employee): Attendance
    {
        $now = now();
        $nowIST = $now->copy()->timezone(config('attendance.office_timezone'));
        $attendance = $this->todayAttendance($employee);
        if (! $attendance) {
            throw new NotCheckedInException;
        } elseif ($attendance->check_out_time !== null) {
            throw new AlreadyCheckedOutException;
        }
        $todayCheckInTime = $attendance->check_in_time;
        $totalWorkedMinutes = (int) $todayCheckInTime->diffInMinutes($nowIST);

        $attendance->forceFill([
            'check_out_time' => $now,
            'worked_minutes' => $totalWorkedMinutes,
        ]);
        if ($nowIST->lt($nowIST->copy()->setTimeFromTimeString(config('attendance.half_day_cutoff_time')))) {
            $attendance->status = AttendanceStatus::HalfDay;
        }

        $attendance->save();

        return $attendance;
    }

    public function todayAttendance(Employee $employee): ?Attendance
    {
        $todayISTDate = now()->timezone(config('attendance.office_timezone'))->toDateString();
        $attendance = $employee->attendances()->whereDate('work_date', $todayISTDate)->first();

        return $attendance;
    }

    public function attendanceReCalculation(Carbon $checkIn, ?Carbon $checkOut): array
    {
        $timezone = config('attendance.office_timezone');
        $checkinIST = $checkIn->copy()->timezone($timezone);
        $checkoutIST = $checkOut?->copy()->timezone($timezone);

        $start = $checkinIST->copy()->setTimeFromTimeString(config('attendance.office_start_time'));
        $lateAfter = $start->copy()->addMinutes(config('attendance.late_grace_minutes'));
        $halfDayAfter = $checkinIST->copy()->setTimeFromTimeString(config('attendance.half_day_cutoff_time'));

        $isLate = $checkinIST->gt($lateAfter);
        $halfDay = $checkinIST->gte($halfDayAfter) || ($checkoutIST !== null && $checkoutIST->lt($halfDayAfter));

        $status = $halfDay ? AttendanceStatus::HalfDay : AttendanceStatus::Present;

        $recalculated_worked_minutes = $checkoutIST === null ? null : (int) $checkinIST->diffInMinutes($checkoutIST);

        return ['status' => $status, 'is_late' => $isLate, 'worked_minutes' => $recalculated_worked_minutes];
    }
}
