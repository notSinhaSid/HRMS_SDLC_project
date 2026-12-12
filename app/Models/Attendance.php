<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable('check_in_time', 'check_out_time')]
class Attendance extends Model
{
    use Auditable;

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'check_in_time' => 'datetime',
            'check_out_time' => 'datetime',
            'is_late' => 'boolean',
            'status' => AttendanceStatus::class,
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class);
    }
}
