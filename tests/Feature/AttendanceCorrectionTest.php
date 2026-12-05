<?php

namespace Tests\Feature;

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

        $this->actingAs($user)->post(route('attendance.corrections.store', $attendance), [
            'reason' => 'Had a bit of overload to deal with',
            'requested_check_out_time' => $this->officeCheckOutTime()->addMinutes(45)->toDateTimeString(),
        ])->assertSessionHasNoErrors()->assertRedirectToRoute('dashboard');
        $this->assertDatabaseHas('attendance_corrections', ['attendance_id' => $attendance->id, 'status' => 'pending']);
        $this->assertSame($checkOutTime, $attendance->fresh()->check_out_time->toDateTimeString());

    }
}
