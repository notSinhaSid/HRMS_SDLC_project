<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Role;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Override;
use Tests\Concerns\CreateUsers;
use Tests\TestCase;

class AttendanceCorrectionReviewTest extends TestCase
{
    use RefreshDatabase, CreateUsers;

    public function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function attendanceGenerator() {

    }

    public static function attendanceReviewRequestGenerator() {

    }

    public function test_hr_get_200_on_attendance_correction_review_index_but_employee_gets_403(): void{
        $hr = $this->makeUser(Role::HR);
        $user = $this->makeUser(Role::EMPLOYEE);
        Employee::factory()->create(['user_id' => $hr->id]);
        Employee::factory()->create(['user_id' => $user->id]);
        $this->actingAs($hr)->get(route('attendance.corrections.index'))->assertOk();
        $this->actingAs($user)->get(route('attendance.corrections.index'))->assertForbidden();
    }
}
