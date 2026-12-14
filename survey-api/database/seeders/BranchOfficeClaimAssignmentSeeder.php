<?php

namespace Database\Seeders;

use App\Models\Claim;
use App\Models\ClaimStatus;
use App\Models\ReportForward;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BranchOfficeClaimAssignmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Assigning claims to branch office user...');

        // Get the branch office user
        $branchOfficeUser = User::whereHas('roles', fn($q) => $q->where('name', 'branch_office'))->first();

        if (!$branchOfficeUser) {
            $this->command->warn('No branch office user found. Please run UserSeeder first.');
            return;
        }

        // Get some non-surveyor users for forwarded_by
        $nonSurveyors = User::whereDoesntHave('roles', fn($q) => $q->where('name', 'surveyor'))
            ->where('id', '!=', $branchOfficeUser->id)
            ->get();

        if ($nonSurveyors->isEmpty()) {
            $this->command->warn('No non-surveyor users found for forwarding.');
            return;
        }

        // Get claims with report_submitted = 1 (ongoing or settled)
        $claims = Claim::whereHas('status', function ($query) {
            $query->where('report_submitted', 1);
        })
            ->with('status')
            ->limit(6)
            ->get();

        if ($claims->isEmpty()) {
            $this->command->warn('No submitted claims found. Please run ClientClaimSeeder first.');
            return;
        }

        $assignedCount = 0;

        foreach ($claims as $claim) {
            // Check if already forwarded to this branch office user
            $existingForward = ReportForward::where('claim_id', $claim->id)
                ->where('assigned_to', $branchOfficeUser->id)
                ->first();

            if ($existingForward) {
                $this->command->info("Claim {$claim->id} already assigned to branch office user. Skipping.");
                continue;
            }

            // Get a random non-surveyor user to forward from
            $forwardedBy = $nonSurveyors->random();

            // Create or update report forward
            ReportForward::updateOrCreate(
                [
                    'claim_id' => $claim->id,
                    'assigned_to' => $branchOfficeUser->id,
                ],
                [
                    'client_id' => $claim->client_id,
                    'forwarded_by' => $forwardedBy->id,
                    'remarks' => 'Assigned to branch office for review',
                    'date' => now()->subDays(rand(1, 10)),
                    'status' => 'forwarded',
                ]
            );

            $assignedCount++;
            $this->command->info("Assigned claim {$claim->id} to branch office user: {$branchOfficeUser->name}");
        }

        $this->command->info("Successfully assigned {$assignedCount} claims to branch office user.");
    }
}
