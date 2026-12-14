<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Treaty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TreatyController extends Controller
{
    public function index(Request $request)
    {
        return Treaty::with(['department:id,name', 'product:id,product_name'])
            ->when($request->filled('year'), fn ($query) => $query->where('year', $request->query('year')))
            ->orderBy('sequence')->orderBy('id')->get();
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()?->id;
        $data['updated_by'] = $request->user()?->id;
        $treaty = DB::transaction(function () use ($data) {
            Treaty::where('year', $data['year'])
                ->where('sequence', '>=', $data['sequence'])
                ->orderByDesc('sequence')
                ->get()
                ->each(fn (Treaty $item) => $item->update(['sequence' => $item->sequence + 1]));

            return Treaty::create($data);
        });

        return response()->json($treaty->load(['department:id,name', 'product:id,product_name']), 201);
    }

    public function update(Request $request, Treaty $treaty)
    {
        $data = $this->validated($request);
        $updated = DB::transaction(function () use ($data, $treaty) {
            $oldYear = $treaty->year;
            $oldSequence = $treaty->sequence;
            $newYear = $data['year'];
            $newSequence = $data['sequence'];

            if ($oldYear !== $newYear || $oldSequence !== $newSequence) {
                $temporarySequence = Treaty::where('year', $oldYear)->max('sequence') + 1;
                $treaty->update(['sequence' => $temporarySequence]);

                Treaty::where('year', $oldYear)->where('id', '!=', $treaty->id)->where('sequence', '>', $oldSequence)
                    ->orderBy('sequence')->get()
                    ->each(fn (Treaty $item) => $item->update(['sequence' => $item->sequence - 1]));

                Treaty::where('year', $newYear)->where('sequence', '>=', $newSequence)
                    ->orderByDesc('sequence')->get()
                    ->each(fn (Treaty $item) => $item->update(['sequence' => $item->sequence + 1]));
            }

            $treaty->update($data);
            return $treaty->fresh();
        });

        return $updated->load(['department:id,name', 'product:id,product_name']);
    }

    public function destroy(Treaty $treaty)
    {
        DB::transaction(function () use ($treaty) {
            $year = $treaty->year;
            $sequence = $treaty->sequence;
            $treaty->delete();
            Treaty::where('year', $year)->where('sequence', '>', $sequence)
                ->orderBy('sequence')->get()
                ->each(fn (Treaty $item) => $item->update(['sequence' => $item->sequence - 1]));
        });

        return response()->json(null, 204);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'department_id' => 'required|exists:departments,id',
            'product_id' => 'required|exists:products,id',
            'treaty_type' => 'required|string|max:100',
            'year' => 'required|string|max:20',
            'amount_limit' => 'nullable|numeric',
            'percent_limit' => 'nullable|numeric|min:0|max:100',
            'calculation_type' => 'nullable|string|max:50',
            'sequence' => 'required|integer|min:1',
            'distribution_type' => 'nullable|string|max:50',
            'disabled' => 'nullable|boolean',
        ]);
    }
}
