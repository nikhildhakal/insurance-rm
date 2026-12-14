<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Quarter;
use Illuminate\Http\Request;

class QuarterController extends Controller
{
    private function relations(): array { return ['fiscalYear:id,fiscal_year', 'updatedBy:id,name']; }

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        return Quarter::with($this->relations())
            ->when($request->filled('fiscal_year_id'), fn ($query) => $query->where('fiscal_year_id', $request->fiscal_year_id))
            ->when($search !== '', fn ($query) => $query->where('quarter', 'like', "%{$search}%"))
            ->latest('id')->paginate((int) $request->query('per_page', 20));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['updated_by'] = $request->user()?->id;
        return response()->json(Quarter::create($data)->load($this->relations()), 201);
    }

    public function update(Request $request, Quarter $quarter)
    {
        $data = $this->validated($request);
        $data['updated_by'] = $request->user()?->id;
        $quarter->update($data);
        return $quarter->fresh()->load($this->relations());
    }

    public function destroy(Quarter $quarter)
    {
        $quarter->delete();
        return response()->json(null, 204);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'fiscal_year_id' => 'nullable|exists:fiscal_years,id', 'quarter' => 'nullable|string|max:30',
            'start_date' => 'nullable|date', 'start_date_bs' => 'nullable|string|max:20',
            'end_date' => 'nullable|date|after_or_equal:start_date', 'end_date_bs' => 'nullable|string|max:20',
        ]);
    }
}
