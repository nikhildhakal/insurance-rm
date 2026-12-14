<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TreatyType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TreatyTypeController extends Controller
{
    public function index()
    {
        return TreatyType::query()->orderBy('sequence')->orderBy('id')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:100|unique:treaty_types,name', 'sequence' => 'nullable|integer|min:1']);
        $data['sequence'] ??= (TreatyType::max('sequence') ?? 0) + 1;
        $data['created_by'] = $request->user()?->id;
        $data['updated_by'] = $request->user()?->id;
        return response()->json(TreatyType::create($data), 201);
    }

    public function update(Request $request, TreatyType $treaty_type)
    {
        $data = $request->validate(['name' => 'required|string|max:100|unique:treaty_types,name,' . $treaty_type->id, 'sequence' => 'sometimes|integer|min:1']);
        $data['updated_by'] = $request->user()?->id;
        DB::transaction(function () use ($treaty_type, $data) {
            if (array_key_exists('sequence', $data) && $data['sequence'] !== $treaty_type->sequence) {
                $old = $treaty_type->sequence;
                $new = $data['sequence'];
                if ($new < $old) TreatyType::whereBetween('sequence', [$new, $old - 1])->increment('sequence');
                else TreatyType::whereBetween('sequence', [$old + 1, $new])->decrement('sequence');
            }
            $treaty_type->update($data);
        });
        return $treaty_type->fresh();
    }

    public function destroy(TreatyType $treaty_type)
    {
        $treaty_type->delete();
        return response()->json(null, 204);
    }
}
