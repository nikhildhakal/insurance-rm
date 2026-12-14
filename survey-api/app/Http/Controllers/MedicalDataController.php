<?php

namespace App\Http\Controllers;

use App\Models\MedicalData;
use App\Models\DamageType;
use App\Models\MedicalMainLoss;
use App\Models\MedicalSubLossType;
use Illuminate\Http\Request;

class MedicalDataController extends Controller
{
    public function damageTypes()
    {
        return response()->json(DamageType::query()->orderBy('id')->get());
    }

    public function subLossTypes(Request $request)
    {
        $damageId = $request->query('damage_id');
        $q = MedicalSubLossType::query();
        if ($damageId) $q->where('damage_id', $damageId);
        return response()->json($q->orderBy('display_name')->get());
    }

    public function mainLosses(Request $request)
    {
        $damageId = $request->query('damage_id');
        $subId = $request->query('sub_loss_type_id');
        $q = MedicalMainLoss::query();
        if ($damageId) $q->where('damage_id', $damageId);
        if ($subId) $q->where('sub_loss_type_id', $subId);
        return response()->json($q->orderBy('display_name')->get());
    }

    public function index($claimId)
    {
        $records = MedicalData::with(['damageType', 'subLossType', 'mainLoss'])
            ->where('claim_id', $claimId)
            ->orderByDesc('id')
            ->get();

        return response()->json($records);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'claim_id' => 'required|exists:claims,id',
            'damage_id' => 'nullable|exists:damage_types,id',
            'sub_loss_type_id' => 'nullable|exists:medical_sub_loss_types,id',
            'sub_loss_type_ids' => 'nullable|array',
            'sub_loss_type_ids.*' => 'exists:medical_sub_loss_types,id',
            'main_loss_id' => 'nullable|exists:medical_main_losses,id',
            'main_loss_ids' => 'nullable|array',
            'main_loss_ids.*' => 'exists:medical_main_losses,id',
            'amount' => 'nullable|numeric|min:0',
            'main_loss_amounts' => 'nullable|array',
            'main_loss_amounts.*' => 'nullable|numeric|min:0',
            'hospital_name' => 'nullable|string',
            'patient_name' => 'nullable|string',
            'breakdown' => 'nullable|string',
            'breakdown_items' => 'nullable|array',
            'breakdown_items.*' => 'nullable|numeric|min:0',
            'medical_expenses' => 'nullable|numeric|min:0',
        ]);

        // If multiple main losses provided, replace existing group for this claim/damage/subtype
        $claimId = $validated['claim_id'];
        $damageId = $validated['damage_id'] ?? null;
        $subId = $validated['sub_loss_type_id'] ?? null;
        $subIds = !empty($validated['sub_loss_type_ids'])
            ? $validated['sub_loss_type_ids']
            : ($subId ? [$subId] : [null]);

        if (!empty($validated['sub_loss_type_ids']) || !empty($validated['main_loss_ids'])) {
            $mainIds = !empty($validated['main_loss_ids'])
                ? $validated['main_loss_ids']
                : [$validated['main_loss_id'] ?? null];
            $mainLossAmounts = $validated['main_loss_amounts'] ?? [];

            foreach ($subIds as $sid) {
                MedicalData::where('claim_id', $claimId)
                    ->where('damage_id', $damageId)
                    ->when($sid, fn ($query) => $query->where('sub_loss_type_id', $sid), fn ($query) => $query->whereNull('sub_loss_type_id'))
                    ->delete();
            }

            $created = [];
            foreach ($subIds as $sid) {
                foreach ($mainIds as $mid) {
                    $created[] = MedicalData::create([
                        'claim_id' => $claimId,
                        'damage_id' => $damageId,
                        'sub_loss_type_id' => $sid,
                        'main_loss_id' => $mid,
                        'amount' => $mid && array_key_exists((string) $mid, $mainLossAmounts)
                            ? $mainLossAmounts[(string) $mid]
                            : ($validated['amount'] ?? null),
                        'hospital_name' => $validated['hospital_name'] ?? null,
                        'patient_name' => $validated['patient_name'] ?? null,
                        'breakdown' => !empty($validated['breakdown_items']) ? json_encode($validated['breakdown_items']) : ($validated['breakdown'] ?? null),
                        'medical_expenses' => $validated['medical_expenses'] ?? null,
                    ]);
                }
            }

            return response()->json($created, 201);
        }

        // Single record fallback (backwards compatible)
        $data = [
            'claim_id' => $claimId,
            'damage_id' => $damageId,
            'sub_loss_type_id' => $subId,
            'main_loss_id' => $validated['main_loss_id'] ?? null,
            'amount' => $validated['amount'] ?? null,
            'hospital_name' => $validated['hospital_name'] ?? null,
            'patient_name' => $validated['patient_name'] ?? null,
            'breakdown' => !empty($validated['breakdown_items']) ? json_encode($validated['breakdown_items']) : ($validated['breakdown'] ?? null),
            'medical_expenses' => $validated['medical_expenses'] ?? null,
        ];

        $record = MedicalData::create($data);

        return response()->json($record, 201);
    }

    public function destroy($id)
    {
        $record = MedicalData::findOrFail($id);
        $record->delete();
        return response()->json(['success' => true]);
    }
}
