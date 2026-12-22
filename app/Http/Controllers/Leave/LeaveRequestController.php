<?php

namespace App\Http\Controllers\Leave;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\StoreLeaveRequest;
use App\Models\LeaveType;
use App\Services\LeaveRequestService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LeaveRequestController extends Controller
{
    public function __construct(private LeaveRequestService $leaveRequestService) {}

    public function index(Request $request)
    {
        $ownLeaves = $request->user()->employee->leaveRequests()->with('leaveType')->latest()->paginate(10);

        return view('leaves.index', compact('ownLeaves'));
    }

    public function create()
    {
        $leaveTypes = LeaveType::all();

        return view('leaves.create', compact('leaveTypes'));
    }

    public function store(StoreLeaveRequest $request)
    {
        try {
            $this->leaveRequestService->apply($request->user()->employee, $request->validated());

            return redirect()->route('leave.applications.create')->with(['status' => __('messages.leave_requests.submit_success')]);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->withErrors(['message' => __('messages.leave_requests.submit_failure')]);
        }
    }
}
