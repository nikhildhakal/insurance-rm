<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Single source of truth for permissions and their default role grants.
 *
 *   php artisan db:seed --class=PermissionSeeder
 *       Creates missing permissions, tops up default role grants.
 *       Never deletes anything.
 */
class PermissionSeeder extends Seeder
{
    private const GUARD = 'sanctum';

    private const PERMISSIONS = [
        // Roles / users
        'view role', 'create role', 'edit role', 'delete role',
        'view user', 'create user', 'edit user', 'delete user', 'reset password',
        // Claims
        'view claim', 'create claim', 'edit claim', 'withdraw claim', 'export claim',
        'attach-policy claim', 'view-settled claim', 'view-status claim', 'view claim note',
        'request clients documents',
        'view claim comment', 'create claim comment', 'edit claim comment', 'delete claim comment',
        // Surveyors
        'view surveyor', 'create surveyor', 'assign surveyor', 'edit surveyor', 'delete surveyor',
        'add surveyor', 'export surveyor',
        'view in-house surveyor', 'create in-house surveyor', 'assign in-house surveyor',
        'edit in-house surveyor', 'delete in-house surveyor', 'in-house',
        // Reports
        'view report', 'create report', 'edit report', 'check report', 'delete report', 'approve report',
        'current claim report', 'proceed claim report',
        // Finance / approved reports
        'view discharge voucher', 'download discharge voucher', 'upload discharge voucher',
        'view approved reports', 'forward to finance', 'view signed dv', 'view forwarded cases', 'upload receipt',
        // Surveyor sidebar
        'view general claims', 'view no claims', 'view submitted reports', 'view surveyor profile',
        'view auto plus', 'view knock for knock',
        // Misc
        'backup database', 'view market search',
        // Document categories / documents / DMS
        'view document category', 'create document category', 'edit document category', 'delete document category',
        'view_all document', 'audit_trial document', 'view document', 'create document', 'edit document',
        'view_archived document', 'view_deleted document', 'comment document', 'share document', 'sign document', 'archive document', 'delete document',
        'view_all document workflow', 'view document workflow', 'create document workflow',
        'edit document workflow', 'delete document workflow', 'manage document workflow',
        'view_all file request', 'view file request', 'create file request', 'edit file request', 'delete file request',
        // Settings
        'manage site settings', 'manage underwriting settings', 'manage lookup types',
        'view department lookup settings', 'add department setting', 'edit department setting', 'delete department setting',
        'manage branch sum insured limits',
        // Accounting
        'assign accountant',
        'view accounting', 'create accounting', 'edit accounting', 'delete accounting',
        'view bank reconciliation', 'manage bank reconciliation', 'close bank reconciliation',
        // Dashboard
        'view dashboard', 'view surveyor dashboard',
        // Medical data
        'view medical data', 'create medical data', 'delete medical data',
        // Clients
        'create client', 'edit client', 'delete client', 'view client kyc', 'manage client kyc',
        'view client follow-up', 'create client follow-up', 'edit client follow-up', 'delete client follow-up',
        // Workshops / ratings
        'view workshop', 'manage workshop', 'manage surveyor rating',
        // Agents
        'view agent', 'create agent', 'edit agent', 'delete agent',
        // Reinsurance / products / policy
        'view reinsurance', 'manage reinsurance', 'view product', 'manage product',
        'view policy', 'manage policy',
        // Fraud / deputation / pan / logs / registration
        'view fraud reports', 'manage blacklist',
        'view deputation', 'create deputation',
        'search pan', 'view logs', 'approve registration',
        'policy approval',
        // Portfolio Management System (one per submenu)
        'view pms stocks of the day',
        'view pms vpoc analysis',
        'view pms admin trading',
        'view pms backtest trend',
        'view pms price volume short',
        'view pms recurring high low history',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => self::GUARD]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->assignRoles();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->command?->info('Permissions seeded: ' . count(self::PERMISSIONS));
    }

    private function assignRoles(): void
    {
        $all = self::PERMISSIONS;
        $reportPerms = ['view report', 'create report', 'edit report', 'check report', 'delete report', 'current claim report', 'proceed claim report'];

        $branchExcluded = [
            'delete surveyor', 'view general claims', 'view no claims', 'view submitted reports',
            'view surveyor profile', 'view auto plus', 'view knock for knock', 'manage branch sum insured limits',
        ];
        $branch = array_values(array_filter($all, function ($p) use ($branchExcluded) {
            foreach (['user', 'surveyor', 'role', 'database'] as $word) {
                if (str_contains($p, $word)) {
                    return false;
                }
            }
            return !str_starts_with($p, 'view pms ') && !in_array($p, $branchExcluded, true);
        }));
        // Branch roles also need these (previously granted by the permission migration).
        $branch = array_values(array_unique(array_merge($branch, ['view dashboard', 'view user'])));

        $grants = [
            'super_admin' => $all,
            'admin' => $all,
            'branch_office' => $branch,
            'branch' => $branch,
            'claim_team' => $branch,
            'surveyor' => ['view surveyor dashboard', 'view general claims', 'view no claims', 'view submitted reports', 'view surveyor profile', 'view auto plus', 'view knock for knock'],
            'checker' => $reportPerms,
            'verifier' => $reportPerms,
            'approver' => ['view approved reports', 'forward to finance', 'view signed dv', 'view forwarded cases', 'view report', 'check report', 'approve report'],
            'accountant' => [
                'view discharge voucher', 'download discharge voucher', 'upload discharge voucher',
                'view forwarded cases', 'upload receipt',
                'view bank reconciliation', 'manage bank reconciliation',
            ],
        ];

        foreach ($grants as $roleName => $perms) {
            $role = Role::where('name', $roleName)->where('guard_name', self::GUARD)->first();
            $role?->givePermissionTo($perms);
        }
    }
}
