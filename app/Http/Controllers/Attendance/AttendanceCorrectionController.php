<?php

namespace App\Http\Controllers\Attendance;

use App\Exceptions\RequestPendingFoundException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\AttendanceCorrectionRequest;
use App\Models\Attendance;
use App\Services\AttendanceCorrectionService;
use Illuminate\Http\Request;

class AttendanceCorrectionController extends Controller
{
    public function __construct(private AttendanceCorrectionService $attendanceCorrectionService) {}

    public function index()
    {
        //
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
