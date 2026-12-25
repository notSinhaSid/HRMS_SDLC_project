<?php

namespace App\Services;

use App\Models\Employee;
use Illuminate\Support\Facades\DB;

class EmployeeService
{
    public function __construct(private LeaveBalanceService $leaveBalanceService) {}

    public function store(array $data): Employee
    {
        return DB::transaction(function () use ($data) {
            $employee = new Employee;
            $employee->forceFill($data)->save();
            $employee->forceFill(['employee_code' => sprintf('EMP%04d', $employee->id)])->save();
            $this->leaveBalanceService->createBalances(
                $employee,
                $this->leaveBalanceService->financialYear(now(config('attendance.office_timezone')))
            );

            return $employee;
        });
    }

    public function update(Employee $employee, array $data): Employee
    {
        $employee->update($data);

        return $employee;
    }

    public function offboard(Employee $employee, array $data): void
    {
        DB::transaction(function () use ($employee, $data) {
            $employee->update(['date_of_leaving' => $data['date_of_leaving']]);
            $employee->user->forceFill(['status' => 'inactive'])->save();
        });
    }
}
