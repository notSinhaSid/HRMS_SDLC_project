<?php

namespace App\Http\Requests\Attendance;

use App\Enums\CorrectionStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ReviewCorrectionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $correction = $this->route('correction');
        $owner = $correction->attendance->employee;
        $reviewer = Auth::user()->employee;
        if ($owner->id === $reviewer->id) {
            return false;
        }
        if ($this->user()->can('attendance.correction.view.all')) {
            return true;
        }
        if ($owner->department_id !== $reviewer->department_id || is_null($owner->department_id)) {
            return false;
        }

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([
                CorrectionStatus::Approved->value,
                CorrectionStatus::Rejected->value,
            ])],
        ];
    }
}
