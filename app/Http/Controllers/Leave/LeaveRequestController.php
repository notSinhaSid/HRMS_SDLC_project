<?php

namespace App\Http\Controllers\Leave;

use App\Enums\LeaveRequestStatus;
use App\Exceptions\InsufficientLeaveBalanceException;
use App\Exceptions\LeaveRequestAlreadyReviewedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\StoreLeaveRequest;
use App\Http\Requests\Leave\UpdateLeaveRequest;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\LeaveRequestReviewService;
use App\Services\LeaveRequestService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LeaveRequestController extends Controller
{
    public function __construct(private LeaveRequestService $leaveRequestService, private LeaveRequestReviewService $leaveRequestReviewService) {}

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

            return redirect()->route('leave.applications.index')->with(['status' => __('messages.leave_requests.submit_success')]);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->withErrors(['message' => __('messages.leave_requests.submit_failure')]);
        }
    }

    public function update(UpdateLeaveRequest $request, LeaveRequest $leaveRequest)
    {
        try {
            $this->leaveRequestReviewService->requestReview($leaveRequest, LeaveRequestStatus::from($request->validated('status')), Auth::user());

            return redirect()->route('leave.applications.index')->with(['status' => __('messages.leave_requests.review_success')]);
        } catch (LeaveRequestAlreadyReviewedException) {
            return back()->withInput()->withErrors(['message' => __('messages.leave_requests.already_resolved')]);
        } catch (InsufficientLeaveBalanceException) {
            return back()->withInput()
                ->withErrors(['message' => __('messages.leave_requests.insufficient_balance_for_review', ['name' => $leaveRequest->leaveType->name])]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->withErrors(['message' => __('messages.leave_requests.review_failure')]);
        }
    }
}
