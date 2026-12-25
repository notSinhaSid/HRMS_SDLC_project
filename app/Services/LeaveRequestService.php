<?php

namespace App\Services;

use App\Enums\LeaveRequestStatus;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class LeaveRequestService
{
    public function __construct(private LeaveBalanceService $leaveBalanceService) {}

    private function ensureBalanceIsEnough(Employee $employee, int $days, int $leaveTypeId, int $financialYear): void
    {
        $balance = $employee->leaveBalances()
            ->where('leave_type_id', $leaveTypeId)->where('financial_year', $financialYear)->first();
        if (! $balance || $balance->allocated - $balance->used < $days) {
            $leaveName = LeaveType::find($leaveTypeId)?->name;
            throw ValidationException::withMessages([
                'leave_type_id' => __('messages.leave_requests.insufficient_balance', ['name' => $leaveName]),
            ]);
        }

    }

    public function apply(Employee $employee, array $data): LeaveRequest
    {
        $startDate = Carbon::parse($data['start_date']);
        $endDate = Carbon::parse($data['end_date']);
        $days = (int) $startDate->diffInDays($endDate) + 1;
        $financialYear = $this->leaveBalanceService->financialYear($startDate);
        $this->ensureBalanceIsEnough($employee, $days, $data['leave_type_id'], $financialYear);
        $leave = $employee->leaveRequests()->make()->forceFill([
            'leave_type_id' => $data['leave_type_id'],
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'days' => $days,
            'reason' => $data['reason'],
            'status' => LeaveRequestStatus::Pending,
        ]);
        $leave->save();

        return $leave;
    }
}
