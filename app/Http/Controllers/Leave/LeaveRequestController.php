<?php

namespace App\Http\Controllers\Leave;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\StoreLeaveRequest;
use App\Services\LeaveRequestService;
use Illuminate\Support\Facades\Auth;

class LeaveRequestController extends Controller
{
    public function __construct(private LeaveRequestService $leaveRequestService) {}

    public function create() {
        return view();
    }
    
    public function store(StoreLeaveRequest $request)
    {
        try {
            $this->leaveRequestService->apply(Auth::user()->employee, $request->validated());

            return redirect()->route('dashboard')->with(['message' => __('messages.leave_requests.submit_success')]);
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->withErrors(['message' => __('messages.leave_requests.submit_failure')]);
        }
    }
}
