<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\CorrectionStatus;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Role;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreateUsers;
use Tests\TestCase;

class AttendanceCorrectionReviewTest extends TestCase
{
    use CreateUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function createAttendance(Employee $employee, string $checkIn, ?string $checkOut, ?int $workedMinutes = null, ?bool $isLate = false): Attendance
    {
        $attendance = $employee->attendances()->make([
            'check_in_time' => $checkIn,
            'check_out_time' => $checkOut,
        ]);
        $attendance->forceFill([
            'work_date' => Carbon::parse($checkIn, 'UTC')->timezone(config('attendance.office_timezone'))->toDateString(),
            'is_late' => $isLate,
            'worked_minutes' => $workedMinutes,
        ])->save();

        return $attendance;
    }

    private function createAttendanceCorrectionRequest(Attendance $attendance, string $reason, string $checkIn, ?string $checkOut): AttendanceCorrection
    {
        $changes = array_filter([
            'reason' => $reason,
            'requested_check_in_time' => $checkIn,
            'requested_check_out_time' => $checkOut,
        ]);

        return $attendance->corrections()->create($changes);
    }

    public function test_hr_gets_200_on_attendance_correction_review_index_but_employee_gets_403(): void
    {
        $hr = $this->makeUser(Role::HR);
        $user = $this->makeUser(Role::EMPLOYEE);
        Employee::factory()->create(['user_id' => $hr->id]);
        Employee::factory()->create(['user_id' => $user->id]);
        $this->actingAs($hr)->get(route('attendance.corrections.index'))->assertOk();
        $this->actingAs($user)->get(route('attendance.corrections.index'))->assertForbidden();
    }

    public function test_employee_in_same_department_gets_403_on_review_update(): void
    {
        $owner = $this->makeUser(Role::EMPLOYEE);
        $department = Department::factory()->create();
        $ownerEmployee = Employee::factory()->create(['user_id' => $owner->id, 'department_id' => $department->id]);

        $actor = $this->makeUser(Role::EMPLOYEE, ['email' => 'actor@hrms.com']);
        Employee::factory()->create(['user_id' => $actor->id, 'department_id' => $department->id]);
        $attendance = $this->createAttendance($ownerEmployee, '2026-12-02 03:30:00', '2026-12-02 13:45:00');
        $reviewRequest = $this->createAttendanceCorrectionRequest($attendance, 'Forgot to checkout on time', '2026-12-02 03:30:00', '2026-12-02 13:35:00');

        $this->actingAs($actor)->patch(route('attendance.corrections.update', $reviewRequest->id), [
            'status' => CorrectionStatus::Approved->value,
        ])->assertForbidden();
        $freshCorrection = AttendanceCorrection::findOrFail($reviewRequest->id);
        $freshAttendance = Attendance::findOrFail($attendance->id);
        $this->assertSame(CorrectionStatus::Pending, $freshCorrection->status);
        $this->assertNull($freshCorrection->reviewed_by);
        $this->assertNull($freshCorrection->reviewed_at);
        $this->assertSame('2026-12-02 13:45:00', $freshAttendance->check_out_time->toDateTimeString());
    }

    public function test_reviewer_gets_403_on_review_update_for_their_own_request(): void
    {
        $manager = $this->makeUser(Role::MANAGER);
        $department = Department::factory()->create();
        $managerEmployee = Employee::factory()->create(['user_id' => $manager->id, 'department_id' => $department->id]);
        $attendance = $this->createAttendance($managerEmployee, '2026-12-02 03:28:26', '2026-12-02 13:00:02');
        $reviewRequest = $this->createAttendanceCorrectionRequest($attendance, 'checked in a bit late', '2026-12-02 03:15:00', '2026-12-02 13:00:00');

        $this->actingAs($manager)->patch(route('attendance.corrections.update', $reviewRequest->id), [
            'status' => CorrectionStatus::Approved->value,
        ])->assertForbidden();
        $freshAttendance = Attendance::findOrFail($attendance->id);
        $freshCorrection = AttendanceCorrection::findOrFail($reviewRequest->id);

        $this->assertSame('2026-12-02 03:28:26', $freshAttendance->check_in_time->toDateTimeString());
        $this->assertSame('2026-12-02 13:00:02', $freshAttendance->check_out_time->toDateTimeString());
        $this->assertSame(CorrectionStatus::Pending, $freshCorrection->status);
        $this->assertNull($freshCorrection->reviewed_by);
        $this->assertNull($freshCorrection->reviewed_at);
    }

