<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\SaveTrainingRequest;
use App\Models\Trainer;
use App\Models\Training;
use App\Models\TrainingType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Trainings with their type, trainer and attending employees.
 * "view trainings" lists them, "manage trainings" changes them.
 */
class TrainingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->canAny(['view trainings', 'manage trainings']), 403);

        $filters = $request->validate([
            'employee_id' => ['nullable', 'integer'],
            'trainer_id' => ['nullable', 'integer'],
            'training_type_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(Training::STATUSES)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $page = $this->query()
            ->when($filters['employee_id'] ?? null, fn (Builder $q, $id) => $q->whereHas('employees', fn (Builder $q) => $q->whereKey($id)))
            ->when($filters['trainer_id'] ?? null, fn (Builder $q, $id) => $q->where('trainer_id', $id))
            ->when($filters['training_type_id'] ?? null, fn (Builder $q, $id) => $q->where('training_type_id', $id))
            ->when($filters['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            // A training overlapping the period counts, not only one starting in it.
            ->when($filters['from'] ?? null, fn (Builder $q, $from) => $q->whereDate('end_date', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $q, $to) => $q->whereDate('start_date', '<=', $to))
            ->latest('start_date')
            ->latest('id')
            ->paginate($filters['per_page'] ?? 20);

        return response()->json($page);
    }

    /** Training types and trainers for the filters and the form. */
    public function lookups(Request $request): JsonResponse
    {
        abort_unless($request->user()->canAny(['view trainings', 'manage trainings']), 403);

        return response()->json([
            'training_types' => TrainingType::orderBy('name')->get(['id', 'name']),
            'trainers' => Trainer::orderBy('first_name')->orderBy('last_name')
                ->get(['id', 'first_name', 'last_name', 'expertise', 'is_active']),
        ]);
    }

    public function store(SaveTrainingRequest $request): JsonResponse
    {
        $training = DB::transaction(function () use ($request) {
            $training = Training::create($request->trainingData() + ['created_by' => $request->user()->id]);
            $training->employees()->sync($request->employeeIds());

            return $training;
        });

        return response()->json($this->query()->findOrFail($training->id), 201);
    }

    public function update(SaveTrainingRequest $request, Training $training): JsonResponse
    {
        DB::transaction(function () use ($request, $training) {
            $training->update($request->trainingData());
            $training->employees()->sync($request->employeeIds());
        });

        return response()->json($this->query()->findOrFail($training->id));
    }

    public function destroy(Request $request, Training $training): JsonResponse
    {
        abort_unless($request->user()->can('manage trainings'), 403);

        $training->delete();

        return response()->json(['message' => 'Deleted']);
    }

    private function query(): Builder
    {
        return Training::query()->with([
            'trainingType:id,name',
            'trainer:id,first_name,last_name',
            'employees' => fn ($q) => $q->select('employees.id', 'first_name', 'last_name', 'staff_id')->orderBy('first_name'),
        ]);
    }
}
