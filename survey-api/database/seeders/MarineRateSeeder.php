<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\MarineRate;

class MarineRateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rates = [
            ['item_name' => 'Automobiles', 'all_risk' => 0.260, 'basic' => 0.140, 'minimum' => 0.060],
            ['item_name' => 'Bagged Cargo in Gunny/Jute Bags', 'all_risk' => 0.250, 'basic' => 0.150, 'minimum' => 0.060],
            ['item_name' => 'Bagged Cargo in Polythene/Double& woven scs', 'all_risk' => 0.220, 'basic' => 0.130, 'minimum' => 0.050],
            ['item_name' => 'Betlenuts', 'all_risk' => 0.500, 'basic' => 0.300, 'minimum' => 0.120],
            ['item_name' => 'Beverages & Mineral Water in glass bottles', 'all_risk' => 0.400, 'basic' => 0.250, 'minimum' => 0.100],
            ['item_name' => 'Beverages & Mineral Water in other packing', 'all_risk' => 0.300, 'basic' => 0.150, 'minimum' => 0.060],
            ['item_name' => 'Cable & Wires', 'all_risk' => 0.150, 'basic' => 0.100, 'minimum' => 0.040],
            ['item_name' => 'Cement', 'all_risk' => 0.500, 'basic' => 0.150, 'minimum' => 0.060],
            ['item_name' => 'Chemicals (non hazardous)', 'all_risk' => 0.300, 'basic' => 0.180, 'minimum' => 0.070],
            ['item_name' => 'Chemicals (hazardous)', 'all_risk' => 0.400, 'basic' => 0.250, 'minimum' => 0.100],
            ['item_name' => 'Chemicals (extra hazardous)', 'all_risk' => 0.500, 'basic' => 0.300, 'minimum' => 0.120],
            ['item_name' => 'Coal', 'all_risk' => 0.500, 'basic' => 0.400, 'minimum' => 0.300],
            ['item_name' => 'Carpets,Textiles, Hosiery & Garment Raw Materials & Products', 'all_risk' => 0.150, 'basic' => 0.100, 'minimum' => 0.040],
            ['item_name' => 'Cotton, Yarn, Thread', 'all_risk' => 0.100, 'basic' => 0.080, 'minimum' => 0.040],
            ['item_name' => 'Edible Oil & Ghee in bulk,tanks&tankers', 'all_risk' => 0.350, 'basic' => 0.200, 'minimum' => 0.080],
            ['item_name' => 'Edible Oil & Ghee in Drum, Jar & other packing', 'all_risk' => 0.220, 'basic' => 0.150, 'minimum' => 0.060],
            ['item_name' => 'Edible Items (Grains & Pulses)', 'all_risk' => 0.250, 'basic' => 0.150, 'minimum' => 0.060],
            ['item_name' => 'Edible Items (Oil Seeds)', 'all_risk' => 0.320, 'basic' => 0.170, 'minimum' => 0.070],
            ['item_name' => 'Edible Items (Others)', 'all_risk' => 0.250, 'basic' => 0.150, 'minimum' => 0.060],
            ['item_name' => 'Electric & Electronic Items', 'all_risk' => 0.300, 'basic' => 0.200, 'minimum' => 0.080],
            ['item_name' => 'Empty Gas Cylinder', 'all_risk' => 0.080, 'basic' => 0.050, 'minimum' => 0.030],
            ['item_name' => 'Fragile & Brittle Articles', 'all_risk' => 0.800, 'basic' => 0.500, 'minimum' => 0.200],
            ['item_name' => 'Fertilizer (In Bulk)', 'all_risk' => 0.500, 'basic' => 0.230, 'minimum' => 0.090],
            ['item_name' => 'Fertilizer (In Bags)', 'all_risk' => 0.400, 'basic' => 0.200, 'minimum' => 0.080],
            ['item_name' => 'Foot Ware', 'all_risk' => 0.200, 'basic' => 0.120, 'minimum' => 0.050],
            ['item_name' => 'Extra Hazardous Liquid Cargo & Chemicals in Tankar or Drums', 'all_risk' => 0.800, 'basic' => 0.500, 'minimum' => 0.200],
            ['item_name' => 'Extra Hazardous Liquid Cargo & Chemicals in other packing', 'all_risk' => 0.400, 'basic' => 0.250, 'minimum' => 0.100],
            ['item_name' => 'LPG in Tanker or Bullet', 'all_risk' => 0.400, 'basic' => 0.250, 'minimum' => 0.100],
            ['item_name' => 'LPG in Cylinders', 'all_risk' => 0.200, 'basic' => 0.120, 'minimum' => 0.050],
            ['item_name' => 'Machinery & Machinery Hand tools', 'all_risk' => 0.200, 'basic' => 0.100, 'minimum' => 0.040],
            ['item_name' => 'Machinery & Machinery other power tools', 'all_risk' => 0.300, 'basic' => 0.200, 'minimum' => 0.080],
            ['item_name' => 'Marble & Granite', 'all_risk' => 0.500, 'basic' => 0.300, 'minimum' => 0.120],
            ['item_name' => 'Metal-Billets, Ingots', 'all_risk' => 0.060, 'basic' => 0.040, 'minimum' => 0.020],
            ['item_name' => 'Metal Hardware/utensils & sheets', 'all_risk' => 0.080, 'basic' => 0.050, 'minimum' => 0.030],
            ['item_name' => 'Metal Scrap', 'all_risk' => 0.080, 'basic' => 0.050, 'minimum' => 0.030],
            ['item_name' => 'Matches & Alike', 'all_risk' => 0.900, 'basic' => 0.550, 'minimum' => 0.250],
            ['item_name' => 'News prints, Cardboards', 'all_risk' => 0.300, 'basic' => 0.150, 'minimum' => 0.060],
            ['item_name' => 'Books Maganines, Stationeries', 'all_risk' => 0.250, 'basic' => 0.120, 'minimum' => 0.050],
            ['item_name' => 'Others Paper/Stationeries', 'all_risk' => 0.300, 'basic' => 0.150, 'minimum' => 0.060],
            ['item_name' => 'Plywood & Particle Board', 'all_risk' => 0.250, 'basic' => 0.150, 'minimum' => 0.060],
            ['item_name' => 'Non Refrigerated/Insulated Perishable Items', 'all_risk' => 0.400, 'basic' => 0.200, 'minimum' => 0.080],
            ['item_name' => 'Refrigerated/Insulated Perishable Items', 'all_risk' => 0.300, 'basic' => 0.160, 'minimum' => 0.060],
            ['item_name' => 'Personal Effects & Household Goods', 'all_risk' => 2.000, 'basic' => 0.500, 'minimum' => 0.200],
            ['item_name' => 'Petroleum Fuel in Bulk', 'all_risk' => 0.800, 'basic' => 0.500, 'minimum' => 0.200],
            ['item_name' => 'Petroleum Fuel in Tanker & Others', 'all_risk' => 0.400, 'basic' => 0.250, 'minimum' => 0.100],
            ['item_name' => 'Pharmaceuticals, Medicines, Toileteries & Cosmetics', 'all_risk' => 0.250, 'basic' => 0.150, 'minimum' => 0.060],
            ['item_name' => 'Plastic Sheets', 'all_risk' => 0.180, 'basic' => 0.100, 'minimum' => 0.040],
            ['item_name' => 'Plastic Granules', 'all_risk' => 0.250, 'basic' => 0.150, 'minimum' => 0.060],
            ['item_name' => 'Other Plastic Goods', 'all_risk' => 0.200, 'basic' => 0.120, 'minimum' => 0.050],
            ['item_name' => 'Spare parts Electric & Electronic', 'all_risk' => 0.320, 'basic' => 0.220, 'minimum' => 0.090],
            ['item_name' => 'Spare parts Glass items', 'all_risk' => 0.800, 'basic' => 0.500, 'minimum' => 0.200],
            ['item_name' => 'Spare parts Mechanical', 'all_risk' => 0.250, 'basic' => 0.150, 'minimum' => 0.060],
            ['item_name' => 'Spare parts Rubber & Plastic items', 'all_risk' => 0.200, 'basic' => 0.120, 'minimum' => 0.050],
            ['item_name' => 'Straw, Grass, Hays, Baggase, Bran, Husk, Jute, Combustible Fibres & Alike', 'all_risk' => 0.700, 'basic' => 0.500, 'minimum' => 0.200],
            ['item_name' => 'Sugar in Bulk', 'all_risk' => 0.600, 'basic' => 0.350, 'minimum' => 0.140],
            ['item_name' => 'Sugar in other packing', 'all_risk' => 0.350, 'basic' => 0.200, 'minimum' => 0.080],
            ['item_name' => 'Timber & Wood', 'all_risk' => 0.150, 'basic' => 0.100, 'minimum' => 0.040],
            ['item_name' => 'Tobacco & Tobacco Leaf', 'all_risk' => 0.300, 'basic' => 0.200, 'minimum' => 0.100],
            ['item_name' => 'Tobacco product', 'all_risk' => 0.250, 'basic' => 0.150, 'minimum' => 0.060],
            ['item_name' => 'Bitumin', 'all_risk' => 0.350, 'basic' => 0.225, 'minimum' => 0.180],
        ];

        foreach ($rates as $rate) {
            MarineRate::create($rate);
        }
    }
}
