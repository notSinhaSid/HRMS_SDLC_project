<?php

namespace App\Http\Requests\Attendance;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AttendanceCorrectionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $attendance = $this->route('attendance');
        $currentEmployee = $this->user()->employee;

        return $attendance->employee_id === $currentEmployee->id;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'requested_check_in_time' => ['required_without:requested_cbeck_out_time', 'date', 'nullable'],
            'requested_check_out_time' => ['required_without:requested_check_in_time', 'date', 'nullable'],
            'reason' => ['required', 'string', 'max:100'],
        ];
    }
}
