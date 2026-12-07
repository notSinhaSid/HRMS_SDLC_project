<?php

namespace App\Http\Controllers\Attendance;

use App\Enums\CorrectionStatus;
use App\Exceptions\RequestPendingFoundException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\AttendanceCorrectionRequest;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Services\AttendanceCorrectionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AttendanceCorrectionController extends Controller
{
    public function __construct(private AttendanceCorrectionService $attendanceCorrectionService) {}

    public function index()
    {
        $canViewAll = Auth::user()->can('attendance.correction.view.all');
        $reviewer = Auth::user()->employee;
        if (! $canViewAll && $reviewer->department_id === null) {
            $corrections = collect();

            return view('attendances.corrections.index', compact('corrections'));
        }
        $corrections = AttendanceCorrection::where('status', CorrectionStatus::Pending)
            ->whereHas('attendance.employee', fn ($q) => $q
                ->when(! $canViewAll, fn ($q) => $q->where('department_id', $reviewer->department_id))
                ->where('id', '!=', $reviewer->id))
            ->with('attendance.employee.user')->latest()->get();

        return view('attendances.corrections.index', compact('corrections'));
    }

    public function create()
    {
        //
    }

    public function store(AttendanceCorrectionRequest $request, Attendance $attendance)
    {
        try {
            $this->attendanceCorrectionService->store($attendance, $request->validated());

            return redirect()->route('dashboard')->with(['status' => __('messages.attendance_corrections.request_submit_success')]);
        } catch (RequestPendingFoundException) {
            return back()->withInput()->withErrors(['message' => __('messages.attendance_corrections.request_pending_found')]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->withErrors(['message' => __('messages.attendance_corrections.request_submit_failed')]);
        }
    }

    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
