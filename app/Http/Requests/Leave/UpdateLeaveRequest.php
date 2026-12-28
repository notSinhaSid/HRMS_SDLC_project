<?php

namespace App\Http\Requests\Leave;

use App\Enums\LeaveRequestStatus;
use App\Models\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UpdateLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        $leaveRequest = $this->route('leaveRequest');
        $owner = $leaveRequest->employee;
        $reviewer = Auth::user()->employee;
        if ($owner->id === $reviewer->id) {
            return false;
        }
        if ($this->user()->can(Permission::LEAVE_REQUEST_VIEW_ALL)) {
            return true;
        }
        if ($owner->department_id !== $reviewer->department_id || is_null($owner->department_id)) {
            return false;
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([
                LeaveRequestStatus::Approved->value,
                LeaveRequestStatus::Rejected->value,
            ])],
        ];
    }
}
