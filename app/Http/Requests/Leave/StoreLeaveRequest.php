<?php

namespace App\Http\Requests\Leave;

use App\Enums\LeaveRequestStatus;
use App\Services\LeaveBalanceService;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'leave_type_id' => ['required', 'integer', Rule::exists('leave_types', 'id')],
            'start_date' => ['required', 'date', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date', 'date_format:Y-m-d'],
            'reason' => ['required', 'string', 'max:100'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $service = app(LeaveBalanceService::class);
                $startFY = $service->financialYear(Carbon::parse($this->input('start_date')));
                $endFY = $service->financialYear(Carbon::parse($this->input('end_date')));
                $nowFY = $service->financialYear(now(config('attendance.office_timezone')));
                if ($startFY !== $endFY || $startFY !== $nowFY) {
                    $validator->errors()
                        ->add('start_date', __('messages.leave_requests.leave_must_be_in_current_financial_year'));

                    return;
                }

                $employee = Auth::user()->employee;
                $startDate = Carbon::parse($this->input('start_date'), config('attendance.office_timezone'));
                $endDate = Carbon::parse($this->input('end_date'), config('attendance.office_timezone'));
                $overlaps = $employee->leaveRequests()
                    ->whereDate('start_date', '<=', $endDate->toDateString())
                    ->whereDate('end_date', '>=', $startDate->toDateString())
                    ->whereIn('status', [LeaveRequestStatus::Pending, LeaveRequestStatus::Approved])
                    ->exists();

                if ($overlaps) {
                    $validator->errors()->add('end_date', __('messages.leave_requests.date_overlap'));
                }
            },
        ];
    }
}
