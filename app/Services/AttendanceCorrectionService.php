<?php

namespace App\Services;

use App\Enums\CorrectionStatus;
use App\Exceptions\RequestAlreadyReviewedException;
use App\Exceptions\RequestPendingFoundException;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AttendanceCorrectionService
{
    public function store(Attendance $attendance, array $data): AttendanceCorrection
    {
        if ($attendance->corrections()->where('status', CorrectionStatus::Pending)->exists()) {
            throw new RequestPendingFoundException;
        }

        return $attendance->corrections()->create($data);
    }

    public function update(AttendanceCorrection $correction, CorrectionStatus $decision, User $reviewer): AttendanceCorrection
    {
        if ($correction->status === CorrectionStatus::Approved || $correction->status === CorrectionStatus::Rejected) {
            throw new RequestAlreadyReviewedException;
        }
        $changes = array_filter([
            'check_in_time' => $correction->requested_check_in_time,
            'check_out_time' => $correction->requested_check_out_time,
        ]);

        return DB::transaction(function () use ($correction, $decision, $reviewer, $changes) {
            if ($decision === CorrectionStatus::Approved) {
                $correction->attendance->update($changes);
            }

            $correction->forceFill([
                'status' => $decision,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ])->save();

            return $correction;
        });
    }
}
