<?php

namespace App\Http\Resources\Hr;

use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Attendance
 */
class AttendanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'attendance_date' => $this->attendance_date?->toDateString(),
            'clock_in' => self::hm($this->clock_in),
            'clock_in_latitude' => $this->clock_in_latitude,
            'clock_in_longitude' => $this->clock_in_longitude,
            'clock_in_photo_url' => $this->clock_in_photo_url,
            'clock_out' => self::hm($this->clock_out),
            'clock_out_latitude' => $this->clock_out_latitude,
            'clock_out_longitude' => $this->clock_out_longitude,
            'clock_out_photo_url' => $this->clock_out_photo_url,
            'is_open' => $this->clock_in_out,
            'time_late' => $this->time_late,
            'early_leaving' => $this->early_leaving,
            'overtime' => $this->overtime,
            'total_work' => $this->total_work,
            'total_rest' => $this->total_rest,
            'attendance_status' => $this->attendance_status,
            'edited_by' => $this->whenLoaded('editor', fn () => $this->editor?->name),
        ];
    }

    /** "HH:MM:SS" → "HH:MM". */
    public static function hm(?string $time): ?string
    {
        return $time ? substr($time, 0, 5) : null;
    }
}
