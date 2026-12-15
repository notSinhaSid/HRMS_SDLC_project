<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\LeaveType;
use Carbon\Carbon;

class LeaveBalanceService
{
    public function financialYear(Carbon $date): int
    {
        $year = $date->month >= 4 ? $date->year : $date->year - 1;

        return $year;
    }

    public function createBalances(Employee $employee, int $financialYear): void
    {
        $leaveTypes = LeaveType::all();
        foreach ($leaveTypes as $leaveType) {
            $employee->leaveBalances()->firstOrCreate(
                [
                    'leave_type_id' => $leaveType->id,
                    'financial_year' => $financialYear,
                ],
                [
                    'allocated' => $leaveType->yearly_allowance,
                ]
            );
        }
    }
}
