<?php

namespace App\Http\Requests\Hr;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Check-in or check-out by the signed-in employee: browser GPS position and a
 * camera photo are required on both sides.
 */
class ClockAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('clock attendance');
    }

    public function rules(): array
    {
        return [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('hr.attendance.photo_max_kb')],
        ];
    }

    public function messages(): array
    {
        return [
            'latitude.required' => 'Your location is required. Allow location access and try again.',
            'longitude.required' => 'Your location is required. Allow location access and try again.',
            'photo.required' => 'Take a photo before submitting.',
        ];
    }

    /** @return array{latitude: float, longitude: float} */
    public function location(): array
    {
        return [
            'latitude' => round((float) $this->input('latitude'), 7),
            'longitude' => round((float) $this->input('longitude'), 7),
        ];
    }
}
