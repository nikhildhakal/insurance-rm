<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['Motor Insurance', 'मोटर बीमा', [
                'Motorcycle InsurancePolicy',
                'Private Vehicle  Insurance Policy',
                'Commercial Vehicle Normal Good Carrying Insurance Policy',
                'Commercial Vehicle Hazardous Good Carrying Insurance Policy',
                'Commercial Vehicle Passenger Carrying Insurance Policy',
                'Taxi Insurance Policy',
                'Tempo/E-Rikshwa Insurance Policy',
                'Agriculture & Foresty Vehicle Insurance Policy',
                'Construction Equipment Vehicle Insurance Policy',
                'Electrical/ Solar Vehicle Insurance Policy',
                'Tractor & Power Trailer Insurance Policy',
                'Electric Commercial Vehicle Passenger Carrying Insurance Policy',
            ]],
            ['Property Insurance', 'सम्पत्ती बीमा', [
                ['Normal Property Policy', 'सामान्य सम्पत्ति बीमालेख'],
                ['Short Period Property Policy', 'छोटो अवधिको सम्पत्ति बीमालेख'],
                ['Valued Property Policy', 'मूल्यांकित सम्पत्ति बीमालेख'],
                ['Floating Property Policy', 'फ्लोटिङ्ग सम्पत्ति बीमालेख'],
                ['Declaration Property Policy', 'घोषण सम्पत्ति बीमालेख'],
                ['Floating Declaration Property Policy', 'फ्लोटिङ्ग घोषण सम्पत्ति बीमालेख'],
                ['Re-instatement Property Policy', 'पुनस्र्थापन सम्पत्ति बीमालेख'],
            ]],
            ['Marine Insurance', 'सामुद्रिक बीमा', ['All Marine Insurance Policy']],
            ['Engineering Insurance', 'ईन्जिनियरिङ्ग बीमा', [
                'Contractors All Risk Insurance Policy',
                'Contractors Plant & Machinery Insurance Policy',
                'Electronic Equipments Insurance Policy',
                'Erection All Risk Insurance Policy',
                'Machinery Insurance Policy',
                'Boiler Pressure Plant Insurance Policy',
                'Machinery loss of profit insurance Policy',
            ]],
            ['Aviation Insurance', 'हवाई बीमा', ['Aviation Hull, Liability & Spare Parts Insurance Policy']],
            ['Agriculture Insurance', 'कृषि बीमा', [
                'Cattle Insurance Policy',
                'Poultry Insurance Policy',
                'Fish Insurance Policy',
                'Banana Insurance Policy',
                'Fruits Insurance Policy',
                'Honey Bee Insurance Policy',
                'Mushroom Insurance Policy',
                'Ostrich Insurance Policy',
                'Potato Insurance Policy',
                'Paddy Insurance Policy',
                'Seed Production Insurance Policy',
                'Sugarcane Insurance Policy',
                'Vegetables Insurance Policy',
                'Cardamom Insurance Policy',
                'Coffee Insurance Policy',
                'Tea Insurance Policy',
                'Goat Insurance Policy',
                'Pig Insurance Policy',
            ]],
            ['Micro Insurance Insurance', 'लघु बीमा', [
                'Personal Accident Micro Insurance Policy',
                'Health Micro Insurance Policy',
                'House hold Micro Insurance Policy',
                'Property Micro Insurance Policy',
            ]],
            ['Miscellaneous Insurance', 'विविध बीमा', [
                'Personal Accident Insurance Policy',
                'Group Personal Accident Insurance Policy',
                'Burglary & House Breaking Insurance Policy',
                'Cash In Transit Insurance Policy',
                'Professional Indemnity Insurance Policy',
                'Fidelity Guarantee Insurance Policy',
                'Group Medical Benefits Hospital Expenses Insurance Policy',
                'Public Liability Insurance Policy',
                'Bankers Blanket Indemnity Insurance Policy',
                'All Risk Insurance Policy',
                'Travel Insurance Policy',
                'Trekking Insurance Policy',
                'Cash Insurance Policy',
                'Sport Insurance Policy',
            ]],
        ];

        foreach ($departments as [$department, $departmentNp, $products]) {
            $departmentModel = Department::firstOrCreate(
                ['name' => $department],
                ['name_np' => $departmentNp]
            );

            foreach ($products as $productItem) {
                if (is_array($productItem)) {
                    [$name, $nameNp] = $productItem;
                } else {
                    $name = $productItem;
                    $nameNp = $productItem;
                }

                $departmentCode = Str::slug($department);
                $productCode = Str::slug($department . '-' . $name);

                $product = Product::withTrashed()
                    ->where('product_code', $productCode)
                    ->orWhere(fn($query) => $query
                        ->where('department_name', $department)
                        ->where('product_name', $name))
                    ->orderByRaw('CASE WHEN product_code = ? THEN 0 ELSE 1 END', [$productCode])
                    ->orderByRaw('CASE WHEN deleted_at IS NULL THEN 0 ELSE 1 END')
                    ->orderBy('id')
                    ->first();

                if (!$product) {
                    $product = new Product();
                }

                $product->fill([
                    'department_id' => $departmentModel->id,
                    'department_code' => $departmentCode,
                    'product_code' => $productCode,
                    'department_name' => $department,
                    'department_name_np' => $departmentNp,
                    'product_name' => $name,
                    'product_name_np' => $nameNp,
                ]);
                $product->deleted_at = null;
                $product->save();
            }
        }
    }
}
