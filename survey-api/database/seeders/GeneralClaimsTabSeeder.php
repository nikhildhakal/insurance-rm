<?php

namespace Database\Seeders;

use App\Models\DamageType;
use App\Models\Role;
use App\Models\User;
use App\Models\Client;
use App\Models\Claim;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class GeneralClaimsTabSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->command->info('🚀 Seeding exactly 25 claims for report tabs...');

        // 1. Mandatory Reference Data
        $this->createRoles();
        $this->call([
            UserSeeder::class,
            ApprovalLimitSeeder::class,
            ClaimTypeSeeder::class,
            ClaimSubTypeSeeder::class,
            WorkshopSeeder::class,
            WorkshopLocationSeeder::class,
        ]);
        $this->createDamageTypes();

        // 2. Foundation: Create exactly 25 claims with status progression
        $this->call(ClientClaimSeeder::class);

        // 3. Tab-specific Data (Filling the forms)
        $this->call([
            StatusReportSeeder::class,        // Tab: Update Status
            PolicyDetailSeeder::class,        // Tab: Policy Details
            VehicleParticularSeeder::class,   // Tab: Vehicle Particulars
            DriverLicenseSeeder::class,       // Tab: Driver License
            IncidentDetailSeeder::class,      // Tab: Incident Details & Police Report
            SurveyVisitSeeder::class,         // Tab: Survey Visits
            LossAssessmentItemSeeder::class,  // Tab: Add Items & Loss Assessment
            EnclosureSeeder::class,           // Tab: Enclosure
            ExecutiveSummarySeeder::class,    // Tab: Executive Summary
            DeputationQuotationSeeder::class, // Tab: Date Details & Quotation Bill (Timeline)
            UploadedDocumentSeeder::class,    // Tab: Upload Documents
            UploadedPhotoSeeder::class,       // Tab: Upload Photos
            DeputationQuotationEntrySeeder::class, // Tab: Quotation Bill (Amounts)
            PerformaInvoiceSeeder::class,     // Tab: Performa Invoice
        ]);

        $this->command->info('🎉 Database seeding completed successfully!');
        $this->command->info("Summary:");
        $this->command->info("- Total Clients/Claims: " . Claim::count());
    }

    private function createRoles(): void
    {
        $roles = [
            ['name' => 'super_admin',       'display_name' => 'Claim Head', 'description' => 'Full system access', 'guard_name' => 'sanctum'],
            ['name' => 'admin',             'display_name' => 'Administrator', 'description' => 'Company admin', 'guard_name' => 'sanctum'],
            ['name' => 'branch_office',     'display_name' => 'Branch Office Admin', 'description' => 'Branch level admin', 'guard_name' => 'sanctum'],
            ['name' => 'surveyor',          'display_name' => 'Surveyor', 'description' => 'Field surveyor', 'guard_name' => 'sanctum'],
            ['name' => 'in_house_surveyor', 'display_name' => 'In-House Surveyor', 'description' => 'In-house surveyor', 'guard_name' => 'sanctum'],
            ['name' => 'checker',           'display_name' => 'Claims Checker', 'description' => 'Report checker', 'guard_name' => 'sanctum'],
            ['name' => 'verifier',          'display_name' => 'Claims Verifier', 'description' => 'Claim verifier', 'guard_name' => 'sanctum'],
            ['name' => 'approver',          'display_name' => 'Claims Approver', 'description' => 'Final approver', 'guard_name' => 'sanctum'],
            ['name' => 'accountant',        'display_name' => 'Accountant', 'description' => 'Finance department', 'guard_name' => 'sanctum'],
            ['name' => 'claim_team',        'display_name' => 'Claim Team', 'description' => 'General claim team member', 'guard_name' => 'sanctum'],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role['name']], $role);
        }
    }

    private function createDamageTypes(): void
    {
        $damageTypes = [
            ['name' => 'od', 'display_name' => 'OD'],
            ['name' => 'tp', 'display_name' => 'TP'],
            ['name' => 'od_tp', 'display_name' => 'OD & TP'],
        ];

        foreach ($damageTypes as $type) {
            DamageType::firstOrCreate(['name' => $type['name']], $type);
        }
    }
}
