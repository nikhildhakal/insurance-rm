<?php

namespace Database\Factories;

use App\Models\Claim;
use App\Models\ClaimStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClaimStatus>
 */
class ClaimStatusFactory extends Factory
{
    protected $model = ClaimStatus::class;

    public function definition(): array
    {
        $claimRegistration = true;
        $claimRegistrationAt = $this->faker->dateTimeBetween('-6 months', '-5 months');

        $surveyDeputation = $claimRegistration && $this->faker->boolean(85);
        $surveyDeputationAt = $surveyDeputation ? $this->faker->dateTimeBetween('-5 months', '-4 months') : null;

        $reportSubmitted = $surveyDeputation && $this->faker->boolean(80);
        $reportSubmittedAt = $reportSubmitted ? $this->faker->dateTimeBetween('-4 months', '-3 months') : null;

        $reportChecked = $reportSubmitted && $this->faker->boolean(75);
        $reportCheckedAt = $reportChecked ? $this->faker->dateTimeBetween('-3 months', '-2 months') : null;

        $claimApproved = $reportChecked && $this->faker->boolean(70);
        $claimApprovedAt = $claimApproved ? $this->faker->dateTimeBetween('-2 months', '-1 month') : null;

        $dvSentToClient = $claimApproved && $this->faker->boolean(70);
        $dvSentToClientAt = $dvSentToClient ? $this->faker->dateTimeBetween('-2 months', '-1 month') : null;

        $dvSignedFromClient = $dvSentToClient && $this->faker->boolean(65);
        $dvSignedFromClientAt = $dvSignedFromClient ? $this->faker->dateTimeBetween('-1 month', '-15 days') : null;

        $forwardToAccount = $dvSignedFromClient && $this->faker->boolean(60);
        $forwardToAccountAt = $forwardToAccount ? $this->faker->dateTimeBetween('-15 days', '-7 days') : null;

        $claimSettlement = $forwardToAccount && $this->faker->boolean(55);
        $claimSettlementAt = $claimSettlement ? $this->faker->dateTimeBetween('-7 days', 'now') : null;

        return [
            'claim_id' => Claim::inRandomOrder()->first()?->id ?? 1,
            'claim_registration' => $claimRegistration,
            'claim_registration_at' => $claimRegistrationAt,
            'survey_deputation' => $surveyDeputation,
            'survey_deputation_at' => $surveyDeputationAt,
            'report_submitted' => $reportSubmitted,
            'report_submitted_at' => $reportSubmittedAt,
            'report_checked' => $reportChecked,
            'report_checked_at' => $reportCheckedAt,
            'claim_approved' => $claimApproved,
            'claim_approved_at' => $claimApprovedAt,
            'dv_sent_to_client' => $dvSentToClient,
            'dv_sent_to_client_at' => $dvSentToClientAt,
            'dv_signed_from_client' => $dvSignedFromClient,
            'dv_signed_from_client_at' => $dvSignedFromClientAt,
            'forward_to_account' => $forwardToAccount,
            'forward_to_account_at' => $forwardToAccountAt,
            'claim_settlement' => $claimSettlement,
            'claim_settlement_at' => $claimSettlementAt,
        ];
    }
}
