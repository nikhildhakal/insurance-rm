<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BranchType;
use App\Models\RegionalOffice;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BranchLookupController extends Controller
{
    public function index(string $type)
    {
        $model = $this->model($type);
        return $model::orderBy('name')->get();
    }

    public function store(Request $request, string $type)
    {
        $model = $this->model($type);
        $data = $request->validate(['name' => 'required|string|max:255|unique:' . $model->getTable() . ',name']);
        return response()->json($model::create($data), 201);
    }

    public function update(Request $request, string $type, int $id)
    {
        $model = $this->model($type);
        $item = $model::findOrFail($id);
        $data = $request->validate(['name' => ['required', 'string', 'max:255', Rule::unique($model->getTable(), 'name')->ignore($item->id)]]);
        // Regional offices are referenced by id, so renaming needs no branch updates.
        if ($type === 'types') {
            Branch::where('type_of_branch', $item->name)->update(['type_of_branch' => $data['name']]);
        }
        $item->update($data);
        return $item->fresh();
    }

    public function destroy(string $type, int $id)
    {
        $model = $this->model($type);
        $item = $model::findOrFail($id);
        // Deleting a regional office nulls branches.regional_office_id via the foreign key.
        if ($type === 'types') {
            Branch::where('type_of_branch', $item->name)->update(['type_of_branch' => null]);
        }
        $item->delete();
        return response()->noContent();
    }

    private function model(string $type)
    {
        abort_unless(in_array($type, ['types', 'regional-offices'], true), 404);
        return $type === 'types' ? new BranchType() : new RegionalOffice();
    }
}
