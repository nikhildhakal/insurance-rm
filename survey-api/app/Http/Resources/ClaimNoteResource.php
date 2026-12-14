<?php

namespace App\Http\Resources;

use App\Models\Claim;
use Illuminate\Http\Resources\Json\JsonResource;

class ClaimNoteResource extends JsonResource
{
    public function toArray($request)
    {
        $claim = $this->resource;
        $client = $claim->client;
        $policy = $claim->policyDetail;
        $items = $claim->lossAssessmentItems ?? collect();
        $vehicles = $claim->vehicleParticularsByType;
        $damageId = $claim->damage_id;
        $executiveSummary = $claim->executiveSummary;
        $damageType = $claim->damageType?->name ?? '';

        $surveyor = $claim->surveyors?->first();
        $surveyVisit = $claim->surveyVisits?->first();
        $incidentDetail = $claim->incidentDetail;
        $num = fn($v) => (float) preg_replace('/[^0-9.\-]/', '', (string) $v);
        $buildSection = function (string $type) use ($items, $num, $policy) {
            $rows = $items->where('type', $type)->values()->map(fn($item) => [
                'particulars' => $item->item_name ?? 'N/A',
                'amount' => (float) ($item->total_amount ?? $item->assessed_amount ?? 0),
            ])->values();
            $subtotal = $rows->sum('amount');
            $excess = $type === 'OD'
                ? $num($policy?->policy_excess_mandatory_val ?? 0) + $num($policy?->policy_excess_optional ?? 0)
                : 0;
            return [
                'rows' => $rows,
                'subtotal' => $subtotal,
                'excess' => $excess,
                'payable' => max(0, $subtotal - $excess),
            ];
        };

        $mapVehicle = fn($v) => [
            'vehicle_number' => $v?->vehicle_number ?? 'N/A',
            'make_model'     => $v?->make_model ?? 'N/A',
            'engine_number'  => $v?->engine_no ?? 'N/A',
            'chassis_number' => $v?->chassis_no ?? 'N/A',
            'cc'             => $v?->no_of_cylinders ?? 'N/A',
            'hp'             => $v?->horsepower ?? 'N/A',
        ];

        return [
            'insured_details' => [
                'name'           => $client?->c_name ?? 'N/A',
                'contact_number' => $client?->c_phone ?? 'N/A',
                'address'        => $client?->c_address ?? 'N/A',
                'email'          => $client?->email ?? 'N/A',
            ],

            'policy_details' => [
                'policy_no'      => $policy?->policy_no ?? 'N/A',
                'type_of_policy' => $policy?->type_of_policy ?? 'N/A',
                'period_from'    => $policy?->period_cover_start ?? 'N/A',
                'period_to'      => $policy?->period_cover_end ?? 'N/A',
                'sum_insured'    => $policy?->sum_insured ?? 'N/A',
                'premium_status' => (
                    $policy?->period_cover_end &&
                    \Carbon\Carbon::parse($policy->period_cover_end)->isFuture()
                ) ? 'Active' : 'Inactive',
            ],

            'claim_details' => [
                'claim_number'      => $claim->claim_no ?? 'N/A',
                'date_of_loss'      => $claim->date_of_loss
                    ?? $claim->created_at?->format('Y-m-d')
                    ?? 'N/A',
                'intimation_date'   => $claim->intimation_date
                    ?? $claim->created_at?->format('Y-m-d')
                    ?? 'N/A',
                'place_of_loss'     => $surveyVisit?->place_of_survey ?? 'N/A',
                'inform_date'       => $incidentDetail?->date_of_instruction
                    ? $incidentDetail->date_of_instruction->format('Y-m-d')
                    : 'N/A',
                'executive_summary' => $executiveSummary?->remarks ?? 'N/A',
                'cause_of_loss'     => $incidentDetail?->reason_of_loss ?? 'N/A',
            ],

            'vehicle_details' => match ((int) $damageId) {
                1 => [
                    'od' => $vehicles->firstWhere('type', 'OD')
                        ? $mapVehicle($vehicles->firstWhere('type', 'OD'))
                        : null,
                ],
                2 => [
                    'tp' => $vehicles->where('type', 'TP')->values()->map($mapVehicle)->toArray(),
                ],
                3 => [
                    'od' => $vehicles->firstWhere('type', 'OD')
                        ? $mapVehicle($vehicles->firstWhere('type', 'OD'))
                        : null,
                    'tp' => $vehicles->where('type', 'TP')->values()->map($mapVehicle)->toArray(),
                ],
                default => [],
            },

            'survey_details' => [
                'date_of_survey'   => $surveyVisit?->date_of_survey?->format('Y-m-d') ?? 'N/A',
                'surveyor_name'    => $surveyor?->name ?? 'N/A',
                'surveyor_license' => $surveyor?->license_no ?? 'N/A',
                'findings'         => $surveyVisit?->remarks ?? 'N/A',
            ],

            'damage_type'    => $claim->damageType?->name ?? 'N/A',
            'damage_type_name' => $claim->damageType?->display_name ?? 'N/A',
            'insurer'        => $claim->insurer ?? 'N/A',
            'estimated_loss' => $claim->estimated_loss ?? 'N/A',
            'claim_id'       => $claim->id,
            'client_id'      => $client?->id,
            'loss_assessment' => [
                'show_od' => in_array($damageType, ['od', 'od_tp'], true),
                'show_tp' => in_array($damageType, ['tp', 'od_tp'], true),
                'sections' => array_values(array_filter([
                    in_array($damageType, ['od', 'od_tp'], true) ? array_merge($buildSection('OD'), ['key' => 'od', 'label' => 'OD']) : null,
                    in_array($damageType, ['tp', 'od_tp'], true) ? array_merge($buildSection('TP'), ['key' => 'tp', 'label' => 'TP']) : null,
                ])),
            ],
            'associated_users' => [
                'prepared_by' => $this->getAssociatedUser($claim, 'prepared_by'),
                'checked_by'  => $this->getAssociatedUser($claim, 'checked_by'),
                'recommended_by' => $this->getAssociatedUser($claim, 'recommended_by'),
                'approved_by' => $this->getAssociatedUser($claim, 'approved_by'),
            ],
        ];
    }

    private function getAssociatedUser(Claim $claim, string $role): array
    {
        $status = $claim->status;

        $userId = match ($role) {
            'prepared_by'    => $claim->created_by,
            'checked_by'     => $status?->report_checked_by,
            'recommended_by' => $status?->dv_sent_by,
            'approved_by'    => $status?->approved_by,
            default          => null,
        };

        if (!$userId) {
            return ['name' => 'N/A', 'date' => 'N/A', 'digital_signature' => null];
        }

        $user = \App\Models\User::find($userId);

        return [
            'name'              => $user?->name ?? 'N/A',
            'date'              => match ($role) {
                'prepared_by'    => $claim->created_at?->format('d/m/Y') ?? 'N/A',
                'checked_by'     => $status?->report_checked_at?->format('d/m/Y') ?? 'N/A',
                'recommended_by' => $status?->dv_sent_to_client_at?->format('d/m/Y') ?? 'N/A',
                'approved_by'    => $status?->claim_approved_at?->format('d/m/Y') ?? 'N/A',
                default          => 'N/A',
            },
            'digital_signature' => $user?->digital_signature_url ?? null,

        ];
    }
}
