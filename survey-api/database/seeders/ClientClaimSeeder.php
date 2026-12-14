<?php

namespace Database\Seeders;

use App\Models\Claim;
use App\Models\ClaimStatus;
use App\Models\ClaimSubType;
use App\Models\Client;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ClientClaimSeeder extends Seeder
{
    private function clientName(int $index): string
    {
        $first = ['Sita', 'Hari', 'Ram', 'Gita', 'Bikash', 'Anjali', 'Deepak', 'Prakash', 'Nirmala', 'Raju'];
        $last = ['Paudel', 'Lama', 'Subedi', 'Sharma', 'Thapa', 'Gurung', 'Rai', 'Shrestha', 'Karki', 'Khadka'];

        return $first[$index % 10] . ' ' . $last[intdiv($index, 10)];
    }

    /**
     * Generate claim status data with strict sequential progression
     */
    private function claimStatusForIndex(int $index, int $claimId, ?int $surveyorId, Carbon $baseDate, array $adminIds, array $surveyorIds): array
    {
        $registeredAt = $baseDate->copy()->addDays($index);

        // Define stages with strict sequence
        if ($index < 15) {
            // Stage 1: Only Registration
            $progress = [
                // 'survey_deputation' => false, // changes for 25 clients claims
                'survey_deputation' => true,
                'report_submitted'  => false,
                'report_checked'    => false,
                'claim_approved'    => false,
                'dv_sent'           => false,
                'dv_signed'         => false,
                'forward_to_account' => false,
                'claim_settlement'  => false,
            ];
        } elseif ($index < 30) {
            // Stage 2: Survey Deputation Done
            $progress = [
                'survey_deputation' => true,
                'report_submitted'  => false,
                'report_checked'    => false,
                'claim_approved'    => false,
                'dv_sent'           => false,
                'dv_signed'         => false,
                'forward_to_account' => false,
                'claim_settlement'  => false,
            ];
        } elseif ($index < 45) {
            // Stage 3: Report Submitted
            $progress = [
                'survey_deputation' => true,
                'report_submitted'  => true,
                'report_checked'    => false,
                'claim_approved'    => false,
                'dv_sent'           => false,
                'dv_signed'         => false,
                'forward_to_account' => false,
                'claim_settlement'  => false,
            ];
        } elseif ($index < 55) {
            // Stage 4: Report Checked
            $progress = [
                'survey_deputation' => true,
                'report_submitted'  => true,
                'report_checked'    => true,
                'claim_approved'    => false,
                'dv_sent'           => false,
                'dv_signed'         => false,
                'forward_to_account' => false,
                'claim_settlement'  => false,
            ];
        } elseif ($index < 70) {
            // Stage 5: Claim Approved
            $progress = [
                'survey_deputation' => true,
                'report_submitted'  => true,
                'report_checked'    => true,
                'claim_approved'    => true,
                'dv_sent'           => false,
                'dv_signed'         => false,
                'forward_to_account' => false,
                'claim_settlement'  => false,
            ];
        } elseif ($index < 80) {
            // Stage 6: DV Sent to Client
            $progress = [
                'survey_deputation' => true,
                'report_submitted'  => true,
                'report_checked'    => true,
                'claim_approved'    => true,
                'dv_sent'           => true,
                'dv_signed'         => false,
                'forward_to_account' => false,
                'claim_settlement'  => false,
            ];
        } elseif ($index < 90) {
            // Stage 7: DV Signed by Client
            $progress = [
                'survey_deputation' => true,
                'report_submitted'  => true,
                'report_checked'    => true,
                'claim_approved'    => true,
                'dv_sent'           => true,
                'dv_signed'         => true,
                'forward_to_account' => false,
                'claim_settlement'  => false,
            ];
        } elseif ($index < 95) {
            // Stage 8: Forwarded to Account
            $progress = [
                'survey_deputation' => true,
                'report_submitted'  => true,
                'report_checked'    => true,
                'claim_approved'    => true,
                'dv_sent'           => true,
                'dv_signed'         => true,
                'forward_to_account' => true,
                'claim_settlement'  => false,
            ];
        } else {
            // Stage 9: Fully Settled
            $progress = [
                'survey_deputation' => true,
                'report_submitted'  => true,
                'report_checked'    => true,
                'claim_approved'    => true,
                'dv_sent'           => true,
                'dv_signed'         => true,
                'forward_to_account' => true,
                'claim_settlement'  => true,
            ];
        }

        // Assign users based on completed steps
        $registeredBy = $adminIds[array_rand($adminIds)];
        $deputedBy = $progress['survey_deputation'] ? ($surveyorId ?? $surveyorIds[array_rand($surveyorIds)]) : null;
        $reportSubmittedBy = $progress['report_submitted'] ? ($surveyorId ?? $surveyorIds[array_rand($surveyorIds)]) : null;
        $reportCheckedBy = $progress['report_checked'] ? $adminIds[array_rand($adminIds)] : null;
        $approvedBy = $progress['claim_approved'] ? $adminIds[array_rand($adminIds)] : null;
        $dvSentBy = $progress['dv_sent'] ? $adminIds[array_rand($adminIds)] : null;
        $signedDvUploadedBy = $progress['dv_signed'] ? $adminIds[array_rand($adminIds)] : null;
        $forwardedToAccountBy = $progress['forward_to_account'] ? $adminIds[array_rand($adminIds)] : null;

        return [
            'claim_id' => $claimId,

            'claim_registration' => 1,
            'claim_registration_at' => $registeredAt,
            'registered_by' => $registeredBy,

            'survey_deputation' => $progress['survey_deputation'] ? 1 : 0,
            'survey_deputation_at' => $progress['survey_deputation'] ? $registeredAt->copy()->addDay() : null,
            'deputed_by' => $deputedBy,

            'report_submitted' => $progress['report_submitted'] ? 1 : 0,
            'report_submitted_at' => $progress['report_submitted'] ? $registeredAt->copy()->addDays(2) : null,
            'report_submitted_by' => $reportSubmittedBy,

            'report_checked' => $progress['report_checked'] ? 1 : 0,
            'report_checked_at' => $progress['report_checked'] ? $registeredAt->copy()->addDays(3) : null,
            'report_checked_by' => $reportCheckedBy,

            'claim_approved' => $progress['claim_approved'] ? 1 : 0,
            'claim_approved_at' => $progress['claim_approved'] ? $registeredAt->copy()->addDays(4) : null,
            'approved_by' => $approvedBy,
            'approve_remark' => $progress['claim_approved'] ? 'Claim approved after verification' : null,

            'dv_sent_to_client' => $progress['dv_sent'] ? 1 : 0,
            'dv_sent_to_client_at' => $progress['dv_sent'] ? $registeredAt->copy()->addDays(5) : null,
            'dv_sent_by' => $dvSentBy,

            'dv_signed_from_client' => $progress['dv_signed'] ? 1 : 0,
            'dv_signed_from_client_at' => $progress['dv_signed'] ? $registeredAt->copy()->addDays(6) : null,
            'signed_dv_uploaded_by' => $signedDvUploadedBy,

            'forward_to_account' => $progress['forward_to_account'] ? 1 : 0,
            'forward_to_account_at' => $progress['forward_to_account'] ? $registeredAt->copy()->addDays(7) : null,
            'forwarded_to_account_by' => $forwardedToAccountBy,

            'claim_settlement' => $progress['claim_settlement'] ? 1 : 0,
            'claim_settlement_at' => $progress['claim_settlement'] ? $registeredAt->copy()->addDays(8) : null,

            'reverted_at' => ($index == 25 || $index == 50) ? $registeredAt->copy()->addDays(2) : null,
            'reverted_reason' => ($index == 25 || $index == 50) ? 'Incomplete documentation' : null,
        ];
    }

    public function run(): void
    {
        ClaimStatus::unguard();

        // $clients = collect(range(0, 99))->map(function (int $index) {// commented for inserting 25 cliam clients
        $clients = collect(range(0, 24))->map(function (int $index) {
            return Client::factory()->create([
                'c_name' => $this->clientName($index),
            ]);
        });

        $subTypeIds = ClaimSubType::query()->pluck('id', 'name');
        $generalId = $subTypeIds['general'] ?? 1;

        $surveyors = User::whereHas('roles', fn($q) => $q->where('name', 'surveyor'))->get();
        $admins = User::whereHas('roles', fn($q) => $q->whereIn('name', ['admin', 'super_admin']))->get();
        $adminIds = $admins->pluck('id')->toArray();
        $surveyorIds = $surveyors->pluck('id')->toArray();
        $baseDate = now()->subDays(120);

        foreach ($clients->values() as $index => $client) {
            $assignedSurveyor = $surveyors->isNotEmpty() ? $surveyors->random()->id : null;
            $client->surveyor_id = $assignedSurveyor;
            $client->save();

            // Assign claim sub type //commented to add new logic for 25 client claims
            // if ($index >= 15 && $index < 30) {
            //     $claimSubTypeId = $generalId;
            // } else {
            //     $claimSubTypeId = match (true) {
            //         $index < 25 => $subTypeIds['no_claims'] ?? $generalId,
            //         $index < 50 => $subTypeIds['knock_for_knock'] ?? $generalId,
            //         $index < 75 => $subTypeIds['auto_plus'] ?? $generalId,
            //         default     => $generalId,
            //     };
            // }

            // Updated distribution: 16 General (ID 1), 3 No Claims (ID 2), 3 KFK (ID 3), 3 Auto Plus (ID 4)
            $claimSubTypeId = match (true) {
                $index < 16 => $generalId,
                $index < 19 => $subTypeIds['no_claims'] ?? 2,
                $index < 22 => $subTypeIds['knock_for_knock'] ?? 3,
                default     => $subTypeIds['auto_plus'] ?? 4,
            };

            $deputationDate = $baseDate->copy()->addDays($index)->toDateString();
            $deputationTime = $baseDate->copy()->addMinutes($index * 7)->format('H:i');

            $claim = Claim::factory()->create([
                'client_id' => $client->id,
                'claim_sub_type_id' => $claimSubTypeId,
                'created_by' => $assignedSurveyor ?? $adminIds[array_rand($adminIds)] ?? 1,
                'damage_id' => rand(1, 3),
                'claim_no' => $this->makeClaimNo($client->id),
                'deputation_date' => $deputationDate,
                'deputation_time' => $deputationTime,
            ]);

            // Update or create claim status with sequential data
            $claim->status()->updateOrCreate(
                ['claim_id' => $claim->id],
                $this->claimStatusForIndex($index, $claim->id, $assignedSurveyor, $baseDate, $adminIds, $surveyorIds)
            );

            // Assign surveyors
            if ($surveyors->isNotEmpty()) {
                $picked = collect([$assignedSurveyor]);

                if (rand(0, 1)) {
                    $picked->push($surveyors->random()->id);
                }

                $picked = $picked->filter()->unique()->values();

                foreach ($picked as $i => $id) {
                    DB::table('claim_surveyors')->updateOrInsert(
                        ['claim_id' => $claim->id, 'user_id' => $id],
                        [
                            'role' => 'surveyor',
                            'deputation_date' => Carbon::parse($deputationDate)->addDays($i)->toDateString(),
                            'deputation_time' => $i === 0 ? $deputationTime : now()->addHours($i)->format('H:i'),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );
                }
            }
        }

        ClaimStatus::reguard();

        $this->command->info('✅ Seeding completed successfully!');
        $this->command->info('Created ' . Client::count() . ' clients');
        $this->command->info('Created ' . Claim::count() . ' claims');

        // Show distribution by current step
        $statusGroups = ClaimStatus::with('claim')->get()->groupBy(fn($status) => $status->current_step ?? 'unknown');
        foreach ($statusGroups as $step => $group) {
            $this->command->info("{$step}: {$group->count()} claims");
        }
    }

    private function makeClaimNo(int $clientId): string
    {
        $branches = ['KTM', 'PKR', 'BRT', 'BUT', 'HET', 'JAN'];
        $branch = $branches[$clientId % count($branches)];

        return sprintf('CLM/%s/2081/82/%05d', $branch, $clientId);
    }
}
