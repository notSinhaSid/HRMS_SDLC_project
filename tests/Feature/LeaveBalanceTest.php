<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\LeaveBalance;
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

    public function test_financial_year_boundaries_starts_from_1st_april(): void {
        $service = new LeaveBalanceService();
        $this->assertSame(2026, $service->financialYear(Carbon::create(2027,3,31)));
        $this->assertSame(2027, $service->financialYear(Carbon::create(2027,4,1)));
        $this->assertSame(2026, $service->financialYear(Carbon::create(2027,1,1)));
        $this->assertSame(2026, $service->financialYear(Carbon::create(2026,12,31)));
    }
}
