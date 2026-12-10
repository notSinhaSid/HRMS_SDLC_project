<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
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

    private function createAttendance(Employee $employee, string $checkIn, ?string $checkOut): Attendance
    {
        $attendance = $employee->attendances()->make([
            'check_in_time' => $checkIn,
            'check_out_time' => $checkOut,
        ]);
        $attendance->forceFill([
            'work_date' => Carbon::parse($checkIn, 'UTC')->timezone(config('attendance.office_timezone'))->toDateString(),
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

}
