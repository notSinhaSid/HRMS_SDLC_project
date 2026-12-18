<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Role;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreateUsers;
use Tests\TestCase;

class CreateLeaveBalancesCommandTest extends TestCase
{
    use CreateUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_active_employee_gets_three_balances(): void
    {
        $user = $this->makeUser(Role::EMPLOYEE);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        $this->artisan('leave:create-balances')->assertSuccessful();
        $this->assertDatabaseCount('leave_balances', 3);
        $this->assertSame(3, $employee->leaveBalances()->count());
    }

    public function test_inactive_employee_gets_no_balances(): void
    {
        $user = $this->makeUser(Role::EMPLOYEE);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        $user->forceFill(['status' => 'inactive'])->save();
        $this->artisan('leave:create-balances')->assertSuccessful();
        $this->assertDatabaseCount('leave_balances', 0);
        $this->assertSame(0, $employee->leaveBalances()->count());
    }

    public function test_running_the_command_twice_creates_no_duplicates(): void
    {
        $user = $this->makeUser(Role::EMPLOYEE);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        $this->artisan('leave:create-balances')->assertSuccessful();
        $this->artisan('leave:create-balances')->assertSuccessful();
        $this->assertDatabaseCount('leave_balances', 3);
        $this->assertSame(3, $employee->leaveBalances()->count());
    }
}
