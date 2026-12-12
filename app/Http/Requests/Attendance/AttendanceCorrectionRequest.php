<?php

namespace App\Http\Requests\Attendance;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AttendanceCorrectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $attendance = $this->route('attendance');
        $currentEmployee = $this->user()->employee;

        return $attendance->employee_id === $currentEmployee->id;
    }

    public function rules(): array
    {
        return [
            'requested_check_in_time' => ['required_without:requested_check_out_time', 'date_format:H:i', 'nullable'],
            'requested_check_out_time' => ['required_without:requested_check_in_time', 'date_format:H:i', 'nullable'],
            'reason' => ['required', 'string', 'max:100'],
        ];
    }

    private function toUtc(string $time): Carbon
    {
        $work_date = $this->route('attendance')->work_date;
        $timezone = config('attendance.office_timezone');

        return Carbon::parse($time.' '.$work_date->toDateString(), $timezone)->utc();
    }

    private array $utcTimes = [];

    public function passedValidation(): void
    {
        if ($this->filled('requested_check_in_time')) {
            $this->utcTimes['requested_check_in_time'] = $this->toUtc($this->input('requested_check_in_time'));

        }
        if ($this->filled('requested_check_out_time')) {
            $this->utcTimes['requested_check_out_time'] = $this->toUtc($this->input('requested_check_out_time'));

        }
    }

    public function correctionData(): array
    {
        return array_merge($this->validated(), $this->utcTimes);
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $checkIn =
                $this->filled('requested_check_in_time') ? $this->toUtc($this->input('requested_check_in_time')) : $this->route('attendance')->check_in_time;
                $checkOut =
                $this->filled('requested_check_out_time') ? $this->toUtc($this->input('requested_check_out_time')) : $this->route('attendance')->check_out_time;

                if ($checkOut && $checkOut->lte($checkIn)) {
                    $validator->errors()->add(
                        'requested_check_out_time', __('messages.attendance_corrections.request_check_out_before_check_in')
                    );
                }
            },
        ];
    }
}
