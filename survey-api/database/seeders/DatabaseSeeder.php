<?php

namespace Database\Seeders;

use App\Models\Claim;
use App\Models\ClaimStatus;
use App\Models\ClaimSubmitRevertLog;
use App\Models\Client;
use App\Models\DamageType;
use App\Models\ReportForward;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(LookupSeeder::class);
        $this->command->info('🚀 Starting database seeding with Nepali insurance context...');

        // ====================== LEGACY MIGRATION ======================
        // $this->command->info('Running Legacy Data Migration...');
        // Artisan::call('migrate:legacy-data');
        // $this->command->info('✅ Legacy data migration completed.');

        $this->call(MunicipalityTypeNpSeeder::class);

        // Step 1: Reference Data
        $this->command->info('Creating reference data...');

        $this->createRoles();
        $this->command->info('Roles created: ' . Role::count());

        $this->call(SiteSettingsSeeder::class);
        $this->command->info('Site Settings created.');

        // $this->call(UserSeeder::class); //commented to run seeder which have superadmin and admin user only
        $this->call(NewUserSeeder::class);
        $this->call(AgentTechnicalSeeder::class);
        $this->command->info('Users created: ' . User::count());

        $this->call(ApprovalLimitSeeder::class);
        $this->command->info('Approval limits & surveyor limits seeded.');

        $this->call(ClaimTypeSeeder::class);
        $this->call(ClaimSubTypeSeeder::class);
        $this->createDamageTypes();

        // Workshop Locations
        $this->call(WorkshopLocationSeeder::class);
        $this->command->info('Workshop locations seeded with Nepali distribution.');

        $this->call(ProductSeeder::class);
        $this->command->info('Products and departments seeded.');

        $this->call([
            MotorRatesSeeder::class,
            PolicySeeder::class,
            MotorInsuranceApiSeeder::class,
        ]);
        $this->command->info('Motor policy rates and formula rules seeded.');

        // Step 2: Clients & Claims
        $this->call(ClientSeeder::class);
        $clients = Client::orderBy('id')->get();
        $this->command->info('Clients created: ' . Client::count());

        $surveyors = User::whereHas('roles', fn($q) => $q->where('name', 'surveyor'))->get();
        $nonSurveyors = User::whereDoesntHave('roles', fn($q) => $q->where('name', 'surveyor'))->get();

        $subTypeIds = [
            'general'       => DB::table('claim_sub_types')->where('name', 'general')->value('id'),
            'no_claims'     => DB::table('claim_sub_types')->where('name', 'no_claims')->value('id'),
            'knock_for_knock' => DB::table('claim_sub_types')->where('name', 'knock_for_knock')->value('id'),
            'auto_plus'     => DB::table('claim_sub_types')->where('name', 'auto_plus')->value('id'),
        ];

        $clientCount = 0;

        foreach ($clients as $client) {
            $assignedSurveyorId = $surveyors->isNotEmpty() ? $surveyors->random()->id : null;
            $client->update(['surveyor_id' => $assignedSurveyorId]);

            if ($clientCount < 5) {
                $claimSubTypeId = $subTypeIds['no_claims'];
            } elseif ($clientCount < 10) {
                $claimSubTypeId = $subTypeIds['knock_for_knock'];
            } elseif ($clientCount < 15) {
                $claimSubTypeId = $subTypeIds['auto_plus'];
            } else {
                $claimSubTypeId = $subTypeIds['general'];
            }

            $claim = Claim::updateOrCreate(
                ['client_id' => $client->id],
                [
                    'created_by'       => $assignedSurveyorId ?? 1,
                    'insurer'          => config('app.name'),
                    'claim_no'         => $this->makeClaimNo($client->id),
                    'damage_id'        => (($client->id - 1) % 3) + 1,
                    'claim_sub_type_id' => $claimSubTypeId,
                    'deputation_date'  => now()->subDays($clientCount % 15)->toDateString(),
                    'deputation_time'  => now()->subMinutes($clientCount * 7)->format('H:i'),
                    'estimated_loss'   => fake()->randomFloat(2, 50000, 7500000),
                ]
            );

            if ($assignedSurveyorId) {
                $claim->surveyors()->sync([
                    $assignedSurveyorId => [
                        'role'            => 'surveyor',
                        'deputation_date' => $claim->deputation_date,
                        'deputation_time' => $claim->deputation_time,
                    ],
                ]);
            }

            $status = [
                'claim_id'                => $claim->id,
                'claim_registration'      => true,
                'claim_registration_at'   => $claim->deputation_date ? Carbon::parse($claim->deputation_date)->startOfDay() : now(),
                'registered_by'           => $assignedSurveyorId ?? $nonSurveyors->first()?->id ?? 1,
            ];

            if ($assignedSurveyorId) {
                $status['survey_deputation'] = true;
                $status['survey_deputation_at'] = $claim->deputation_date ? Carbon::parse($claim->deputation_date)->startOfDay() : now();
                $status['deputed_by'] = $assignedSurveyorId;
            }

            $reportSubmitted = rand(1, 100) <= 75;
            if ($reportSubmitted && $assignedSurveyorId) {
                $status['report_submitted'] = true;
                $status['report_submitted_at'] = Carbon::parse($status['survey_deputation_at'])->addDays(rand(1, 5));
                $status['report_submitted_by'] = $assignedSurveyorId;

                $isForwarded = rand(1, 100) <= 60;

                if ($isForwarded && $nonSurveyors->isNotEmpty()) {
                    $forwardedBy = $nonSurveyors->random()->id;
                    $assignedTo = $nonSurveyors->where('id', '!=', $forwardedBy)->first()?->id ?? $forwardedBy;

                    ReportForward::updateOrCreate(
                        ['claim_id' => $claim->id],
                        [
                            'client_id'     => $claim->client_id,
                            'forwarded_by'  => $forwardedBy,
                            'assigned_to'   => $assignedTo,
                            'remarks'       => 'Seeded forward',
                            'date'          => now(),
                            'status'        => 'forwarded',
                        ]
                    );

                    $isApproved = rand(1, 100) <= 65;

                    if ($isApproved) {
                        $status['report_checked'] = true;
                        $status['report_checked_at'] = Carbon::parse($status['report_submitted_at'])->addDays(rand(1, 3));
                        $status['report_checked_by'] = $assignedTo;

                        $status['claim_approved'] = true;
                        $status['claim_approved_at'] = Carbon::parse($status['report_checked_at'])->addDays(rand(1, 4));
                        $status['approved_by'] = $nonSurveyors->random()->id;
                        $status['approve_remark'] = 'Approved after verification';

                        $isSettled = rand(1, 100) <= 70;

                        if ($isSettled) {
                            $status['forward_to_account'] = true;
                            $status['forward_to_account_at'] = Carbon::parse($status['claim_approved_at'])->addDays(rand(1, 5));
                            $status['forwarded_to_account_by'] = $nonSurveyors->random()->id;

                            $status['claim_settlement'] = true;
                            $status['claim_settlement_at'] = Carbon::parse($status['forward_to_account_at'])->addDays(rand(2, 8));
                        }
                    }
                }
            }

            ClaimStatus::updateOrCreate(['claim_id' => $claim->id], $status);

            if ($reportSubmitted && rand(1, 100) <= 25) {
                ClaimSubmitRevertLog::updateOrCreate(
                    ['claim_id' => $claim->id],
                    [
                        'submitted_by'      => $assignedSurveyorId,
                        'submitted_by_role' => 'surveyor',
                        'submitted_at'      => now()->subDays(rand(1, 8)),
                        'reverted_at'       => now(),
                        'reverted_reason'   => 'Incomplete documents',
                    ]
                );
            }

            $clientCount++;
        }

        $this->command->info('Claims & Statuses seeded successfully: ' . Claim::count());

        // Step 3: Other Seeders
        $this->call([
            IncidentDetailSeeder::class,
            MultipleClaimSeeder::class,
            PolicyDetailSeeder::class,
            PolicyNumberSeeder::class,
            VehicleParticularSeeder::class,
            DriverLicenseSeeder::class,
            SurveyVisitSeeder::class,
            StatusReportSeeder::class,
            LossAssessmentItemSeeder::class,
            ExecutiveSummarySeeder::class,
            EnclosureSeeder::class,
            PerformaInvoiceSeeder::class,
            UploadedDocumentSeeder::class,
            DeputationQuotationSeeder::class,
            DeputationQuotationEntrySeeder::class,
            PermissionSeeder::class,
        ]);

        $this->call(BranchOfficeClaimAssignmentSeeder::class);

        $this->command->info('🎉 Database seeding completed successfully!');
        $this->command->info("Summary:");
        $this->command->info("- Total Clients: " . Client::count());
        $this->command->info("- Total Claims: " . Claim::count());
    }

    private function makeClaimNo(int $clientId): string
    {
        $claimType = '71';
        $branchCodes = ['125', '126', '127', '128', '129', '130'];
        $branchCode = $branchCodes[$clientId % count($branchCodes)];

        return $claimType .
            $branchCode .
            '2526' .
            '2' .
            '23' .
            str_pad($clientId, 5, '0', STR_PAD_LEFT);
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
