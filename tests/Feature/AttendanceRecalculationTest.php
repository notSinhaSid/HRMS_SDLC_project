<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Services\AttendanceService;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AttendanceRecalculationTest extends TestCase
{
    public static function boundaryCases(): array
    {
        return [
            'exactly 09:15' => ['09:15:00', '18:00:00', false, AttendanceStatus::Present, 525],
            '09:15:01' => ['09:15:01', '18:00:00', true, AttendanceStatus::Present, 524],
            'check-in exactly 13:00' => ['13:00:00', '18:00:00', true, AttendanceStatus::HalfDay, 300],
            'check-out exactly 13:00' => ['09:00:00', '13:00:00', false, AttendanceStatus::Present, 240],
            'check-out at 12:59' => ['09:00:00', '12:59:59', false, AttendanceStatus::HalfDay, 239],
            'no check-out' => ['09:00:00', null, false, AttendanceStatus::Present, null],
        ];
    }

    #[DataProvider('boundaryCases')]
    public function test_recalculation_boundaries(string $checkIn, ?string $checkOut, bool $isLate, AttendanceStatus $status, ?int $workedMinutes): void
    {
        $timezone = config('attendance.office_timezone');
        $date = '2026-12-01';

        $in = Carbon::parse("$date $checkIn", $timezone)->utc();
        $out = $checkOut ? Carbon::parse("$date $checkOut", $timezone)->utc() : null;

        $result = app(AttendanceService::class)->attendanceReCalculation($in, $out);
        $this->assertSame($isLate, $result['is_late']);
        $this->assertSame($status, $result['status']);
        $this->assertSame($workedMinutes, $result['worked_minutes']);
    }
}
