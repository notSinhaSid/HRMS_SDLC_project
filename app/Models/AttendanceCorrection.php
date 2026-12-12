<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Enums\CorrectionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable('requested_check_in_time', 'requested_check_out_time', 'reason')]
class AttendanceCorrection extends Model
{
    use Auditable;

    protected function casts(): array
    {
        return [
            'requested_check_in_time' => 'datetime',
            'requested_check_out_time' => 'datetime',
            'reviewed_at' => 'datetime',
            'status' => CorrectionStatus::class,
        ];
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
