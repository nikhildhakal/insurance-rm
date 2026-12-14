<?php

namespace App\Jobs;

use App\Models\Claim;
use App\Models\Company;
use App\Models\Item;
use App\Models\LossAssessmentItem;
use App\Models\VehicleModel;
use App\Models\VehicleParticular;
use App\Models\WorkshopRecord;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncLossAssessmentItemsToMarketData implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $clientId,
        public int $claimId,
        public array $lossAssessmentItemIds
    ) {}

    public function handle(): void
    {
        $claim = Claim::with([
            'vehicleParticulars',
            'deputationQuotation.entries.workshop',
        ])
            ->where('id', $this->claimId)
            ->where('client_id', $this->clientId)
            ->first();

        if (!$claim) {
            return;
        }

        $lossAssessmentItems = LossAssessmentItem::with('tpVehicleParticular')
            ->where('client_id', $this->clientId)
            ->where('claim_id', $this->claimId)
            ->whereIn('id', $this->lossAssessmentItemIds)
            ->get();

        $workshopId = $this->resolveWorkshopId($claim);

        foreach ($lossAssessmentItems as $lossAssessmentItem) {
            $itemName = $this->normalizeItemName($lossAssessmentItem->item_name);
            if ($itemName === null) {
                continue;
            }

            try {
                $item = Item::firstOrCreate(['name' => $itemName]);

                if (!$workshopId) {
                    continue;
                }

                $vehicleParticular = $this->resolveVehicleParticular($claim, $lossAssessmentItem);
                if (!$vehicleParticular) {
                    continue;
                }

                $marketReference = $this->resolveMarketReference($vehicleParticular);
                if (!$marketReference) {
                    continue;
                }

                WorkshopRecord::updateOrCreate(
                    [
                        'workshop_id' => $workshopId,
                        'company_id' => $marketReference['company_id'],
                        'model_id' => $marketReference['model_id'],
                        'item_id' => $item->id,
                        'date' => now()->toDateString(),
                    ],
                    [
                        'rate' => $lossAssessmentItem->rate,
                        'quantity' => max(1, (int) round((float) $lossAssessmentItem->quantity)),
                        'quotation_amount' => $lossAssessmentItem->claimed_amount,
                        'assessed_amount' => $lossAssessmentItem->assessed_amount,
                        'bill_type' => $this->normalizeBillType($lossAssessmentItem->tax_type),
                        'remarks' => $lossAssessmentItem->remarks,
                    ]
                );
            } catch (\Throwable $e) {
                Log::warning('Failed to sync loss assessment item to market data', [
                    'client_id' => $this->clientId,
                    'claim_id' => $this->claimId,
                    'loss_assessment_item_id' => $lossAssessmentItem->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    private function normalizeItemName(?string $name): ?string
    {
        $normalized = trim(preg_replace('/\s+/', ' ', (string) $name));

        return $normalized === '' ? null : $normalized;
    }

    private function resolveWorkshopId(Claim $claim): ?int
    {
        $deputationQuotation = $claim->deputationQuotation;
        if (!$deputationQuotation) {
            return null;
        }

        $workshopId = $deputationQuotation->entries()
            ->whereNotNull('workshop_id')
            ->orderByDesc('id')
            ->value('workshop_id');

        return $workshopId ? (int) $workshopId : null;
    }

    private function resolveVehicleParticular(Claim $claim, LossAssessmentItem $lossAssessmentItem): ?VehicleParticular
    {
        if ($lossAssessmentItem->tp_vehicle_particular_id) {
            $vehicleParticular = $claim->vehicleParticulars
                ->firstWhere('id', (int) $lossAssessmentItem->tp_vehicle_particular_id);

            if ($vehicleParticular) {
                return $vehicleParticular;
            }
        }

        $lossType = strtoupper(trim((string) $lossAssessmentItem->type));
        if ($lossType !== '') {
            $vehicleParticular = $claim->vehicleParticulars
                ->firstWhere('type', $lossType);

            if ($vehicleParticular) {
                return $vehicleParticular;
            }
        }

        return $claim->vehicleParticulars->first();
    }

    private function resolveMarketReference(VehicleParticular $vehicleParticular): ?array
    {
        $companyName = trim((string) $vehicleParticular->manufacturing_company);
        $modelName = trim((string) $vehicleParticular->make_model);

        if ($companyName === '' || $modelName === '') {
            return null;
        }

        $company = Company::firstOrCreate(['name' => $companyName]);

        $year = $vehicleParticular->manufactured_year;
        $normalizedYear = is_numeric($year) && strlen((string) $year) === 4 ? (int) $year : null;

        $model = VehicleModel::firstOrCreate([
            'company_id' => $company->id,
            'name' => $modelName,
            'year' => $normalizedYear,
        ]);

        return [
            'company_id' => $company->id,
            'model_id' => $model->id,
        ];
    }

    private function normalizeBillType(?string $taxType): string
    {
        return strtolower(trim((string) $taxType)) === 'vat' ? 'vat' : 'pan';
    }
}
