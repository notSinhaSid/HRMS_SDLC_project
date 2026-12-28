<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permission extends Model
{
    public const EMPLOYEE_VIEW = 'employee.view';

    public const EMPLOYEE_CREATE = 'employee.create';

    public const EMPLOYEE_UPDATE = 'employee.update';

    public const EMPLOYEE_DELETE = 'employee.delete';

    public const DEPARTMENT_VIEW = 'department.view';

    public const DEPARTMENT_CREATE = 'department.create';

    public const DEPARTMENT_UPDATE = 'department.update';

    public const DESIGNATION_VIEW = 'designation.view';

    public const DESIGNATION_CREATE = 'designation.create';

    public const DESIGNATION_UPDATE = 'designation.update';

    public const ATTENDANCE_CORRECTION_VIEW = 'attendance.correction.view';

    public const ATTENDANCE_CORRECTION_UPDATE = 'attendance.correction.update';

    public const ATTENDANCE_VIEW_ALL_REQUEST = 'attendance.correction.view.all';

    public const LEAVE_REQUEST_VIEW = 'leave.request.view';

    public const LEAVE_REQUEST_VIEW_ALL = 'leave.request.view.all';

    public const LEAVE_REQUEST_CREATE = 'leave.request.apply';

    public const LEAVE_REQUEST_REVIEW = 'leave.request.review';

    public const LEAVE_REQUEST_CANCEL = 'leave.request.cancel';

    public static function employee(): array
    {
        return [
            self::EMPLOYEE_VIEW,
            self::EMPLOYEE_CREATE,
            self::EMPLOYEE_UPDATE,
            self::EMPLOYEE_DELETE,
        ];
    }

    public static function department(): array
    {
        return [
            self::DEPARTMENT_VIEW,
            self::DEPARTMENT_CREATE,
            self::DEPARTMENT_UPDATE,
        ];
    }

    public static function designation(): array
    {
        return [
            self::DESIGNATION_VIEW,
            self::DESIGNATION_CREATE,
            self::DESIGNATION_UPDATE,
        ];
    }

    public static function attendanceCorrection(): array
    {
        return [
            self::ATTENDANCE_CORRECTION_VIEW,
            self::ATTENDANCE_VIEW_ALL_REQUEST,
            self::ATTENDANCE_CORRECTION_UPDATE,
        ];
    }

    public static function leaveRequest(): array
    {
        return [
            self::LEAVE_REQUEST_VIEW,
            self::LEAVE_REQUEST_VIEW_ALL,
            self::LEAVE_REQUEST_CREATE,
            self::LEAVE_REQUEST_REVIEW,
            self::LEAVE_REQUEST_CANCEL,
        ];
    }

    public static function slugs(): array
    {
        return [
            ...self::employee(),
            ...self::department(),
            ...self::designation(),
            ...self::attendanceCorrection(),
            ...self::leaveRequest(),
        ];
    }

    protected $fillable = ['name'];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withTimestamps();
    }
}