    public function test_manager_of_one_department_gets_403_on_review_update_of_other_department(): void
    {
        $manager = $this->makeUser(Role::MANAGER);
        $employee = $this->makeUser(Role::EMPLOYEE);

        $ownerDepartment = Department::factory()->create();
        $managerDepartment = Department::factory()->create();

        $employeeRecord = Employee::factory()->create(['user_id' => $employee->id, 'department_id' => $ownerDepartment->id]);
        Employee::factory()->create(['user_id' => $manager->id, 'department_id' => $managerDepartment->id]);

        $attendance = $this->createAttendance($employeeRecord, '2026-12-02 03:15:15', '2026-12-02 12:54:06');
        $reviewRequest = $this->createAttendanceCorrectionRequest($attendance, 'checked in late', '2026-12-02 03:20:00', '2026-12-02 13:00:00');

        $this->actingAs($manager)->patch(route('attendance.corrections.update', $reviewRequest->id), [
            'status' => CorrectionStatus::Approved->value,
        ])->assertForbidden();

        $freshAttendance = Attendance::findOrFail($attendance->id);
        $freshCorrection = AttendanceCorrection::findOrFail($reviewRequest->id);
        $this->assertSame('2026-12-02 03:15:15', $freshAttendance->check_in_time->toDateTimeString());
        $this->assertSame('2026-12-02 12:54:06', $freshAttendance->check_out_time->toDateTimeString());
        $this->assertSame(CorrectionStatus::Pending, $freshCorrection->status);
        $this->assertNull($freshCorrection->reviewed_by);
        $this->assertNull($freshCorrection->reviewed_at);
    }

    public function test_approval_applies_only_requested_times_and_recalculates(): void
    {
        $manager = $this->makeUser(Role::MANAGER);
        $employee = $this->makeUser(Role::EMPLOYEE);
        $department = Department::factory()->create();
        $employeeRecord = Employee::factory()->create(['user_id' => $employee->id, 'department_id' => $department->id]);
        Employee::factory()->create(['user_id' => $manager->id, 'department_id' => $department->id]);

        $attendance = $this->createAttendance($employeeRecord, '2026-12-03 03:30:00', '2026-12-03 12:32:23');
        $reviewRequest = $this->createAttendanceCorrectionRequest($attendance, 'checked-in at half-time', '2026-12-03 07:30:00', null);

        $this->freezeTime();
        $this->actingAs($manager)->patch(route('attendance.corrections.update', $reviewRequest->id), [
            'status' => CorrectionStatus::Approved->value,
        ])->assertRedirectToRoute('attendance.corrections.index')->assertSessionHasNoErrors();

        $freshAttendance = Attendance::findOrFail($attendance->id);
        $freshCorrection = AttendanceCorrection::findOrFail($reviewRequest->id);

        $this->assertSame('2026-12-03 07:30:00', $freshAttendance->check_in_time->toDateTimeString());
        $this->assertSame('2026-12-03 12:32:23', $freshAttendance->check_out_time->toDateTimeString());
        $this->assertSame(CorrectionStatus::Approved, $freshCorrection->status);
        $this->assertSame(302, $freshAttendance->worked_minutes);
        $this->assertSame($manager->id, $freshCorrection->reviewed_by);
        $this->assertSame(now()->toDateTimeString(), $freshCorrection->reviewed_at->toDateTimeString());
        $this->assertSame('checked-in at half-time', $freshCorrection->reason);
        $this->assertTrue($freshAttendance->is_late);
        $this->assertSame(AttendanceStatus::HalfDay, $freshAttendance->status);
    }

    public function test_request_rejection_leaves_the_attendance_unchanged(): void
    {
        $employee = $this->makeUser(Role::EMPLOYEE);
        $manager = $this->makeUser(Role::MANAGER);
        $department = Department::factory()->create();

        $employeeRecord = Employee::factory()->create(['user_id' => $employee->id, 'department_id' => $department->id]);
        Employee::factory()->create(['user_id' => $manager->id, 'department_id' => $department->id]);

        $attendance = $this->createAttendance($employeeRecord, '2026-12-03 03:30:00', '2026-12-03 13:50:00', 620, false);
        $reviewRequest = $this->createAttendanceCorrectionRequest($attendance, 'checked out on time', '2026-12-03 03:50:00', '2026-12-03 13:30:00');

        $this->freezeTime();
        $this->actingAs($manager)->patch(route('attendance.corrections.update', $reviewRequest->id), [
            'status' => CorrectionStatus::Rejected->value,
        ])->assertRedirectToRoute('attendance.corrections.index')->assertSessionHasNoErrors();

        $freshAttendance = Attendance::findOrFail($attendance->id);
        $freshCorrection = AttendanceCorrection::findOrFail($reviewRequest->id);

        $this->assertSame('2026-12-03 03:30:00', $freshAttendance->check_in_time->toDateTimeString());
        $this->assertSame('2026-12-03 13:50:00', $freshAttendance->check_out_time->toDateTimeString());
        $this->assertSame(CorrectionStatus::Rejected, $freshCorrection->status);
        $this->assertSame(620, $freshAttendance->worked_minutes);
        $this->assertSame($manager->id, $freshCorrection->reviewed_by);
        $this->assertSame(now()->toDateTimeString(), $freshCorrection->reviewed_at->toDateTimeString());
        $this->assertFalse($freshAttendance->is_late);
        $this->assertSame(AttendanceStatus::Present, $freshAttendance->status);
    }

