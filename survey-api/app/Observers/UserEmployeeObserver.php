<?php

namespace App\Observers;

use App\Models\User;
use App\Services\Hr\EmployeeSync;
use Illuminate\Support\Facades\Schema;

/**
 * Users are soft-deleted, which the employees foreign key does not see.
 * Mirror deletes and restores onto the employee record.
 */
class UserEmployeeObserver
{
    public function __construct(private EmployeeSync $sync) {}

    public function deleted(User $user): void
    {
        // A force delete removes the employee row through the foreign key cascade.
        if ($this->hrInstalled() && ! $user->isForceDeleting()) {
            $this->sync->deactivate($user);
        }
    }

    public function restored(User $user): void
    {
        if ($this->hrInstalled() && $this->sync->hasEmployeeRole($user)) {
            $this->sync->ensureEmployee($user, reactivate: true);
        }
    }

    /** Some feature tests build only the tables they need. */
    private function hrInstalled(): bool
    {
        return Schema::hasTable('employees');
    }
}
