<?php

use App\Models\LookupType;
use App\Models\LookupValue;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('lookup_values', 'applies_to')) {
            Schema::table('lookup_values', function (Blueprint $table) {
                // product codes this value is limited to; null = every product
                $table->json('applies_to')->nullable()->after('sort_order');
            });
        }

        $code = fn (string $name) => Str::slug('Motor Insurance-'.$name);

        $motorcycle = [$code('Motorcycle InsurancePolicy'), $code('Motorcycle Insurance Policy')];
        $private = [$code('Private Vehicle  Insurance Policy'), $code('Electrical/ Solar Private Vehicle Insurance Policy')];
        $goods = [
            $code('Commercial Vehicle Normal Good Carrying Insurance Policy'),
            $code('Commercial Vehicle Hazardous Good Carrying Insurance Policy'),
        ];
        $passenger = [
            $code('Commercial Vehicle Passenger Carrying Insurance Policy'),
            $code('Electric Commercial Vehicle Passenger Carrying Insurance Policy'),
            $code('Electric Commercial Passenger Carrying Vehicle Policy'),
        ];
        $taxi = [$code('Taxi Insurance Policy')];
        $tempo = [$code('Tempo/E-Rikshwa Insurance Policy'), $code('Electrical/ Solar Vehicle Insurance Policy')];
        $heavy = [
            $code('Agriculture & Foresty Vehicle Insurance Policy'),
            $code('Construction Equipment Vehicle Insurance Policy'),
            $code('Tractor & Power Trailer Insurance Policy'),
        ];

        // Category letter on zonal / provincial plates: [code, label, products]
        $ownership = [
            ['Ka', 'Private – Heavy / medium (Ka)', array_merge($private, $heavy)],
            ['Cha', 'Private – Light (Cha)', array_merge($private, $heavy)],
            ['Pa', 'Private – Two / three-wheeler (Pa)', array_merge($motorcycle, $tempo)],
            ['Kha', 'Public – Heavy / medium (Kha)', array_merge($goods, $passenger, $heavy)],
            ['Ja', 'Public – Light (Ja)', array_merge($goods, $passenger, $taxi, $heavy)],
            ['Pha', 'Public – Two / three-wheeler (Pha)', array_merge($motorcycle, $tempo)],
            ['Ga', 'Government – Heavy / medium (Ga)', array_merge($private, $goods, $passenger, $heavy)],
            ['Jha', 'Government – Light (Jha)', array_merge($private, $goods, $passenger, $heavy)],
            ['Ba', 'Government – Two / three-wheeler (Ba)', array_merge($motorcycle, $tempo)],
            ['Gha', 'National corporation – Heavy / medium (Gha)', array_merge($private, $goods, $passenger, $heavy)],
            ['Nya', 'National corporation – Light (Nya)', array_merge($private, $goods, $passenger, $heavy)],
            ['Ya', 'Tourist – All sizes (Ya)', array_merge($motorcycle, $private, $passenger, $taxi)],
        ];

        // Embossed plates: vehicle category A to K
        $embossed = [
            ['A', 'A – Motorcycle, scooter, moped', $motorcycle],
            ['B', 'B – Car, jeep, cargo / delivery van', array_merge($private, $taxi, $goods)],
            ['C', 'C – Tempo, auto rickshaw', $tempo],
            ['C1', 'C1 – E-rickshaw', $tempo],
            ['D', 'D – Power tiller', $heavy],
            ['E', 'E – Tractor', $heavy],
            ['F', 'F – Minibus, mini truck', array_merge($goods, $passenger)],
            ['G', 'G – Truck, bus, lorry', array_merge($goods, $passenger)],
            ['H', 'H – Road roller, dozer', $heavy],
            ['H1', 'H1 – Dozer', $heavy],
            ['H2', 'H2 – Road roller', $heavy],
            ['I', 'I – Crane, fire brigade, loader', $heavy],
            ['I1', 'I1 – Crane', $heavy],
            ['I2', 'I2 – Fire brigade', $heavy],
            ['I3', 'I3 – Loader', $heavy],
            ['J1', 'J1 – Excavator', $heavy],
            ['J2', 'J2 – Backhoe loader', $heavy],
            ['J3', 'J3 – Grader', $heavy],
            ['J4', 'J4 – Forklift', $heavy],
            ['J5', 'J5 – Other heavy equipment', $heavy],
            ['K', 'K', null],
        ];

        $this->seed('vehicle_registration_category', 'Vehicle Registration Category', $ownership);
        $this->seed('vehicle_embossed_category', 'Vehicle Registration Category (Embossed Plates)', $embossed);
    }

    private function seed(string $typeCode, string $label, array $rows): void
    {
        $type = LookupType::updateOrCreate(
            ['code' => $typeCode],
            ['label' => $label, 'value_type' => 'select', 'is_active' => true]
        );

        foreach ($rows as $i => [$code, $valueLabel, $products]) {
            LookupValue::updateOrCreate(
                ['lookup_type_id' => $type->id, 'code' => $code],
                [
                    'value_en' => $valueLabel,
                    'sort_order' => $i + 1,
                    'is_active' => true,
                    'applies_to' => $products ? array_values(array_unique($products)) : null,
                ]
            );
        }
    }

    public function down(): void
    {
        LookupType::whereIn('code', ['vehicle_registration_category', 'vehicle_embossed_category'])->delete();

        if (Schema::hasColumn('lookup_values', 'applies_to')) {
            Schema::table('lookup_values', function (Blueprint $table) {
                $table->dropColumn('applies_to');
            });
        }
    }
};
