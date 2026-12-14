<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReinsuranceCalculation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReinsuranceCalculationController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'product_id' => 'required|exists:products,id',
            'year' => 'nullable|string|max:20',
            'policy_id' => 'nullable|exists:policies,id',
        ]);

        $query = ReinsuranceCalculation::query()
            ->where('department_id', $request->query('department_id'))
            ->where('product_id', $request->query('product_id'))
            ->when($request->filled('year'), fn ($q) => $q->where('year', $request->query('year')))
            ->when(
                !empty($data['policy_id']),
                fn ($q) => $q->where('policy_id', $data['policy_id']),
                fn ($q) => $q->whereNull('policy_id')
            );

        $rows = $query->orderBy('row_order')->get();
        if ($request->filled('policy_id') && $rows->isEmpty()) {
            $rows = ReinsuranceCalculation::query()
                ->where('department_id', $data['department_id'])
                ->where('product_id', $data['product_id'])
                ->when(isset($data['year']), fn ($q) => $q->where('year', $data['year']))
                ->whereNull('policy_id')
                ->orderBy('row_order')
                ->get();
        }
        $section = null;
        $displayRows = $rows->map(function ($row) use (&$section) {
            $saved = collect($row->toArray())->except(['id', 'department_id', 'product_id', 'created_at', 'updated_at'])->all();
            $rowSection = $saved['section'] ?: $section;
            $saved['section'] = $rowSection !== $section ? $rowSection : null;
            $section = $rowSection;
            return $saved;
        })->values();

        return response()->json([
            'rows' => $displayRows,
            'total_sum_insured' => $rows->first()?->total_sum_insured,
            'total_premium' => $rows->first()?->total_premium,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'product_id' => 'required|exists:products,id',
            'policy_id' => 'nullable|exists:policies,id',
            'year' => 'required|string|max:20',
            'total_sum_insured' => 'nullable|numeric',
            'total_premium' => 'nullable|numeric',
            'rows' => 'required|array',
        ]);

        DB::transaction(function () use ($data) {
            ReinsuranceCalculation::where('department_id', $data['department_id'])
                ->where('product_id', $data['product_id'])
                ->where('year', $data['year'])
                ->when(
                    !empty($data['policy_id']),
                    fn ($q) => $q->where('policy_id', $data['policy_id']),
                    fn ($q) => $q->whereNull('policy_id')
                )
                ->delete();

            $section = null;
            foreach ($data['rows'] as $order => $row) {
                $section = $row['section'] ?? $section;
                ReinsuranceCalculation::create([
                    'department_id' => $data['department_id'],
                    'product_id' => $data['product_id'],
                    'policy_id' => $data['policy_id'] ?? null,
                    'year' => $data['year'],
                    'row_order' => $order,
                    'section' => $section,
                    'is_total' => (bool) ($row['is_total'] ?? false),
                    'is_remaining' => (bool) ($row['is_remaining'] ?? false),
                    'ri_company' => $row['ri_company'] ?? null,
                    'broker' => $row['broker'] ?? null,
                    'share_percentage' => $this->number($row['share_percentage'] ?? null),
                    'sum_insured' => $this->number($row['sum_insured'] ?? null),
                    'premium' => $this->number($row['premium'] ?? null),
                    'ri_commission_rate' => $this->number($row['ri_commission_rate'] ?? null),
                    'ri_commission' => $this->number($row['ri_commission'] ?? null),
                    'tds_on_ri_commission' => $this->number($row['tds_on_ri_commission'] ?? null),
                    'net_ri_commission' => $this->number($row['net_ri_commission'] ?? null),
                    'total_sum_insured' => $data['total_sum_insured'] ?? null,
                    'total_premium' => $data['total_premium'] ?? null,
                ]);
            }
        });

        return response()->json(['message' => 'Calculation saved'], 201);
    }

    private function number($value): ?string
    {
        if ($value === null || $value === '') return null;
        $value = str_replace(',', '', (string) $value);
        return is_numeric($value) && is_finite((float) $value) ? $value : '0.0000';
    }
}
