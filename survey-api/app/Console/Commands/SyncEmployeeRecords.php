<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\User;
use App\Services\Hr\EmployeeSync;
use Illuminate\Console\Command;

/**
 * One-off / repair sync between users and HR employee records:
 *  - users with the employee role but no employee record get one (copied from user data)
 *  - active employee records whose user is deleted are set inactive
 */
class SyncEmployeeRecords extends Command
{
    protected $signature = 'hr:sync-employees {--dry-run : List what would change without saving}';

    protected $description = 'Create missing employee records for users with the employee role and deactivate records of deleted users';

    public function handle(EmployeeSync $sync): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $missing = User::query()
            ->setEagerLoads([])
            ->whereHas('roles', fn ($q) => $q->where('name', EmployeeSync::ROLE)->where('guard_name', EmployeeSync::GUARD))
            ->whereNotIn('id', Employee::withTrashed()->select('id'))
            ->orderBy('id')
            ->get();

        $orphaned = Employee::query()
            ->where('is_active', true)
            ->whereIn('id', User::onlyTrashed()->select('id'))
            ->orderBy('id')
            ->get(['id', 'first_name', 'last_name']);

        foreach ($missing as $user) {
            $this->line(sprintf('%s employee record for user #%d %s <%s>',
                $dryRun ? 'Would create' : 'Creating', $user->id, $user->name, $user->email));
            if (! $dryRun) {
                $sync->ensureEmployee($user);
            }
        }

        foreach ($orphaned as $employee) {
            $this->line(sprintf('%s employee #%d %s (user deleted)',
                $dryRun ? 'Would deactivate' : 'Deactivating', $employee->id, $employee->full_name));
            if (! $dryRun) {
                Employee::whereKey($employee->id)->update(['is_active' => false]);
            }
        }

        $this->info(sprintf('%s: %d created, %d deactivated.',
            $dryRun ? 'Dry run' : 'Done', $missing->count(), $orphaned->count()));

        return self::SUCCESS;
    }
}
