<?php

namespace App\Services\Hr;

use App\Http\Resources\Hr\AttendanceResource;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\IpSetting;
use App\Models\OfficeShift;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Check-in / check-out for an employee.
 *
 * Each check-in opens a session row; check-out closes it. Times are wall-clock
 * times in config('hr.attendance.timezone') and are compared with the
 * employee's office shift for that weekday:
 *  - time_late      first check-in of the day after the shift start
 *  - total_rest     gap since the previous check-out the same day
 *  - total_work     length of this session
 *  - early_leaving  check-out before the shift end
 *  - overtime       day's work beyond the shift length (added on the session that crosses it)
 */
class AttendanceService
{
    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone());
    }

    public function timezone(): string
    {
        return config('hr.attendance.timezone', 'UTC');
    }

    /** Sessions on one date, oldest first. */
    public function sessionsOn(Employee $employee, string $date): Collection
    {
        return Attendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('attendance_date', $date)
            ->orderBy('clock_in')->orderBy('id')
            ->get();
    }

    /**
     * Shift start and end for a date, or null on an off day / no shift.
     *
     * @return array{in: CarbonImmutable, out: CarbonImmutable}|null
     */
    public function shiftFor(Employee $employee, CarbonImmutable $date): ?array
    {
        $shift = $employee->officeShift ?? OfficeShift::query()->where('is_default', true)->first();
        $day = strtolower($date->englishDayOfWeek);
        $in = $shift?->{"{$day}_in"};
        $out = $shift?->{"{$day}_out"};
        if (! $in || ! $out) {
            return null;
        }

        $start = $this->at($date->toDateString(), $in);
        $end = $this->at($date->toDateString(), $out);
        if ($end->lte($start)) {
            $end = $end->addDay(); // shift runs past midnight
        }

        return ['in' => $start, 'out' => $end];
    }

    /** Whether this employee must check in from an office IP, and whether $ip is one. */
    public function ipAllowed(Employee $employee, ?string $ip): bool
    {
        return ! $this->requiresOfficeIp($employee) || IpSetting::allows($ip);
    }

    public function requiresOfficeIp(Employee $employee): bool
    {
        return strcasecmp((string) $employee->attendance_type, config('hr.attendance.ip_restricted_type')) === 0;
    }

    public function clockIn(Employee $employee, array $location, UploadedFile $photo, ?string $ip): Attendance
    {
        $this->guardIp($employee, $ip);

        return DB::transaction(function () use ($employee, $location, $photo, $ip) {
            $this->lockEmployee($employee);

            $now = $this->now();
            $today = $now->toDateString();
            if ($this->sessionsOn($employee, $today)->contains(fn (Attendance $a) => $a->clock_in_out)) {
                throw ValidationException::withMessages(['attendance' => 'You are already checked in.']);
            }

            $attendance = Attendance::create([
                'employee_id' => $employee->id,
                'attendance_date' => $today,
                'clock_in' => $now->format('H:i:s'),
                'clock_in_ip' => $ip,
                'clock_in_latitude' => $location['latitude'],
                'clock_in_longitude' => $location['longitude'],
                'clock_in_photo' => $this->storePhoto($photo, $employee, $now, 'in'),
                'attendance_status' => Attendance::STATUS_PRESENT,
            ]);
            $this->recalculateDay($employee, $today);

            return $attendance->fresh();
        });
    }

    public function clockOut(Employee $employee, array $location, UploadedFile $photo, ?string $ip): Attendance
    {
        $this->guardIp($employee, $ip);

        return DB::transaction(function () use ($employee, $location, $photo, $ip) {
            $this->lockEmployee($employee);

            $now = $this->now();
            $today = $now->toDateString();
            $open = $this->sessionsOn($employee, $today)->first(fn (Attendance $a) => $a->clock_in_out);
            if (! $open) {
                throw ValidationException::withMessages(['attendance' => 'You are not checked in.']);
            }

            $open->update([
                'clock_out' => $now->format('H:i:s'),
                'clock_out_ip' => $ip,
                'clock_out_latitude' => $location['latitude'],
                'clock_out_longitude' => $location['longitude'],
                'clock_out_photo' => $this->storePhoto($photo, $employee, $now, 'out'),
            ]);
            $this->recalculateDay($employee, $today);

            return $open->fresh();
        });
    }

    /**
     * HR adds a session by hand (no photo or location). $data: attendance_date,
     * clock_in, optional clock_out ("H:i"). $editor is recorded as edited_by.
     */
    public function createManual(Employee $employee, array $data, int $editor): Attendance
    {
        return DB::transaction(function () use ($employee, $data, $editor) {
            $this->lockEmployee($employee);
            $this->assertFits($employee, $data);

            $attendance = Attendance::create([
                'employee_id' => $employee->id,
                'attendance_date' => $data['attendance_date'],
                'clock_in' => $this->seconds($data['clock_in']),
                'clock_out' => $this->seconds($data['clock_out'] ?? null),
                'attendance_status' => Attendance::STATUS_PRESENT,
                'edited_by' => $editor,
            ]);
            $this->recalculateDay($employee, $data['attendance_date']);

            return $attendance->fresh();
        });
    }

    /** HR corrects a session's times; its day, photos and locations are kept. */
    public function updateManual(Attendance $attendance, array $data, int $editor): Attendance
    {
        $employee = $attendance->employee;
        $date = $attendance->attendance_date->toDateString();
        $data = ['attendance_date' => $date] + $data;

        return DB::transaction(function () use ($attendance, $employee, $data, $date, $editor) {
            $this->lockEmployee($employee);
            $this->assertFits($employee, $data, $attendance);

            $attendance->update([
                'clock_in' => $this->seconds($data['clock_in']),
                'clock_out' => $this->seconds($data['clock_out'] ?? null),
                'edited_by' => $editor,
            ]);
            $this->recalculateDay($employee, $date);

            return $attendance->fresh();
        });
    }

    /**
     * Soft deletes a session: the row and its times, locations and IPs stay for
     * audit, but the photo files are removed. The rest of the day is recalculated.
     */
    public function delete(Attendance $attendance, int $editor): void
    {
        $employee = $attendance->employee;
        $date = $attendance->attendance_date->toDateString();
        $photos = array_filter([$attendance->clock_in_photo, $attendance->clock_out_photo]);

        DB::transaction(function () use ($attendance, $employee, $date, $editor) {
            $this->lockEmployee($employee);
            $attendance->forceFill(['clock_in_photo' => null, 'clock_out_photo' => null, 'edited_by' => $editor])->save();
            $attendance->delete();
            $this->recalculateDay($employee, $date);
        });

        if ($photos) {
            Storage::disk('public')->delete($photos);
        }
    }

    /**
     * Recomputes every derived column for one employee-day from the stored
     * clock times, so check-ins and manual edits always agree.
     */
    public function recalculateDay(Employee $employee, string $date): void
    {
        $sessions = $this->sessionsOn($employee, $date);
        $shift = $this->shiftFor($employee, CarbonImmutable::parse($date, $this->timezone()));
        $duty = $shift ? $this->minutesBetween($shift['in'], $shift['out']) : null;

        $previousOut = null;
        $dayWorked = 0;
        $overtimeSoFar = 0;
        foreach ($sessions->values() as $i => $session) {
            $in = $this->at($date, $session->clock_in);
            $out = $session->clock_out ? $this->at($date, $session->clock_out) : null;
            $worked = $out ? $this->minutesBetween($in, $out) : 0;
            $dayWorked += $worked;
            $overtime = ($out && $duty !== null) ? max(0, $dayWorked - $duty - $overtimeSoFar) : 0;
            $overtimeSoFar += $overtime;

            $session->update([
                'clock_in_out' => $out === null,
                'time_late' => $this->hhmm($i === 0 && $shift && $in->gt($shift['in']) ? $this->minutesBetween($shift['in'], $in) : 0),
                'total_rest' => $this->hhmm($previousOut ? $this->minutesBetween($previousOut, $in) : 0),
                'total_work' => $this->hhmm($worked),
                'early_leaving' => $this->hhmm($out && $shift && $out->lt($shift['out']) ? $this->minutesBetween($out, $shift['out']) : 0),
                'overtime' => $this->hhmm($overtime),
            ]);

            $previousOut = $out ?? $previousOut;
        }
    }

    /**
     * A manual session must end after it starts, must not overlap another
     * session that day, and a day may have only one open (no check-out) session.
     */
    private function assertFits(Employee $employee, array $data, ?Attendance $ignore = null): void
    {
        $in = $this->seconds($data['clock_in']);
        $out = $this->seconds($data['clock_out'] ?? null);
        if ($out !== null && $out <= $in) {
            throw ValidationException::withMessages(['clock_out' => 'Check-out must be after check-in.']);
        }

        $others = $this->sessionsOn($employee, $data['attendance_date'])
            ->reject(fn (Attendance $a) => $ignore && $a->is($ignore));

        if ($out === null && $others->contains(fn (Attendance $a) => $a->clock_out === null)) {
            throw ValidationException::withMessages(['clock_out' => 'Another session that day has no check-out yet. Add a check-out time.']);
        }

        $end = $out ?? '23:59:59';
        $overlap = $others->first(fn (Attendance $a) => $in < ($a->clock_out ?? '23:59:59') && $a->clock_in < $end);
        if ($overlap) {
            throw ValidationException::withMessages(['clock_in' => sprintf(
                'Overlaps the session %s – %s on that day.',
                AttendanceResource::hm($overlap->clock_in),
                AttendanceResource::hm($overlap->clock_out) ?? 'open',
            )]);
        }
    }

    private function lockEmployee(Employee $employee): void
    {
        Employee::query()->whereKey($employee->id)->lockForUpdate()->first();
    }

    /** "H:i" or "H:i:s" → "H:i:s"; null stays null. */
    private function seconds(?string $time): ?string
    {
        return $time === null || $time === '' ? null : (strlen($time) === 5 ? "{$time}:00" : $time);
    }

    /** Today's sessions and whether the employee is checked in (attendance page and employee dashboard). */
    public function todaySummary(Employee $employee): array
    {
        $now = $this->now();
        $sessions = $this->sessionsOn($employee, $now->toDateString());
        $shift = $this->shiftFor($employee->loadMissing('officeShift'), $now);
        $closed = $sessions->reject(fn (Attendance $a) => $a->clock_in_out);

        return [
            'date' => $now->toDateString(),
            'server_time' => $now->format('H:i:s'),
            'timezone' => $this->timezone(),
            'shift' => $shift ? ['in' => $shift['in']->format('H:i'), 'out' => $shift['out']->format('H:i')] : null,
            'is_clocked_in' => $sessions->contains(fn (Attendance $a) => $a->clock_in_out),
            'first_clock_in' => AttendanceResource::hm($sessions->first()?->clock_in),
            'last_clock_out' => AttendanceResource::hm($closed->last()?->clock_out),
            'total_work' => $this->totalWork($sessions),
            'requires_office_ip' => $this->requiresOfficeIp($employee),
            'sessions' => AttendanceResource::collection($sessions)->resolve(),
        ];
    }

    /** Total "HH:MM" of a set of sessions' work. */
    public function totalWork(Collection $sessions): string
    {
        return $this->hhmm($sessions->sum(fn (Attendance $a) => $this->minutes($a->total_work)));
    }

    private function guardIp(Employee $employee, ?string $ip): void
    {
        if (! $this->ipAllowed($employee, $ip)) {
            throw ValidationException::withMessages(['attendance' => 'Check in/out is only allowed from an office network.']);
        }
    }

    private function storePhoto(UploadedFile $photo, Employee $employee, CarbonImmutable $at, string $side): string
    {
        $extension = $photo->guessExtension() ?: 'jpg';
        $name = sprintf('%s_%s_%s.%s', $at->format('Y-m-d_His'), $side, bin2hex(random_bytes(4)), $extension);

        return $photo->storeAs("attendance/{$employee->id}/{$at->format('Y-m')}", $name, 'public');
    }

    private function at(string $date, string $time): CarbonImmutable
    {
        return CarbonImmutable::parse("{$date} {$time}", $this->timezone());
    }

    private function minutesBetween(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return max(0, intdiv($to->getTimestamp() - $from->getTimestamp(), 60));
    }

    private function minutes(?string $hhmm): int
    {
        if (! $hhmm || ! str_contains($hhmm, ':')) {
            return 0;
        }
        [$h, $m] = array_map('intval', explode(':', $hhmm));

        return $h * 60 + $m;
    }

    private function hhmm(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
