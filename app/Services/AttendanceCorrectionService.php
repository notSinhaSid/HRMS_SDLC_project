<?php

namespace App\Services;

use App\Enums\CorrectionStatus;
use App\Exceptions\RequestPendingFoundException;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;

class AttendanceCorrectionService
{
    public function store(Attendance $attendance, array $data): AttendanceCorrection
    {
        if ($attendance->corrections()->where('status', CorrectionStatus::Pending)->exists()) {
            throw new RequestPendingFoundException;
        }

        return $attendance->corrections()->create($data);
    }
}
