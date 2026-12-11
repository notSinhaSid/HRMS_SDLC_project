<?php

namespace App\Http\Controllers\Attendance;

use App\Enums\CorrectionStatus;
use App\Exceptions\AlreadyCheckedOutException;
use App\Exceptions\NotCheckedInException;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Services\AttendanceService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Throwable;

class AttendanceController extends Controller
{
    public function __construct(private AttendanceService $attendanceService) {}

    public function index()
    {
        $attendances = Attendance::where('employee_id', Auth::user()->employee->id)
            ->withExists(['corrections as has_pending_request' => fn ($query) => $query->where('status', CorrectionStatus::Pending)])
            ->latest('work_date')->paginate(10);

        return view('attendances.index', compact('attendances'));
    }

    public function store()
    {
        $employee = Auth::user()->employee;
        try {
            $attendance = $this->attendanceService->checkIn($employee);
            $checkedInTime = $attendance->check_in_time->setTimezone('Asia/Kolkata')->format('h:i A');

            return redirect()->route('dashboard')
                ->with(['status' => __('messages.attendance.check_in_success', ['time' => $checkedInTime])]);
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['message' => __('messages.attendance.already_checked_in')]);
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['message' => __('messages.attendance.check_in_failed')]);
        }
    }

    public function update()
    {
        $employee = Auth::user()->employee;
        try {
            $attendance = $this->attendanceService->checkOut($employee);
            $checkedOutTime = $attendance->check_out_time->setTimezone('Asia/Kolkata')->format('h:i A');

            return redirect()->route('dashboard')->with(['status' => __('messages.attendance.check_out_success', ['time' => $checkedOutTime])]);
        } catch (NotCheckedInException) {
            return back()->withErrors(['message' => __('messages.attendance.not_checked_in')]);
        } catch (AlreadyCheckedOutException) {
            return back()->withErrors(['message' => __('messages.attendance.already_checked_out')]);
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['message' => __('messages.attendance.check_out_failed')]);
        }
    }
}
