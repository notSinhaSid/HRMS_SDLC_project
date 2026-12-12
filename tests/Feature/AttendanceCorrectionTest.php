<?php

namespace Tests\Feature;

use App\Enums\CorrectionStatus;
use App\Models\Employee;
use App\Models\Role;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreateUsers;
use Tests\TestCase;

class AttendanceCorrectionTest extends TestCase
{
    use CreateUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function officeCheckInTime(): Carbon
    {
        return Carbon::parse('2026-12-10 03:00', 'UTC');
    }

    private function officeCheckOutTime(): Carbon
    {
        return $this->officeCheckInTime()->addHours(10);
    }

    public function test_correction_request_is_saved_pending_without_changing_attendance(): void
    {
        $user = $this->makeUser(Role::EMPLOYEE);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        $this->travelTo($this->officeCheckInTime());
        $this->actingAs($user)->post(route('attendance.checkin'))->assertRedirectToRoute('dashboard');
        $this->travelTo($this->officeCheckOutTime());
        $this->actingAs($user)->post(route('attendance.checkout'))->assertRedirectToRoute('dashboard');
        $attendance = $employee->attendances()->firstOrFail();
        $checkOutTime = $attendance->check_out_time->toDateTimeString();

        $this->travelTo(now()->addDay());
        $this->actingAs($user)->from(route('attendance.index'))->post(route('attendance.corrections.store', $attendance), [
            'reason' => 'Had a bit of overload to deal with',
            'requested_check_out_time' => '18:45',
        ])->assertSessionHasNoErrors()->assertRedirectToRoute('attendance.index');
        $this->assertDatabaseHas('attendance_corrections', [
            'attendance_id' => $attendance->id,
            'status' => 'pending',
            'requested_check_out_time' => $attendance->work_date->toDateString().' '.'13:15:00',
        ]);
        $this->assertSame($checkOutTime, $attendance->fresh()->check_out_time->toDateTimeString());
    }

    public function test_second_request_is_rejected_when_pending_request_are_not_resolved(): void
    {
        $user = $this->makeUser(Role::EMPLOYEE);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        $this->travelTo($this->officeCheckInTime());
        $this->actingAs($user)->post(route('attendance.checkin'))->assertRedirectToRoute('dashboard');
        $this->travelTo($this->officeCheckOutTime());
        $this->actingAs($user)->post(route('attendance.checkout'))->assertRedirectToRoute('dashboard');
        $attendance = $employee->attendances()->firstOrFail();

        $this->travelTo(now()->addDay());
        $this->actingAs($user)->from(route('attendance.index'))->post(route('attendance.corrections.store', $attendance), [
            'reason' => 'Had a bit of overload to deal with',
            'requested_check_out_time' => '18:45',
        ])->assertSessionHasNoErrors()->assertRedirectToRoute('attendance.index');

        $this->actingAs($user)->from(route('attendance.index'))->post(route('attendance.corrections.store', $attendance), [
            'reason' => 'This is the second request check',
            'requested_check_in_time' => '10:00',
        ])->assertRedirectToRoute('attendance.index')
            ->assertSessionHasErrors(['message' => __('messages.attendance_corrections.request_pending_found')]);

        $this->assertDatabaseCount('attendance_corrections', 1);
        $this->assertDatabaseMissing('attendance_corrections', ['reason' => 'This is the second request check']);
    }

    public function test_a_new_request_is_allowed_after_previous_is_rejected(): void
    {
        $user = $this->makeUser(Role::EMPLOYEE);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        $this->travelTo($this->officeCheckInTime());
        $this->actingAs($user)->post(route('attendance.checkin'))->assertRedirectToRoute('dashboard');
        $this->travelTo($this->officeCheckOutTime());
        $this->actingAs($user)->post(route('attendance.checkout'))->assertRedirectToRoute('dashboard');
        $attendance = $employee->attendances()->firstOrFail();

        $this->travelTo(now()->addDay());
        $this->actingAs($user)->from(route('attendance.index'))->post(route('attendance.corrections.store', $attendance), [
            'reason' => 'Had a bit of overload to deal with',
            'requested_check_out_time' => '18:45',
        ])->assertSessionHasNoErrors()->assertRedirectToRoute('attendance.index');

        $firstRequest = $attendance->corrections()->firstOrFail();
        $firstRequest->forceFill(['status' => CorrectionStatus::Rejected]);
        $firstRequest->save();

        $this->actingAs($user)->from(route('attendance.index'))->post(route('attendance.corrections.store', $attendance), [
            'reason' => 'Did you approve the first one or not?',
            'requested_check_out_time' => '19:05',
        ])->assertSessionHasNoErrors()->assertRedirectToRoute('attendance.index');
        $this->assertSame(CorrectionStatus::Rejected, $firstRequest->refresh()->status);
        $this->assertDatabaseCount('attendance_corrections', 2);
        $this->assertDatabaseHas('attendance_corrections', ['reason' => 'Did you approve the first one or not?']);
    }

