<?php

namespace Database\Seeders;

use App\Models\Claim;
use App\Models\Client;
use App\Models\DamageType;
use App\Models\DeputationQuotation;
use App\Models\DeputationQuotationEntry;
use App\Models\DriverLicense;
use App\Models\Enclosure;
use App\Models\ExecutiveSummary;
use App\Models\IncidentDetail;
use App\Models\LossAssessmentItem;
use App\Models\PolicyDetail;
use App\Models\PoliceReport;
use App\Models\PerformaInvoice;
use App\Models\StatusReport;
use App\Models\SurveyVisit;
use App\Models\User;
use App\Models\VehicleParticular;
use App\Models\Workshop;
use Illuminate\Database\Seeder;

class KnockForKnockSeeder extends Seeder
{
    public function run(): void
    {
        $surveyorIds = User::query()
            ->whereHas('roles', fn($q) => $q->whereIn('name', ['surveyor', 'in_house_surveyor']))
            ->pluck('id');

        $creatorId = User::query()->whereHas('roles', fn($q) => $q->where('name', 'admin'))->value('id')
            ?? User::query()->whereHas('roles', fn($q) => $q->where('name', 'super_admin'))->value('id')
            ?? 1;

        $damageTypes = DamageType::query()->get()->keyBy('display_name');
        $insurers = [
            'Nepal Insurance Company Ltd.',
            'Shikhar Insurance Company Ltd.',
            'NLG Insurance Ltd.',
        ];

        $kfkSubTypeId = \App\Models\ClaimSubType::where('name', 'knock_for_knock')->value('id');

        $rows = [
            [
                'name' => 'Rabin Adhikari',
                'address' => 'Koteshwor, Kathmandu',
                'phone' => '9802000001',
                'damage' => 'OD',
            ],
            [
                'name' => 'Pramila Basnet',
                'address' => 'Dharan, Sunsari',
                'phone' => '9802000002',
                'damage' => 'TP',
            ],
            [
                'name' => 'Deepak Maharjan',
                'address' => 'Kalanki, Kathmandu',
                'phone' => '9802000003',
                'damage' => 'OD & TP',
            ],
        ];

        foreach ($rows as $index => $row) {
            $surveyorId = $surveyorIds->isNotEmpty() ? $surveyorIds[$index % $surveyorIds->count()] : null;
            $damageId = $damageTypes[$row['damage']]?->id ?? $damageTypes->first()?->id;

            $client = Client::updateOrCreate(
                ['c_phone' => $row['phone']],
                [
                    'c_name' => $row['name'],
                    'c_address' => $row['address'],
                    'created_by' => $creatorId,
                    'surveyor_id' => $surveyorId,
                ]
            );

            $claim = Claim::updateOrCreate(
                [
                    'client_id' => $client->id,
                    'claim_sub_type_id' => $kfkSubTypeId,
                ],
                [
                    'created_by' => $creatorId,
                    'insurer' => $insurers[$index % count($insurers)],
                    'damage_id' => $damageId,
                    'claim_no' => 'KFK-' . str_pad((string) ($index + 1), 6, '0', STR_PAD_LEFT),
                    'deputation_date' => now()->subDays(10 - ($index * 2))->toDateString(),
                ]
            );

            if ($surveyorId) {
                $claim->surveyors()->sync([
                    $surveyorId => [
                        'role' => 'surveyor',
                        'deputation_date' => $claim->deputation_date,
                        'deputation_time' => $claim->deputation_time ?? null,
                    ],
                ]);
            }

            PolicyDetail::updateOrCreate(
                ['claim_id' => $claim->id],
                PolicyDetail::factory()->make([
                    'claim_id' => $claim->id,
                    'remarks' => 'Knock-for-knock policy detail seeded for report flow.',
                ])->toArray()
            );

            $odVehicle = VehicleParticular::updateOrCreate(
                [
                    'claim_id' => $claim->id,
                    'type' => 'OD',
                ],
                VehicleParticular::factory()->make([
                    'claim_id' => $claim->id,
                    'type' => 'OD',
                    'owner_name' => $row['name'],
                    'remarks' => 'Insured vehicle particulars seeded for knock-for-knock handling.',
                ])->toArray()
            );

            $tpVehicle = null;
            if (in_array($row['damage'], ['TP', 'OD & TP'], true)) {
                $tpVehicle = VehicleParticular::updateOrCreate(
                    [
                        'claim_id' => $claim->id,
                        'type' => 'TP',
                    ],
                    VehicleParticular::factory()->make([
                        'claim_id' => $claim->id,
                        'type' => 'TP',
                        'remarks' => 'Third-party vehicle particulars seeded for knock-for-knock handling.',
                    ])->toArray()
                );
            }

            DriverLicense::updateOrCreate(
                [
                    'claim_id' => $claim->id,
                    'type' => 'OD',
                ],
                DriverLicense::factory()->make([
                    'claim_id' => $claim->id,
                    'type' => 'OD',
                    'remarks' => 'Driver license details seeded for the insured vehicle.',
                ])->toArray()
            );

            if ($tpVehicle) {
                DriverLicense::updateOrCreate(
                    [
                        'claim_id' => $claim->id,
                        'type' => 'TP',
                    ],
                    DriverLicense::factory()->make([
                        'claim_id' => $claim->id,
                        'type' => 'TP',
                        'remarks' => 'Driver license details seeded for the third-party vehicle.',
                    ])->toArray()
                );
            }

            IncidentDetail::updateOrCreate(
                ['claim_id' => $claim->id],
                IncidentDetail::factory()->make([
                    'claim_id' => $claim->id,
                    'remarks' => 'Incident details seeded for a full knock-for-knock report flow.',
                ])->toArray()
            );

            PoliceReport::updateOrCreate(
                ['claim_id' => $claim->id],
                PoliceReport::factory()->make([
                    'claim_id' => $claim->id,
                    'remarks' => 'Police report seeded for knock-for-knock verification.',
                ])->toArray()
            );

            StatusReport::updateOrCreate(
                [
                    'claim_id' => $claim->id,
                    'title' => 'Knock for Knock Review',
                ],
                StatusReport::factory()->make([
                    'claim_id' => $claim->id,
                    'title' => 'Knock for Knock Review',
                    'remarks' => 'Initial knock-for-knock inspection completed and counterpart vehicle details verified.',
                ])->toArray()
            );

            SurveyVisit::updateOrCreate(
                [
                    'claim_id' => $claim->id,
                    'type' => 'OD',
                ],
                SurveyVisit::factory()->make([
                    'claim_id' => $claim->id,
                    'type' => 'OD',
                    'remarks' => 'Survey visit completed for knock-for-knock handling.',
                ])->toArray()
            );

            if ($tpVehicle) {
                SurveyVisit::updateOrCreate(
                    [
                        'claim_id' => $claim->id,
                        'type' => 'TP',
                    ],
                    SurveyVisit::factory()->make([
                        'claim_id' => $claim->id,
                        'type' => 'TP',
                        'remarks' => 'Third-party survey visit completed for knock-for-knock handling.',
                    ])->toArray()
                );
            }

            LossAssessmentItem::updateOrCreate(
                [
                    'claim_id' => $claim->id,
                    'type' => 'OD',
                    'item_name' => 'Front Bumper Assembly',
                ],
                LossAssessmentItem::factory()->make([
                    'claim_id' => $claim->id,
                    'type' => 'OD',
                    'item_name' => 'Front Bumper Assembly',
                    'remarks' => 'OD loss item seeded for knock-for-knock report.',
                ])->toArray()
            );

            if ($tpVehicle) {
                LossAssessmentItem::updateOrCreate(
                    [
                        'claim_id' => $claim->id,
                        'type' => 'TP',
                        'item_name' => 'Headlight Right',
                    ],
                    LossAssessmentItem::factory()->make([
                        'claim_id' => $claim->id,
                        'type' => 'TP',
                        'tp_vehicle_particular_id' => $tpVehicle->id,
                        'item_name' => 'Headlight Right',
                        'remarks' => 'TP loss item seeded for knock-for-knock report.',
                    ])->toArray()
                );
            }

            ExecutiveSummary::updateOrCreate(
                ['claim_id' => $claim->id],
                [
                    'remarks' => 'This file is being handled under the knock-for-knock process. Standard survey sections and supporting records have been prepared for the full report flow.',
                ]
            );

            Enclosure::updateOrCreate(
                ['claim_id' => $claim->id],
                Enclosure::factory()->make([
                    'claim_id' => $claim->id,
                    'remarks' => 'Seeded enclosure record for knock-for-knock report rendering.',
                ])->toArray()
            );

            PerformaInvoice::updateOrCreate(
                ['claim_id' => $claim->id],
                [
                    'invoice_type' => $index % 2 === 0 ? 'local' : 'outstation',
                    'report_no' => sprintf('KFK-PI-%04d', $claim->id),
                    'subtotal' => 7900,
                    'vat_amount' => 1027,
                    'total' => 8927,
                    'items' => [
                        [
                            'particular' => 'Professional Fee (Location)',
                            'locked_particular' => true,
                            'qty' => 1,
                            'rate' => 6000,
                            'amount' => 6000,
                            'remarks' => 'Knock-for-knock field survey fee',
                            'detail' => '',
                            'bill_name' => '',
                            'bill_data' => '',
                            'bills' => [],
                        ],
                        [
                            'particular' => 'By Road Travel',
                            'locked_particular' => false,
                            'qty' => 1,
                            'rate' => 1400,
                            'amount' => 1400,
                            'remarks' => 'Travel for site inspection',
                            'detail' => 'Seeded route',
                            'bill_name' => '',
                            'bill_data' => '',
                            'bills' => [],
                        ],
                        [
                            'particular' => 'Photographs',
                            'locked_particular' => false,
                            'qty' => 4,
                            'rate' => 125,
                            'amount' => 500,
                            'remarks' => 'Survey photographs',
                            'detail' => '',
                            'bill_name' => '',
                            'bill_data' => '',
                            'bills' => [],
                        ],
                    ],
                    'remarks' => 'Seeded performa invoice for knock-for-knock report flow.',
                ]
            );

            $deputationQuotationSeed = DeputationQuotation::factory()->make([
                'claim_id' => $claim->id,
                'remarks' => 'Seeded quotation timeline for knock-for-knock handling.',
            ]);

            $deputationQuotation = DeputationQuotation::updateOrCreate(
                ['claim_id' => $claim->id],
                [
                    'deputation_date' => $deputationQuotationSeed->deputation_date,
                    'document_received_date' => $deputationQuotationSeed->document_received_date,
                    'report_submission_date' => $deputationQuotationSeed->report_submission_date,
                    'bill_date' => $deputationQuotationSeed->bill_date,
                    'reason_of_delay' => $deputationQuotationSeed->reason_of_delay,
                    'remarks' => $deputationQuotationSeed->remarks,
                ]
            );

            $workshopId = Workshop::query()->inRandomOrder()->value('id');
            if ($workshopId) {
                DeputationQuotationEntry::updateOrCreate(
                    [
                        'deputation_quotation_id' => $deputationQuotation->id,
                        'entry_type' => 'quotation',
                        'claim_type' => 'od',
                    ],
                    [
                        'workshop_id' => $workshopId,
                        'tp_vehicle_particular_id' => null,
                        'amount' => 85000,
                    ]
                );

                DeputationQuotationEntry::updateOrCreate(
                    [
                        'deputation_quotation_id' => $deputationQuotation->id,
                        'entry_type' => 'invoice',
                        'claim_type' => 'od',
                    ],
                    [
                        'workshop_id' => $workshopId,
                        'tp_vehicle_particular_id' => null,
                        'amount' => 79250,
                    ]
                );

                if ($tpVehicle) {
                    DeputationQuotationEntry::updateOrCreate(
                        [
                            'deputation_quotation_id' => $deputationQuotation->id,
                            'entry_type' => 'quotation',
                            'claim_type' => 'tp',
                        ],
                        [
                            'workshop_id' => $workshopId,
                            'tp_vehicle_particular_id' => $tpVehicle->id,
                            'amount' => 43500,
                        ]
                    );
                }
            }
        }
    }
}
