<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\SaveTrainerRequest;
use App\Models\Trainer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Trainers who run trainings. "view trainers" lists them, "manage trainers"
 * changes them. A trainer with trainings cannot be deleted; mark them inactive instead.
 */
class TrainerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->canAny(['view trainers', 'manage trainers']), 403);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $page = Trainer::query()
            ->withCount('trainings')
            ->when($filters['search'] ?? null, function (Builder $q, string $search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn (Builder $q) => $q->where('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('contact_no', 'like', $like)
                    ->orWhere('expertise', 'like', $like));
            })
            ->when(isset($filters['is_active']), fn (Builder $q) => $q->where('is_active', (bool) $filters['is_active']))
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->paginate($filters['per_page'] ?? 20);

        return response()->json($page);
    }

    public function store(SaveTrainerRequest $request): JsonResponse
    {
        $trainer = Trainer::create($request->validated());

        return response()->json($trainer->loadCount('trainings'), 201);
    }

    public function update(SaveTrainerRequest $request, Trainer $trainer): JsonResponse
    {
        $trainer->update($request->validated());

        return response()->json($trainer->loadCount('trainings'));
    }

    public function destroy(Request $request, Trainer $trainer): JsonResponse
    {
        abort_unless($request->user()->can('manage trainers'), 403);

        $count = $trainer->trainings()->count();
        if ($count > 0) {
            return response()->json([
                'message' => "Cannot delete: used by {$count} training(s); mark the trainer inactive instead.",
            ], 422);
        }

        $trainer->delete();

        return response()->json(['message' => 'Deleted']);
    }
}
