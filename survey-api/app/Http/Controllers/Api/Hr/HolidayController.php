<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\SaveHolidayRequest;
use App\Models\Holiday;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public holidays. Leave skips published holidays when counting days.
 * Saved leave keeps its day count; editing a holiday does not recount it.
 */
class HolidayController extends Controller
{
    /** HR sees drafts too; employees see published holidays only. */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $manage = $user->can('manage hr settings');
        abort_unless($manage || $user->can('request leave') || $user->can('view leaves'), 403);

        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'branch_id' => ['nullable', 'integer'],
        ]);

        $holidays = Holiday::query()
            ->with('branch:id,branch_name_english')
            ->when(! $manage, fn ($q) => $q->published())
            ->when(isset($filters['from']) || isset($filters['to']), fn ($q) => $q->overlapping(
                $filters['from'] ?? '0001-01-01', $filters['to'] ?? '9999-12-31',
            ))
            ->when($filters['branch_id'] ?? null, fn ($q, $id) => $q->forBranch($id))
            ->orderByDesc('start_date')
            ->get();

        return response()->json($holidays);
    }

    public function store(SaveHolidayRequest $request): JsonResponse
    {
        $holiday = Holiday::create($request->validated());

        return response()->json($holiday->load('branch:id,branch_name_english'), 201);
    }

    public function update(SaveHolidayRequest $request, Holiday $holiday): JsonResponse
    {
        $holiday->update($request->validated());

        return response()->json($holiday->load('branch:id,branch_name_english'));
    }

    public function destroy(Request $request, Holiday $holiday): JsonResponse
    {
        abort_unless($request->user()->can('manage hr settings'), 403);

        $holiday->delete();

        return response()->json(['message' => 'Deleted']);
    }
}
