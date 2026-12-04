<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Role;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreateUsers;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use CreateUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function checkInMoment(): Carbon
    {
        return Carbon::parse('2026-11-27 20:30:00', 'UTC');
    }

    private function officeCheckInTime(): Carbon
    {
        return Carbon::parse('2026-11-28 03:00', 'UTC');
    }

    private function officeCheckOutTime(): Carbon
    {
        return $this->officeCheckInTime()->addHours(10);
    }

    public function test_employee_can_check_in_successfully(): void
    {
        $user = $this->makeUser(Role::EMPLOYEE);
        $row = Employee::factory()->create(['user_id' => $user->id]);
        $this->travelTo($this->checkInMoment());
        $this->actingAs($user)->post(route('attendance.checkin'))->assertRedirectToRoute('dashboard')->assertSessionHas('status');

        $this->assertSame(1, $row->attendances()->count());
        $attendance = $row->attendances()->firstOrFail();
        $this->assertSame('2026-11-28', $attendance->work_date->toDateString());
        $this->assertSame('2026-11-27 20:30:00', $attendance->check_in_time->toDateTimeString());
    }

    public function test_second_check_in_a_day_is_prohibitted(): void
    {
        $user = $this->makeUser(Role::EMPLOYEE);
        $row = Employee::factory()->create(['user_id' => $user->id]);
        $this->travelTo($this->checkInMoment());

        $this->actingAs($user)->post(route('attendance.checkin'))->assertRedirectToRoute('dashboard')->assertSessionHas('status');
        $this->assertSame(1, $row->attendances()->count());

        $this->actingAs($user)->post(route('attendance.checkin'))->assertSessionHasErrors(['message' => __('messages.attendance.already_checked_in')]);
        $this->assertSame(1, $row->attendances()->count());
        $attendance = $row->attendances()->firstOrFail();
        $this->assertSame('2026-11-28', $attendance->work_date->toDateString());
        $this->assertSame('2026-11-27 20:30:00', $attendance->check_in_time->toDateTimeString());
    }

    public function test_user_with_no_employee_record_are_redirected_to_dashboard(): void
    {
        $user = $this->makeUser(Role::EMPLOYEE);
        $this->travelTo($this->checkInMoment());
        $this->actingAs($user)->post(route('attendance.checkin'))->assertRedirectToRoute('dashboard')->assertSessionHasErrors(['message' => __('messages.attendance.no_employee_record')]);

        $this->assertDatabaseEmpty('attendances');
    }

    public function test_guest_are_redirected_to_login_page(): void
    {
        $this->post(route('attendance.checkin'))->assertRedirectToRoute('login');
        $this->assertDatabaseEmpty('attendances');
    }

    public function test_manual_check_in_time_is_ignored(): void
    {
        $user = $this->makeUser(Role::EMPLOYEE);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        $this->travelTo($this->checkInMoment());
        $this->actingAs($user)->post(route('attendance.checkin'), [
            'check_in_time' => '2026-11-28 21:00:00',
            'work_date' => '2027-01-02',
        ])->assertRedirectToRoute('dashboard');
        $this->assertSame(1, $employee->attendances()->count());
        $attendance = $employee->attendances()->firstOrFail();

        $this->assertSame('2026-11-28', $attendance->work_date->toDateString());
        $this->assertSame('2026-11-27 20:30:00', $attendance->check_in_time->toDateTimeString());
    }

    public function test_check_in_on_next_is_t_day_is_permitted(): void
    {
        $user = $this->makeUser(Role::EMPLOYEE);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        $this->travelTo($this->checkInMoment());
        $this->actingAs($user)->post(route('attendance.checkin'))->assertRedirectToRoute('dashboard')->assertSessionHas(['status' => __('messages.attendance.check_in_success', ['time' => '02:00 AM'])]);
        $this->travelTo(Carbon::parse('2026-11-28 20:30:00', 'UTC'));
        $this->actingAs($user)->post(route('attendance.checkin'))->assertRedirectToRoute('dashboard')->assertSessionHas(['status' => __('messages.attendance.check_in_success', ['time' => '02:00 AM'])]);

        $this->assertSame(2, $employee->attendances()->count());
        $attendances = $employee->attendances()->orderBy('check_in_time')->get();
        $this->assertSame('2026-11-27 20:30:00', $attendances[0]->check_in_time->toDateTimeString());
        $this->assertSame('2026-11-28', $attendances[0]->work_date->toDateString());
        $this->assertSame('2026-11-28 20:30:00', $attendances[1]->check_in_time->toDateTimeString());
        $this->assertSame('2026-11-29', $attendances[1]->work_date->toDateString());
    }

    public function test_audit_records_on_successful_check_ins(): void
    {
        $user = $this->makeUser(Role::EMPLOYEE);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        $this->travelTo($this->checkInMoment());
        $this->actingAs($user)->post(route('attendance.checkin'))
            ->assertRedirectToRoute('dashboard')
            ->assertSessionHas(['status' => __('messages.attendance.check_in_success', ['time' => '02:00 AM'])]);

        $record = $employee->attendances()->firstOrFail();
        $query = AuditLog::where('auditable_type', Attendance::class)->where('auditable_id', $record->id);
        $log = $query->firstOrFail();
        $this->assertSame(1, $query->count());
        $this->assertSame('2026-11-27 20:30:00', $log->new_values['check_in_time']);
        $this->assertSame('2026-11-28 00:00:00', $log->new_values['work_date']);
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame('created', $log->action);
    }

    // ------------------- Check-out test starts here -------------------------------------

    public function test_employee_can_check_out_after_check_in(): void
    {
        // extra user so user id and employee id can differ
        $this->makeUser(Role::EMPLOYEE, ['email' => 'temp@hrms.com']);
        $user = $this->makeUser(Role::EMPLOYEE);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        $this->travelTo($this->officeCheckInTime());
        $this->actingAs($user)->post(route('attendance.checkin'))
            ->assertRedirectToRoute('dashboard')->assertSessionHas(['status' => __('messages.attendance.check_in_success', ['time' => '08:30 AM'])]);

        $this->travelTo($this->officeCheckOutTime());

        $this->actingAs($user)->post(route('attendance.checkout'))->assertRedirectToRoute('dashboard')
            ->assertSessionHas(['status' => __('messages.attendance.check_out_success', ['time' => '06:30 PM'])]);

        $count = $employee->attendances()->count();
        $this->assertSame(1, $count);
        $attendance = $employee->attendances()->firstOrFail();
        $this->assertSame('2026-11-28 03:00:00', $attendance->check_in_time->toDateTimeString());
        $this->assertSame('2026-11-28 13:00:00', $attendance->check_out_time->toDateTimeString());
        $this->assertSame('2026-11-28', $attendance->work_date->toDateString());

        $query = AuditLog::where('auditable_type', Attendance::class)->where('auditable_id', $attendance->id);
        $this->assertSame(2, $query->count());
        $log = $query->where('action', 'updated')->firstOrFail();
        $this->assertSame('updated', $log->action);
        $this->assertSame($user->id, $log->user_id);
    }

    public function test_check_out_without_check_in_is_prohibited(): void
    {
        $this->makeUser(Role::EMPLOYEE);
        $user = $this->makeUser(Role::EMPLOYEE, ['email' => 'person2@hrms.com']);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        $this->travelTo($this->officeCheckOutTime());
        $this->actingAs($user)->from(route('dashboard'))->post(route('attendance.checkout'))
            ->assertRedirectToRoute('dashboard')->assertSessionHasErrors(['message' => __('messages.attendance.not_checked_in')]);
        $this->assertDatabaseEmpty('attendances');
        $query = AuditLog::where('auditable_type', Attendance::class)->exists();
        $this->assertFalse($query);
    }

    public function test_second_check_out_for_a_day_is_rejected(): void
    {
        $this->makeUser(Role::EMPLOYEE);
        $user = $this->makeUser(Role::EMPLOYEE, ['email' => 'ruben@hrms.com']);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        $this->travelTo($this->officeCheckInTime());
        $this->actingAs($user)->post(route('attendance.checkin'));
        $this->travelTo($this->officeCheckOutTime());
        $this->actingAs($user)->from(route('dashboard'))->post(route('attendance.checkout'))->assertRedirectToRoute('dashboard')
            ->assertSessionHas(['status' => __('messages.attendance.check_out_success', ['time' => '06:30 PM'])]);
        $this->travelTo($this->officeCheckOutTime()->addHours(2));
        $this->actingAs($user)->from(route('dashboard'))->post(route('attendance.checkout'))->assertRedirectToRoute('dashboard')
            ->assertSessionHasErrors(['message' => __('messages.attendance.already_checked_out')]);

        $attendance = $employee->attendances()->firstOrFail();
        $this->assertSame('2026-11-28 13:00:00', $attendance->check_out_time->toDateTimeString());

        $this->assertSame(1, $employee->attendances()->count());
        $query = AuditLog::where('auditable_type', Attendance::class)->where('auditable_id', $attendance->id);
        $updatedLogs = $query->where('action', 'updated');
        $this->assertSame(1, $updatedLogs->count());

    }

    public function test_user_without_employee_record_can_load_dashboard(): void
    {
        $user = $this->makeUser(Role::EMPLOYEE);
        $this->actingAs($user)->get(route('dashboard'))->assertOk();
    }

    // These are test with status, is_late and half_day addtions
    public function test_check_out_after_check_in_before_half_day_sets_status_to_half_day(): void
    {
        $this->makeUser(Role::EMPLOYEE);
        $user = $this->makeUser(Role::EMPLOYEE, ['email' => 'user.employee@hrms.com']);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        $this->travelTo($this->officeCheckInTime());
        $this->actingAs($user)->post(route('attendance.checkin'))->assertRedirectToRoute('dashboard');
        $attendance = $employee->attendances()->whereDate('work_date',
            now()->copy()->timezone(config('attendance.office_timezone'))->toDateString())
            ->firstOrFail();
        $this->assertSame('03:00:00', $attendance->check_in_time->toTimeString());
        $this->assertSame(AttendanceStatus::Present, $attendance->status);
        $this->assertSame(false, $attendance->is_late);

        $this->travelTo($this->officeCheckInTime()->addMinutes(10));
        $this->actingAs($user)->post(route('attendance.checkout'))->assertRedirectToRoute('dashboard');
        $attendance->refresh();
        $this->assertSame('03:10:00', $attendance->check_out_time->toTimeString());
        $this->assertSame(AttendanceStatus::HalfDay, $attendance->status);
        $this->assertSame(false, $attendance->is_late);
        $this->assertSame(10, $attendance->worked_minutes);
    }

    public function test_login_at_grace_time_is_considered_as_not_late(): void
    {
        $user1 = $this->makeUser(Role::EMPLOYEE, ['email' => 'user1@hrms.com']);
        $user2 = $this->makeUser(Role::EMPLOYEE, ['email' => 'user2@hrms.com']);
        $employee1 = Employee::factory()->create(['user_id' => $user1->id]);
        $employee2 = Employee::factory()->create(['user_id' => $user2->id]);

        $this->travelTo($this->officeCheckInTime()->addMinutes(45));
        $this->actingAs($user1)->post(route('attendance.checkin'))->assertRedirectToRoute('dashboard');
        $this->travelTo($this->officeCheckInTime()->addMinutes(46));
        $this->actingAs($user2)->post(route('attendance.checkin'))->assertRedirectToRoute('dashboard');

        $attendance1 = $employee1->attendances()->firstOrFail();
        $this->assertSame('03:45:00', $attendance1->check_in_time->toTimeString());
        $this->assertSame(AttendanceStatus::Present, $attendance1->status);
        $this->assertSame(false, $attendance1->is_late);

        $attendance2 = $employee2->attendances()->firstOrFail();
        $this->assertSame('03:46:00', $attendance2->check_in_time->toTimeString());
        $this->assertSame(AttendanceStatus::Present, $attendance2->status);
        $this->assertSame(true, $attendance2->is_late);

    }

    public function test_check_in_at_exactly_at_half_day_time_is_marked_half_day(): void
    {
        $user1 = $this->makeUser(Role::EMPLOYEE, ['email' => 'user1@hrms.com']);
        $user2 = $this->makeUser(Role::EMPLOYEE, ['email' => 'user2@hrms.com']);
        $employee1 = Employee::factory()->create(['user_id' => $user1->id]);
        $employee2 = Employee::factory()->create(['user_id' => $user2->id]);

        $this->travelTo($this->officeCheckInTime()->addMinutes(269));
        $this->actingAs($user1)->post(route('attendance.checkin'))->assertRedirectToRoute('dashboard');
        $this->travelTo($this->officeCheckInTime()->addMinutes(270));
        $this->actingAs($user2)->post(route('attendance.checkin'))->assertRedirectToRoute('dashboard');

        $attendance1 = $employee1->attendances()->firstOrFail();
        $this->assertSame('07:29:00', $attendance1->check_in_time->toTimeString());
        $this->assertSame(AttendanceStatus::Present, $attendance1->status);
        $this->assertSame(true, $attendance1->is_late);

        $attendance2 = $employee2->attendances()->firstOrFail();
        $this->assertSame('07:30:00', $attendance2->check_in_time->toTimeString());
        $this->assertSame(AttendanceStatus::HalfDay, $attendance2->status);
        $this->assertSame(true, $attendance2->is_late);
    }
}
