<?php

namespace App\Http\Controllers\Attendance;

use App\Enums\CorrectionStatus;
use App\Exceptions\RequestAlreadyReviewedException;
use App\Exceptions\RequestPendingFoundException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\AttendanceCorrectionRequest;
use App\Http\Requests\Attendance\ReviewCorrectionRequest;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Services\AttendanceCorrectionService;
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

    public function edit(string $id)
    {
        //
    }

    public function update(ReviewCorrectionRequest $request, AttendanceCorrection $correction)
    {
        try {
            $correctionStatus = $this->attendanceCorrectionService->update($correction, CorrectionStatus::from($request->validated(['status'])), $request->user());
            if ($correctionStatus->status === CorrectionStatus::Approved) {
                return redirect()->route('attendance.corrections.index')
                    ->with(['status' => __('messages.attendance_corrections.request_approved')]);
            }

            return redirect()->route('attendance.corrections.index')
                ->with(['message' => __('messages.attendance_corrections.request_rejected')]);
        } catch (RequestAlreadyReviewedException) {
            return redirect()->route('attendance.corrections.index')
                ->withErrors(['message' => __('messages.attendance_corrections.request_already_reviewed')]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['message' => __('messages.attendance_corrections.request_resolve_failure')]);
        }
    }

    public function destroy(string $id)
    {
        //
    }
}
