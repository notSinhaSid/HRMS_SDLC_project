<?php

namespace Tests\Feature;

use App\Enums\LeaveRequestStatus;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\Role;
use App\Models\User;
use App\Services\LeaveBalanceService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreateUsers;
use Tests\TestCase;

class LeaveRequestApplyTest extends TestCase
{
    use CreateUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::create(2026, 12, 22, 10, 0, 0, 'Asia/Kolkata'));
        $this->seed(DatabaseSeeder::class);
    }

    private function createEmployeeWithBalance(): Employee
    {
        $user = $this->makeUser(Role::EMPLOYEE);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        app(LeaveBalanceService::class)->createBalances($employee, 2026);

        return $employee;
    }

    private function applyForLeave(User $user, int $leaveTypeId, string $start_date, string $end_date, string $reason)
    {
        return $this->actingAs($user)->from(route('leave.applications.create'))->post(route('leave.applications.store'), [
            'leave_type_id' => $leaveTypeId,
            'start_date' => $start_date,
            'end_date' => $end_date,
            'reason' => $reason,
        ]);
    }

    public function test_employee_can_apply_for_leave(): void
    {
        $employee = $this->createEmployeeWithBalance();
        $leaveType = LeaveType::where('name', 'Casual')->firstOrFail();
        $this->applyForLeave($employee->user, $leaveType->id, '2026-12-23', '2026-12-25', 'Holiday season')
            ->assertRedirectToRoute('leave.applications.index')->assertSessionHasNoErrors();
        $leaveRequest = $employee->leaveRequests()->firstOrFail();
        $this->assertDatabaseCount('leave_requests', 1);
        $this->assertSame(3, $leaveRequest->days);
        $this->assertSame(LeaveRequestStatus::Pending, $leaveRequest->status);
        $this->assertSame($leaveType->id, $leaveRequest->leave_type_id);
    }

    public function test_one_day_leave_counts_as_one_day(): void
    {
        $employee = $this->createEmployeeWithBalance();
        $leaveType = LeaveType::where('name', 'Sick')->firstOrFail();
        $this->applyForLeave($employee->user, $leaveType->id, '2026-12-23', '2026-12-23', 'Cold')
            ->assertRedirectToRoute('leave.applications.index')->assertSessionHasNoErrors();
        $leaveRequest = $employee->leaveRequests()->firstOrFail();
        $this->assertDatabaseCount('leave_requests', 1);
        $this->assertSame(1, $leaveRequest->days);
        $this->assertSame(LeaveRequestStatus::Pending, $leaveRequest->status);
    }

    public function test_leave_request_days_equal_to_allocated_balance_are_allowed(): void
    {
        $employee = $this->createEmployeeWithBalance();
        $leaveType = LeaveType::where('name', 'Sick')->firstOrFail();
        $this->applyForLeave($employee->user, $leaveType->id, '2026-12-23', '2027-01-01', 'Severe cold and fever')
            ->assertRedirectToRoute('leave.applications.index')->assertSessionHasNoErrors();
        $this->assertDatabaseCount('leave_requests', 1);

    }

    public function test_leave_more_than_allocated_balance_is_rejected(): void
    {
        $employee = $this->createEmployeeWithBalance();
        $leaveType = LeaveType::where('name', 'Sick')->firstOrFail();
        $this->applyForLeave($employee->user, $leaveType->id, '2026-12-23', '2027-01-02', 'Had high pressure')
            ->assertRedirectBack()->assertSessionHasErrors('leave_type_id');
        $this->assertDatabaseEmpty('leave_requests');
    }

    public function test_leave_without_balance_for_current_year_is_rejected(): void
    {
        $user = $this->makeUser(Role::EMPLOYEE);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        $leaveType = LeaveType::where('name', 'Sick')->firstOrFail();
        app(LeaveBalanceService::class)->createBalances($employee, 2025);
        $this->applyForLeave($user, $leaveType->id, '2026-12-23', '2026-12-30', 'Had high pressure')
            ->assertRedirectBack()->assertSessionHasErrors('leave_type_id');
        $this->assertDatabaseEmpty('leave_requests');
        $this->assertSame(2025, $employee->leaveBalances()->firstOrFail()->financial_year);
    }

    public static function overlappingDates(): array
    {
        return [
            'overlaps start' => ['2026-12-27', '2026-12-28'],
            'overlaps end' => ['2026-12-30', '2026-12-31'],
            'inside' => ['2026-12-29', '2026-12-29'],
            'wraps' => ['2026-12-27', '2026-12-31'],
        ];
    }

    #[DataProvider('overlappingDates')]
    public function test_overlapping_leave_is_rejected(string $startDate, string $endDate): void
    {
        $employee = $this->createEmployeeWithBalance();
        $leaveType = LeaveType::where('name', 'Sick')->firstOrFail();
        $this->applyForLeave($employee->user, $leaveType->id, '2026-12-28', '2026-12-30', 'ankel sprain')
            ->assertRedirectToRoute('leave.applications.index')->assertSessionHasNoErrors();
        $this->applyForLeave($employee->user, $leaveType->id, $startDate, $endDate, 'Sick leave')
            ->assertRedirectBack()->assertSessionHasErrors('end_date');
        $this->assertDatabaseCount('leave_requests', 1);

    }

    public function test_after_rejection_leave_on_same_dates_can_be_applied(): void
    {
        $hr = $this->makeUser(Role::HR);
        Employee::factory()->create(['user_id' => $hr->id]);
        $employee = $this->createEmployeeWithBalance();
        $leaveType = LeaveType::where('name', 'Sick')->firstOrFail();
        $this->applyForLeave($employee->user, $leaveType->id, '2026-12-28', '2026-12-30', 'ankel sprain')
            ->assertRedirectToRoute('leave.applications.index')->assertSessionHasNoErrors();
        $this->assertDatabaseCount('leave_requests', 1);
        $leaveRequest = $employee->leaveRequests()->firstOrFail();
        $leaveRequest->forceFill([
            'status' => LeaveRequestStatus::Rejected->value,
            'reviewed_by' => $hr->id,
            'reviewed_at' => now(),
        ])->save();
        $this->applyForLeave($employee->user, $leaveType->id, '2026-12-28', '2026-12-30', 'Calf pain')
            ->assertRedirectToRoute('leave.applications.index')->assertSessionHasNoErrors();
        $this->assertDatabaseCount('leave_requests', 2);
        $newRequest = $employee->leaveRequests()->latest('id')->firstOrFail();
        $this->assertSame(LeaveRequestStatus::Pending, $newRequest->status);
        $this->assertSame(LeaveRequestStatus::Rejected, $leaveRequest->refresh()->status);
    }

    public function test_leave_crossing_financial_year_is_rejected(): void
    {
        $employee = $this->createEmployeeWithBalance();
        $leaveType = LeaveType::where('name', 'Sick')->firstOrFail();
        $this->applyForLeave($employee->user, $leaveType->id, '2027-03-30', '2027-04-02', 'elbow fracture')
            ->assertRedirectBack()->assertSessionHasErrors('start_date');
        $this->assertDatabaseEmpty('leave_requests');
    }

    public function test_leave_outside_current_financial_year_is_rejected(): void
    {
        $employee = $this->createEmployeeWithBalance();
        $leaveType = LeaveType::where('name', 'Sick')->firstOrFail();
        $this->applyForLeave($employee->user, $leaveType->id, '2027-04-05', '2027-04-06', 'elbow fracture')
            ->assertRedirectBack()->assertSessionHasErrors('start_date');
        $this->assertDatabaseEmpty('leave_requests');
    }
}
