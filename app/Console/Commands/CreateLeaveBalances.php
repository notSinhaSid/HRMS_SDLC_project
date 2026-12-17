<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Services\LeaveBalanceService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('leave:create-balances {year?}')]
#[Description('Create Leave Balances for employees')]
class CreateLeaveBalances extends Command
{
    public function handle(LeaveBalanceService $leaveBalanceService): int
    {
        $inputYear = $this->argument('year');
        if (! is_null($inputYear) && (! ctype_digit($inputYear) || strlen($inputYear) !== 4)) {
            $this->error('Given year is not valid. Please provide valid financial year');

            return self::FAILURE;
        }
        $year = $inputYear ? (int) $inputYear : (int) $leaveBalanceService->financialYear(now(config('attendance.office_timezone')));
        $employees = Employee::active()->get();
        foreach ($employees as $employee) {
            $leaveBalanceService->createBalances($employee, $year);
        }
        $this->info("Processed {$employees->count()} employees for financial year {$year}");

        return self::SUCCESS;
    }
}
