<?php

namespace App\Http\Requests\Hr;

use Illuminate\Foundation\Http\FormRequest;

/**
 * HR adds or corrects an attendance session by hand. employee_id and
 * attendance_date are only set on create; an existing row keeps its
 * employee and day, and only its times can be corrected.
 */
class SaveAttendanceRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage attendances');
    }

    public function rules(): array
    {
        $creating = $this->isMethod('post');

        return [
            'employee_id' => [$creating ? 'required' : 'prohibited', 'integer', 'exists:employees,id'],
            'attendance_date' => [$creating ? 'required' : 'prohibited', 'date_format:Y-m-d', 'before_or_equal:'.now(config('hr.attendance.timezone'))->toDateString()],
            'clock_in' => ['required', 'date_format:H:i'],
            'clock_out' => ['nullable', 'date_format:H:i'],
        ];
    }

    public function messages(): array
    {
        return ['attendance_date.before_or_equal' => 'Attendance cannot be added for a future date.'];
    }
}
