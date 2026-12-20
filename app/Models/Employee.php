<?php

namespace App\Models;

use App\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

class Employee extends Model
{
    use Auditable, HasFactory;

    protected array $auditSkipOnly = ['employee_code'];

    protected $fillable = [
        'department_id',
        'designation_id',
        'phone',
        'address',
        'gender',
        'date_of_birth',
        'date_of_joining',
        'date_of_leaving',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'date_of_joining' => 'date',
            'date_of_leaving' => 'date',
            'date_of_birth' => 'date',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaveBalances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereHas('user', fn ($q) => $q->where('status', 'active'));
    }
}
