<?php

namespace App\Services;

use App\Models\ClasswiseVatSetting;
use App\Models\CommissionTdsSetting;
use App\Models\FieldOfficerTarget;
use App\Models\FiscalYear;

class FiscalYearSettingsTransferService
{
    public function transfer(FiscalYear $source, FiscalYear $destination, ?int $updatedBy): void
    {
        FieldOfficerTarget::where('fiscal_year', $source->fiscal_year)->get()
            ->each(fn (FieldOfficerTarget $setting) => FieldOfficerTarget::firstOrCreate(
                [
                    'field_officer_id' => $setting->field_officer_id,
                    'fiscal_year' => $destination->fiscal_year,
                ],
                ['targets' => $setting->targets, 'updated_by' => $updatedBy],
            ));

        CommissionTdsSetting::where('fiscal_year', $source->fiscal_year)->get()
            ->each(fn (CommissionTdsSetting $setting) => CommissionTdsSetting::firstOrCreate(
                [
                    'department_id' => $setting->department_id,
                    'agency_type' => $setting->agency_type,
                    'fiscal_year' => $destination->fiscal_year,
                ],
                [
                    'commission_percentage' => $setting->commission_percentage,
                    'is_default' => $setting->is_default,
                    'commission_tax_percentage' => $setting->commission_tax_percentage,
                    'updated_by' => $updatedBy,
                ],
            ));

        ClasswiseVatSetting::where('fiscal_year', $source->fiscal_year)->get()
            ->each(fn (ClasswiseVatSetting $setting) => ClasswiseVatSetting::firstOrCreate(
                [
                    'department_id' => $setting->department_id,
                    'product_id' => $setting->product_id,
                    'fiscal_year' => $destination->fiscal_year,
                ],
                [
                    'vat_percentage' => $setting->vat_percentage,
                    'is_default' => $setting->is_default,
                    'updated_by' => $updatedBy,
                ],
            ));
    }
}
