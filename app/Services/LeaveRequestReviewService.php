<?php

namespace App\Services;

use App\Enums\LeaveRequestStatus;
use App\Exceptions\InsufficientLeaveBalanceException;
use App\Exceptions\LeaveRequestAlreadyReviewedException;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LeaveRequestReviewService
{
    public function requestReview(LeaveRequest $leaveRequest, LeaveRequestStatus $decision, User $reviewer)
    {
        return DB::transaction(function () use ($leaveRequest, $decision, $reviewer) {
            $leave = LeaveRequest::whereKey($leaveRequest->id)->lockForUpdate()->firstOrFail();
            if ($leave->status !== LeaveRequestStatus::Pending) {
                throw new LeaveRequestAlreadyReviewedException;
            }
            if ($decision === LeaveRequestStatus::Approved) {
                $getBalance = LeaveBalance::where('employee_id', $leave->employee_id)
                    ->where('leave_type_id', $leave->leave_type_id)
                    ->where('financial_year', app(LeaveBalanceService::class)
                        ->financialYear($leave->start_date))->lockForUpdate()->first();
                $balanceDays = $getBalance ? $getBalance->allocated - $getBalance->used : null;
                if (is_null($balanceDays) || $leave->days > $balanceDays) {
                    throw new InsufficientLeaveBalanceException;
                }

                $getBalance->increment('used', $leave->days);

            }
            $leave->forceFill([
                'status' => $decision,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);
            $leave->save();
        });
    }
}
