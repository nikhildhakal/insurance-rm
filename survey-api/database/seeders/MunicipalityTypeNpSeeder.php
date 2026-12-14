<?php

namespace Database\Seeders;

use App\Models\Municipality;
use Illuminate\Database\Seeder;

class MunicipalityTypeNpSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            'महानगरपालिका' => ['Metropolitan City', 'Mahanagarpalika'],
            'उपमहानगरपालिका' => ['Sub-Metropolitan City', 'Upamahanagarpalika'],
            'नगरपालिका' => ['Municipality', 'Nagarpalika'],
            'गाउँपालिका' => ['Rural Municipality', 'Gaunpalika'],
            'संरक्षण क्षेत्र' => ['Conservation Area'],
            'मध्यवर्ती क्षेत्र' => ['Buffer Zone'],
            'वन्यजन्तु आश्रयस्थल' => ['Wildlife Sanctuary'],
            'वन आरक्ष' => ['Forest Reserve'],
        ];

        foreach ($types as $typeNp => $typeNames) {
            Municipality::query()
                ->whereIn('type', $typeNames)
                ->update(['type_np' => $typeNp]);
        }
    }
}
