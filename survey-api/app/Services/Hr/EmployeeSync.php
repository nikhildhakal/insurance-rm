<?php

namespace App\Services\Hr;

use App\Models\Designation;
use App\Models\District;
use App\Models\Employee;
use App\Models\Municipality;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps HR employee records in step with the `employee` role.
 *
 *  - Role gained   -> employee record created from the user's data (or restored / reactivated).
 *  - Role removed  -> employee record set inactive (kept for HR history).
 *  - User deleted  -> employee record set inactive; restored user -> active again.
 *
 * Records are never deleted here, and HR-entered fields are never overwritten:
 * user data is only copied when the employee record is first created.
 */
class EmployeeSync
{
    public const ROLE = 'employee';

    public const GUARD = 'sanctum';

    /** Fresh check against the database, not a possibly stale loaded relation. */
    public function hasEmployeeRole(User $user): bool
    {
        return $user->roles()
            ->where('name', self::ROLE)
            ->where('guard_name', self::GUARD)
            ->exists();
    }

    /**
     * Call after a user's roles were (re)assigned.
     *
     * @param  bool  $hadRole  whether the user had the employee role before the change
     */
    public function syncAfterRoleChange(User $user, bool $hadRole): ?Employee
    {
        $hasRole = $this->hasEmployeeRole($user);

        if ($hasRole) {
            // Reactivate only when the role was just (re)granted, so an HR decision
            // to mark someone inactive survives unrelated user edits.
            return $this->ensureEmployee($user, reactivate: ! $hadRole);
        }

        if ($hadRole) {
            $this->deactivate($user);
        }

        return null;
    }

    /** Create the employee record if missing; restore it if it was soft-deleted. */
    public function ensureEmployee(User $user, bool $reactivate = true): Employee
    {
        $employee = Employee::withTrashed()->find($user->id);

        if (! $employee) {
            return Employee::create(['id' => $user->id, 'is_active' => true] + $this->attributesFromUser($user));
        }

        if ($employee->trashed()) {
            $employee->restore();
        }

        if ($reactivate && ! $employee->is_active) {
            $employee->update(['is_active' => true]);
        }

        return $employee;
    }

    public function deactivate(User $user): void
    {
        Employee::whereKey($user->id)->where('is_active', true)->update(['is_active' => false]);
    }

    /** Employee fields that can be taken from the user, their profile and surveyor profile. */
    public function attributesFromUser(User $user): array
    {
        [$first, $last] = $this->splitName($user->name);
        $profile = $user->profile;
        $surveyor = $user->surveyorProfile;

        $attributes = [
            'first_name' => $first,
            'last_name' => $last,
            'email' => $user->email,
            'contact_no' => $this->limit($profile?->phone, 30),
            'branch_id' => $user->branch_id,
            'designation_id' => $this->matchDesignation($profile?->designation),
        ];

        // Surveyor profiles hold a structured address that maps onto the employee one.
        $districtId = $surveyor?->district_id;
        if ($districtId && District::whereKey($districtId)->exists()) {
            $localLevelId = $surveyor->municipality_id;
            $localLevelValid = $localLevelId
                && Municipality::whereKey($localLevelId)->where('district_id', $districtId)->exists();

            $attributes += [
                'province_id' => Schema::hasColumn('districts', 'province_id')
                    ? District::whereKey($districtId)->value('province_id')
                    : null,
                'district_id' => $districtId,
                'local_level_id' => $localLevelValid ? $localLevelId : null,
                'ward_no' => $this->limit($surveyor->ward_no, 20),
                'tole' => $this->limit($surveyor->street, 191),
            ];
        }

        return array_filter($attributes, fn ($value) => $value !== null && $value !== '');
    }

    /** "Ram Bahadur Shrestha" -> ["Ram", "Bahadur Shrestha"]. */
    private function splitName(?string $name): array
    {
        $parts = preg_split('/\s+/', trim((string) $name), 2);

        return [$parts[0] !== '' ? $parts[0] : 'Employee', $parts[1] ?? null];
    }

    /** Only link a designation when the free-text title names exactly one HR designation. */
    private function matchDesignation(?string $title): ?int
    {
        $title = trim((string) $title);
        if ($title === '') {
            return null;
        }

        $ids = Designation::whereRaw('LOWER(name) = ?', [mb_strtolower($title)])->limit(2)->pluck('id');

        return $ids->count() === 1 ? $ids->first() : null;
    }

    private function limit(?string $value, int $max): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, $max);
    }
}
