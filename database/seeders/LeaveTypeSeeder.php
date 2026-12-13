<?php

namespace Database\Seeders;

use App\Models\LeaveType;
use Illuminate\Database\Seeder;

class LeaveTypeSeeder extends Seeder
{
    public function run(): void
    {
        $leaveMap = [
            ['name' => 'Casual', 'yearly_allowance' => 12],
            ['name' => 'Sick', 'yearly_allowance' => 10],
            ['name' => 'Earned', 'yearly_allowance' => 15],
        ];

        foreach ($leaveMap as $leave) {
            LeaveType::firstOrCreate(
                ['name' => $leave['name']],
                ['yearly_allowance' => $leave['yearly_allowance']],
            );
        }
    }
}
