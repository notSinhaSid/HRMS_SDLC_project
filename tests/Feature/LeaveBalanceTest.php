<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\Role;
use App\Services\LeaveBalanceService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreateUsers;
use Tests\TestCase;

class LeaveBalanceTest extends TestCase
{
    use CreateUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_financial_year_boundaries_starts_from_1st_april(): void
    {
        $service = new LeaveBalanceService;
        $this->assertSame(2026, $service->financialYear(Carbon::create(2027, 3, 31)));
        $this->assertSame(2027, $service->financialYear(Carbon::create(2027, 4, 1)));
        $this->assertSame(2026, $service->financialYear(Carbon::create(2027, 1, 1)));
        $this->assertSame(2026, $service->financialYear(Carbon::create(2026, 12, 31)));
    }

    public function test_creates_one_balance_per_leave_type(): void
    {
        $user = $this->makeUser(Role::EMPLOYEE);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        app(LeaveBalanceService::class)->createBalances($employee, 2026);
        $this->assertDatabaseCount('leave_balances', 3);
        foreach (LeaveType::all() as $type) {
            $this->assertDatabaseHas('leave_balances', [
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'financial_year' => 2026,
                'allocated' => $type->yearly_allowance,
            ]);
        }
    }

    public function test_each_leave_type_are_assigned_only_once_per_year_per_employee(): void
    {
        $user = $this->makeUser(Role::EMPLOYEE);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        app(LeaveBalanceService::class)->createBalances($employee, 2026);
        app(LeaveBalanceService::class)->createBalances($employee, 2026);
        $this->assertDatabaseCount('leave_balances', 3);
        foreach (LeaveType::all() as $type) {
            $this->assertDatabaseHas('leave_balances', [
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'financial_year' => 2026,
                'allocated' => $type->yearly_allowance,
            ]);
        }
    }

    public function test_existing_leave_allocated_balance_is_kept_after_allocation_changes(): void
    {
        $user = $this->makeUser(Role::EMPLOYEE);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        app(LeaveBalanceService::class)->createBalances($employee, 2026);
        $casual = LeaveType::where('name', 'Casual')->first();
        $casual->update(['yearly_allowance' => 14]);
        app(LeaveBalanceService::class)->createBalances($employee, 2026);
        $this->assertDatabaseCount('leave_balances', 3);
        $this->assertSame(14, $casual->yearly_allowance);
        $alreadyAllocated = $employee->leaveBalances()->where('leave_type_id', $casual->id)->first();
        $this->assertSame(12, $alreadyAllocated->allocated);

    }

    public function test_same_employee_gets_separate_balances_for_each_financial_year(): void
    {
        $user = $this->makeUser(Role::EMPLOYEE);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        app(LeaveBalanceService::class)->createBalances($employee, 2026);
        app(LeaveBalanceService::class)->createBalances($employee, 2027);
        $this->assertDatabaseCount('leave_balances', 6);
        $this->assertSame(3, $employee->leaveBalances()->where('financial_year', 2026)->count());
        $this->assertSame(3, $employee->leaveBalances()->where('financial_year', 2027)->count());
    }
}
