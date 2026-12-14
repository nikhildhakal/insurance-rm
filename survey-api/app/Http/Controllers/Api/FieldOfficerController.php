<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FieldOfficer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FieldOfficerController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $branchId = $request->query('branch_id');

        return FieldOfficer::with('branch')
            ->when($branchId !== null && $branchId !== '', fn ($query) => $query->where('branch_id', $branchId))
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . strtolower($search) . '%';
                $query->where(function ($q) use ($like) {
                    foreach (['name_english', 'name_nepali', 'designation', 'full_address', 'marketing_code', 'contact_no', 'email', 'status'] as $field) {
                        $q->orWhereRaw("LOWER(CAST($field AS CHAR)) like ?", [$like]);
                    }
                });
            })
            ->latest('id')->paginate((int) $request->query('per_page', 20));
    }

    public function show(FieldOfficer $fieldOfficer)
    {
        return $fieldOfficer->load('branch');
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $marketingCode = trim((string) ($data['marketing_code'] ?? ''));
        if ($marketingCode === '') {
            do {
                $marketingCode = 'FO-' . Str::upper(Str::random(8));
            } while (FieldOfficer::where('marketing_code', $marketingCode)->exists());
        }

        $data['marketing_code'] = $marketingCode;
        $officer = FieldOfficer::create($data);
        return response()->json($officer->fresh()->load('branch'), 201);
    }

    public function update(Request $request, FieldOfficer $fieldOfficer)
    {
        $fieldOfficer->update($this->validated($request, $fieldOfficer));
        return $fieldOfficer->fresh()->load('branch');
    }

    public function destroy(FieldOfficer $fieldOfficer)
    {
        $fieldOfficer->delete();
        return response()->json(null, 204);
    }

    private function validated(Request $request, ?FieldOfficer $fieldOfficer = null): array
    {
        return $request->validate([
            'name_english' => 'required|string|max:255',
            'name_nepali' => 'nullable|string|max:255',
            'designation' => 'nullable|string|max:255',
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where(fn ($q) => $q->where('disabled', false))],
            'full_address' => 'nullable|string',
            'province' => 'nullable|integer|between:1,7',
            'district' => 'nullable|integer',
            'local_level' => 'nullable|integer',
            'ward_number' => 'nullable|integer|min:0',
            'tole' => 'nullable|string|max:255',
            'appointed_date_bs' => 'nullable|string|max:20',
            'gender' => 'nullable|in:Male,Female,Other',
            'contact_no' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'marketing_code' => ['nullable', 'string', 'max:255', Rule::unique('field_officers', 'marketing_code')->ignore($fieldOfficer?->id)],
            'status' => 'required|in:Active,Disable',
        ]);
    }
}