    public function test_correction_request_without_check_in_or_check_out_is_rejected(): void
    {
        $user = $this->makeUser(Role::EMPLOYEE);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        $this->travelTo($this->officeCheckInTime());
        $this->actingAs($user)->post(route('attendance.checkin'))->assertRedirectToRoute('dashboard');
        $this->travelTo($this->officeCheckOutTime());
        $this->actingAs($user)->post(route('attendance.checkout'))->assertRedirectToRoute('dashboard');
        $attendance = $employee->attendances()->firstOrFail();

        $this->actingAs($user)->from(route('attendance.index'))->post(route('attendance.corrections.store', $attendance), [
            'reason' => 'Had a bit of overload to deal with',
        ])->assertSessionHasErrors(['requested_check_in_time', 'requested_check_out_time']);

        $this->assertDatabaseCount('attendance_corrections', 0);
    }

    public function test_request_for_correction_on_other_employee_record_is_forbidden(): void
    {
        $user1 = $this->makeUser(Role::EMPLOYEE, ['email' => 'user1@hrms.com']);
        $user2 = $this->makeUser(Role::EMPLOYEE, ['email' => 'user22@hrms.com']);
        $employee1 = Employee::factory()->create(['user_id' => $user1->id]);
        $employee2 = Employee::factory()->create(['user_id' => $user2->id]);

        $this->travelTo($this->officeCheckInTime());
        $this->actingAs($user1)->post(route('attendance.checkin'))->assertRedirectToRoute('dashboard');
        $this->travelTo($this->officeCheckInTime()->addMinutes(5));
        $this->actingAs($user2)->post(route('attendance.checkin'))->assertRedirectToRoute('dashboard');
        $attendance1 = $employee1->attendances()->firstOrFail();
        $this->actingAs($user2)->from(route('attendance.index'))->post(route('attendance.corrections.store', $attendance1), [
            'reason' => 'Trying to change employee1 data here',
            'requested_check_in_time' => '09:05',
        ])->assertForbidden();

        $this->assertDatabaseEmpty('attendance_corrections');
    }

    public function test_correction_request_with_just_check_in_time_is_accepted(): void
    {
        $user = $this->makeUser(Role::EMPLOYEE);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        $this->travelTo($this->officeCheckInTime());
        $this->actingAs($user)->from(route('dashboard'))->post(route('attendance.checkin'))->assertRedirectToRoute('dashboard');

        $this->travelTo(now()->addDay());
        $attendance = $employee->attendances()->firstOrFail();
        $this->actingAs($user)->from(route('attendance.index'))->post(route('attendance.corrections.store', $attendance), [
            'reason' => 'Checked-in a bit late today.',
            'requested_check_in_time' => '10:15',
        ])->assertRedirectToRoute('attendance.index')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('attendance_corrections',
            ['attendance_id' => $attendance->id,
                'reason' => 'Checked-in a bit late today.',
                'status' => CorrectionStatus::Pending,
                'requested_check_in_time' => $attendance->work_date->toDateString().' '.'04:45:00']);
    }

    public function test_check_out_before_check_in_is_rejected(): void
    {
        $user = $this->makeUser(Role::EMPLOYEE);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        $this->travelTo($this->officeCheckInTime());
        $this->actingAs($user)->post(route('attendance.checkin'))->assertRedirectToRoute('dashboard');
        $this->travelTo($this->officeCheckOutTime());
        $this->actingAs($user)->post(route('attendance.checkout'))->assertRedirectToRoute('dashboard');
        $attendance = $employee->attendances()->firstOrFail();

        $this->travelTo(now()->addDay());
        $this->actingAs($user)->from(route('attendance.index'))->post(route('attendance.corrections.store', $attendance), [
            'reason' => 'Had a bit of overload to deal with',
            'requested_check_out_time' => '07:45',
        ])->assertSessionHasErrors('requested_check_out_time');
        $this->assertDatabaseEmpty('attendance_corrections');
    }
}