    public function test_already_reviewed_request_cannot_be_reviewed_again(): void
    {
        $employee = $this->makeUser(Role::EMPLOYEE);
        $manager = $this->makeUser(Role::MANAGER);
        $hr = $this->makeUser(Role::HR);
        $department = Department::factory()->create();

        $employeeRecord = Employee::factory()->create(['user_id' => $employee->id, 'department_id' => $department->id]);
        Employee::factory()->create(['user_id' => $manager->id, 'department_id' => $department->id]);
        Employee::factory()->create(['user_id' => $hr->id]);

        $attendance = $this->createAttendance($employeeRecord, '2026-12-03 03:30:00', '2026-12-03 13:50:00', 620, false);
        $reviewRequest = $this->createAttendanceCorrectionRequest($attendance, 'checked out on time', '2026-12-03 03:50:00', '2026-12-03 13:30:00');

        $this->freezeTime();
        $reviewRequest->forceFill([
            'status' => CorrectionStatus::Approved->value,
            'reviewed_by' => $manager->id,
            'reviewed_at' => now()->subDay()->toDateTimeString(),
        ])->save();

        $this->actingAs($hr)->patch(route('attendance.corrections.update', $reviewRequest->id), [
            'status' => CorrectionStatus::Rejected->value,
        ])->assertRedirectToRoute('attendance.corrections.index')
            ->assertSessionHasErrors(['message' => __('messages.attendance_corrections.request_already_reviewed')]);

        $freshAttendance = Attendance::findOrFail($attendance->id);
        $freshCorrection = AttendanceCorrection::findOrFail($reviewRequest->id);
        $this->assertSame('2026-12-03 03:30:00', $freshAttendance->check_in_time->toDateTimeString());
        $this->assertSame('2026-12-03 13:50:00', $freshAttendance->check_out_time->toDateTimeString());
        $this->assertSame(CorrectionStatus::Approved, $freshCorrection->status);
        $this->assertSame(620, $freshAttendance->worked_minutes);
        $this->assertSame($manager->id, $freshCorrection->reviewed_by);
        $this->assertSame(now()->subDay()->toDateTimeString(), $freshCorrection->reviewed_at->toDateTimeString());
        $this->assertSame(AttendanceStatus::Present, $freshAttendance->status);
        $this->assertFalse($freshAttendance->is_late);
    }

    public function test_manager_sees_only_own_department_requests_on_index_page(): void
    {
        $manager = $this->makeUser(Role::MANAGER);
        $employee1 = $this->makeUser(Role::EMPLOYEE, ['email' => 'emp1.test@hrms.com']);
        $employee2 = $this->makeUser(Role::EMPLOYEE, ['email' => 'emp2.see@hrms.com']);
        $otherDepartment = Department::factory()->create();
        $managerDepartment = Department::factory()->create();
        $employee1Record = Employee::factory()->create(['user_id' => $employee1->id, 'department_id' => $otherDepartment->id]);
        $employee2Record = Employee::factory()->create(['user_id' => $employee2->id, 'department_id' => $managerDepartment->id]);
        Employee::factory()->create(['user_id' => $manager->id, 'department_id' => $managerDepartment->id]);

        $attendanceEmp1 = $this->createAttendance($employee1Record, '2026-12-03 03:30:00', '2026-12-03 13:02:00', 572, false);
        $reviewRequest1 = $this->createAttendanceCorrectionRequest($attendanceEmp1, 'stuck in jam, hence checked in a bit late', '2026-12-03 03:35:00', null);
        $attendanceEmp2 = $this->createAttendance($employee2Record, '2026-12-04 04:00:00', '2026-12-04 13:30:00', 570, true);
        $reviewRequest2 = $this->createAttendanceCorrectionRequest($attendanceEmp2, 'technical issues during checkin delay', '2026-12-04 03:37:00', null);

        $this->actingAs($manager)->get(route('attendance.corrections.index'))
            ->assertOk()
            ->assertSee($reviewRequest2->reason)
            ->assertDontSee($reviewRequest1->reason);
    }
}
