<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    public function userOptions()
    {
        return Branch::query()
            ->orderBy('branch_name_english')
            ->get(['id', 'branch_name_english', 'branch_code', 'disabled']);
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        return Branch::query()
            ->with('regionalOffice:id,name')
            ->when(! $request->boolean('include_disabled'), fn ($query) => $query->active())
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.strtolower($search).'%';
                $query->where(function ($q) use ($like) {
                    foreach (['type_of_branch', 'branch_name_english', 'branch_name_nepali', 'branch_code', 'external_branch_code', 'branch_address', 'province', 'district', 'local_level', 'tole', 'phone_no', 'email'] as $field) {
                        $q->orWhereRaw("LOWER(CAST($field AS CHAR)) like ?", [$like]);
                    }

                    $q->orWhereHas('regionalOffice', fn ($office) => $office->whereRaw('LOWER(name) like ?', [$like]));
                });
            })
            ->orderBy('branch_name_english')
            ->paginate((int) $request->query('per_page', 20));
    }

    public function show(Branch $branch)
    {
        return $branch->load('regionalOffice:id,name');
    }

    public function store(Request $request)
    {
        return response()->json(Branch::create($this->validated($request)), 201);
    }

    public function update(Request $request, Branch $branch)
    {
        $branch->update($this->validated($request));

        return $branch->fresh();
    }

    public function setDisabled(Request $request, Branch $branch)
    {
        $data = $request->validate(['disabled' => 'required|boolean']);
        $branch->update(['disabled' => $data['disabled']]);

        return $branch->fresh();
    }

    public function destroy(Branch $branch)
    {
        $branch->delete();

        return response()->json(null, 204);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'type_of_branch' => 'nullable|exists:branch_types,name',
            'regional_office_id' => 'nullable|integer|exists:regional_offices,id',
            'branch_name_english' => 'nullable|string|max:255',
            'branch_name_nepali' => 'nullable|string|max:255',
            'branch_code' => 'nullable|string|max:255',
            'external_branch_code' => 'nullable|string|max:255',
            'branch_address' => 'nullable|string|max:255',
            'province' => 'nullable|string|max:255', 'district' => 'nullable|string|max:255',
            'local_level' => 'nullable|string|max:255', 'ward_no' => 'nullable|string|max:255',
            'tole' => 'nullable|string|max:255', 'phone_no' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'location_name' => 'nullable|string|max:500',
        ]);

        return $data;
    }
}
