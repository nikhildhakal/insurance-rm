<?php

namespace App\Services;

use App\Models\DMS\DocumentWorkflow;
use App\Models\DMS\DocumentWorkflowStep;
use App\Models\DMS\DocumentWorkflowTransition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WorkflowService
{
    /**
     * List all workflows with their steps and transitions.
     */
    public function list()
    {
        return DocumentWorkflow::with(['steps', 'transitions'])
            ->orderBy('name')
            ->get();
    }

    /**
     * Show a single workflow with its steps and transitions.
     */
    public function show(DocumentWorkflow $workflow): DocumentWorkflow
    {
        return $workflow->load([
            'steps',
            'transitions.fromStep',
            'transitions.toStep',
            'transitions.roles',
            'transitions.users',
        ]);
    }

    /**
     * Create a complete workflow including steps and transitions.
     *
     * Steps are created first, then transitions are linked using the temporary
     * step slugs that are replaced with the actual step IDs.
     *
     * @param  array  $data  Expected keys:
     *                       - name: string
     *                       - description: string (optional)
     *                       - steps: array of ['name' => string, 'slug' => string, 'is_initial' => bool, 'is_final' => bool]
     *                       - transitions: array of ['name' => string, 'slug' => string, 'from_step_slug' => string, 'to_step_slug' => string, 'requires_recipient' => bool]
     */
    public function createDraft(array $data): DocumentWorkflow
    {
        $workflow = DocumentWorkflow::create([
            'name'        => $data['name'],
            'description' => $data['description'] ?? null,
            'is_active'   => $data['is_active'] ?? false,
            'is_draft'    => true,
        ]);

        return $workflow;
    }
    
    public function create(array $data): DocumentWorkflow
    {
        return DB::transaction(function () use ($data) {
            // 1. Create workflow (inactive until fully configured)
            $workflow = DocumentWorkflow::create([
                'name'        => $data['name'],
                'description' => $data['description'] ?? null,
                'is_active'   => false,
            ]);

            // 2. Create steps
            $stepSlugMap = []; // maps client-provided slug => step model
            foreach ($data['steps'] as $i => $stepData) {
                $step = DocumentWorkflowStep::create([
                    'workflow_id' => $workflow->id,
                    'name'        => $stepData['name'],
                    'slug'        => $stepData['slug'] ?? Str::slug($stepData['name']),
                    'position'    => $stepData['position'] ?? ($i + 1),
                    'is_initial'  => (bool) ($stepData['is_initial'] ?? false),
                    'is_final'    => (bool) ($stepData['is_final'] ?? false),
                ]);
                $stepSlugMap[$step->slug] = $step;
            }

            // Validate that we have exactly one initial step
            $initialSteps = collect($data['steps'])->filter(fn ($s) => !empty($s['is_initial']));
            if ($initialSteps->count() !== 1) {
                throw ValidationException::withMessages([
                    'steps' => ['Exactly one initial step must be defined.'],
                ]);
            }

            // 3. Create transitions
            foreach ($data['transitions'] as $transitionData) {
                $fromStep = $stepSlugMap[$transitionData['from_step_slug']] ?? null;
                $toStep   = $stepSlugMap[$transitionData['to_step_slug']] ?? null;

                if (! $fromStep || ! $toStep) {
                    throw ValidationException::withMessages([
                        'transitions' => ['Invalid step slug referenced in transition "' . ($transitionData['name'] ?? 'unknown') . '".'],
                    ]);
                }

                $transition = DocumentWorkflowTransition::create([
                    'workflow_id'        => $workflow->id,
                    'from_step_id'       => $fromStep->id,
                    'to_step_id'         => $toStep->id,
                    'name'               => $transitionData['name'],
                    'slug'               => $transitionData['slug'] ?? Str::slug($transitionData['name']),
                    'requires_recipient' => (bool) ($transitionData['requires_recipient'] ?? true),
                ]);

                if (!empty($transitionData['role_ids'])) {
                    $transition->roles()->sync($transitionData['role_ids']);
                }

                if (!empty($transitionData['user_ids'])) {
                    $transition->users()->sync($transitionData['user_ids']);
                }
            }

            // 4. Activate the workflow
            $workflow->update(['is_active' => true]);

            return $workflow->fresh(['steps', 'transitions.roles', 'transitions.users']);
        });
    }

    /**
     * Update a workflow's name/description (steps and transitions
     * are managed via separate add/remove endpoints).
     */
    public function update(DocumentWorkflow $workflow, array $data): DocumentWorkflow
    {
        $workflow->update([
            'name'        => $data['name'] ?? $workflow->name,
            'description' => $data['description'] ?? $workflow->description,
            'is_active'   => $data['is_active'] ?? false,
        ]);

        return $workflow->fresh(['steps', 'transitions']);
    }

    /**
     * Delete a workflow and all its steps/transitions (cascade).
     */
    public function delete(DocumentWorkflow $workflow): void
    {
        $workflow->delete();
    }

    // -------------------------------------------------------------------------
    // Step management
    // -------------------------------------------------------------------------
    /**
     * Sync multiple steps to an existing workflow.
     */
    public function syncSteps(DocumentWorkflow $workflow, array $rows): \Illuminate\Database\Eloquent\Collection
    {
        return DB::transaction(function () use ($workflow, $rows) {
            $submittedIds = collect($rows)->pluck('id')->filter()->values();

            // Delete steps that were removed in the UI (only if workflow is not in use)
            if (!$workflow->is_in_use) {
                $workflow->steps()
                    ->whereNotIn('id', $submittedIds)
                    ->delete();
            }

            foreach ($rows as $row) {
                $slug = isset($row['slug']) && $row['slug'] !== ''
                    ? $row['slug']
                    : Str::slug($row['name']);

                if (!empty($row['id'])) {
                    // Update existing step
                    DocumentWorkflowStep::where('id', $row['id'])
                        ->where('workflow_id', $workflow->id)
                        ->update([
                            'name'       => $row['name'],
                            'slug'       => $slug,
                            'position'   => $row['position'],
                            'is_initial' => (bool) ($row['is_initial'] ?? false),
                            'is_final'   => (bool) ($row['is_final'] ?? false),
                        ]);
                } else {
                    // Insert new step
                    DocumentWorkflowStep::create([
                        'workflow_id' => $workflow->id,
                        'name'        => $row['name'],
                        'slug'        => $slug,
                        'position'    => $row['position'],
                        'is_initial'  => (bool) ($row['is_initial'] ?? false),
                        'is_final'    => (bool) ($row['is_final'] ?? false),
                    ]);
                }
            }

            return $workflow->steps()->orderBy('position')->get();
        });
    }

    /**
     * Add a single step to an existing workflow.
     */
    public function addStep(DocumentWorkflow $workflow, array $data): DocumentWorkflowStep
    {
        $maxPosition = $workflow->steps()->max('position') ?? 0;

        $step = DocumentWorkflowStep::create([
            'workflow_id' => $workflow->id,
            'name'        => $data['name'],
            'slug'        => $data['slug'] ?? Str::slug($data['name']),
            'position'    => $data['position'] ?? ($maxPosition + 1),
            'is_initial'  => (bool) ($data['is_initial'] ?? false),
            'is_final'    => (bool) ($data['is_final'] ?? false),
        ]);

        return $step;
    }

    /**
     * Update a step.
     */
    public function updateStep(DocumentWorkflowStep $step, array $data): DocumentWorkflowStep
    {
        $step->update([
            'name'       => $data['name'] ?? $step->name,
            'slug'       => $data['slug'] ?? $step->slug,
            'position'   => $data['position'] ?? $step->position,
            'is_initial' => (bool) ($data['is_initial'] ?? $step->is_initial),
            'is_final'   => (bool) ($data['is_final'] ?? $step->is_final),
        ]);

        return $step->fresh();
    }

    /**
     * Remove a step. Transitions referencing it are also removed (cascade).
     */
    public function deleteStep(DocumentWorkflowStep $step): void
    {
        $step->delete();
    }

    // -------------------------------------------------------------------------
    // Transition management
    // -------------------------------------------------------------------------
    /**
     * Sync Bulk Transitions
     * @param DocumentWorkflow $workflow
     * @param array $rows
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function syncTransitions(DocumentWorkflow $workflow, array $rows): \Illuminate\Database\Eloquent\Collection
    {
        return DB::transaction(function () use ($workflow, $rows) {
            $submittedIds = collect($rows)->pluck('id')->filter()->values();

            // Delete transitions removed in the UI
            $removedTransitions = $workflow->transitions()
                ->whereNotIn('id', $submittedIds)
                ->get();

            foreach ($removedTransitions as $removed) {
                $removed->roles()->detach();
                $removed->users()->detach();
                $removed->delete();
            }

            foreach ($rows as $row) {
                $slug = isset($row['slug']) && $row['slug'] !== ''
                    ? $row['slug']
                    : Str::slug($row['name']);

                if (!empty($row['id'])) {
                    // Update existing transition
                    $transition = DocumentWorkflowTransition::where('id', $row['id'])
                        ->where('workflow_id', $workflow->id)
                        ->firstOrFail();

                    $transition->update([
                        'name'               => $row['name'],
                        'slug'               => $slug,
                        'from_step_id'       => $row['from_step_id'],
                        'to_step_id'         => $row['to_step_id'],
                        'requires_recipient' => (bool) ($row['requires_recipient'] ?? true),
                    ]);
                } else {
                    // Insert new transition
                    $transition = DocumentWorkflowTransition::create([
                        'workflow_id'        => $workflow->id,
                        'name'               => $row['name'],
                        'slug'               => $slug,
                        'from_step_id'       => $row['from_step_id'],
                        'to_step_id'         => $row['to_step_id'],
                        'requires_recipient' => (bool) ($row['requires_recipient'] ?? true),
                    ]);
                }

                // Always sync recipients — if requires_recipient was unchecked
                // the frontend already sends empty arrays, clearing them cleanly
                $transition->roles()->sync($row['role_ids'] ?? []);
                $transition->users()->sync($row['user_ids'] ?? []);
            }

            return $workflow->transitions()
                ->with(['fromStep', 'toStep', 'roles', 'users'])
                ->orderBy('id')
                ->get();
        });
    }

    /**
     * Add a single transition to an existing workflow.
     */
    public function addTransition(DocumentWorkflow $workflow, array $data): DocumentWorkflowTransition
    {
        $transition = DocumentWorkflowTransition::create([
            'workflow_id'        => $workflow->id,
            'from_step_id'       => $data['from_step_id'],
            'to_step_id'         => $data['to_step_id'],
            'name'               => $data['name'],
            'slug'               => $data['slug'] ?? Str::slug($data['name']),
            'requires_recipient' => (bool) ($data['requires_recipient'] ?? true),
        ]);

        return $transition;
    }

    /**
     * Update a transition.
     */
    public function updateTransition(DocumentWorkflowTransition $transition, array $data): DocumentWorkflowTransition
    {
        $transition->update([
            'name'               => $data['name'] ?? $transition->name,
            'slug'               => $data['slug'] ?? $transition->slug,
            'from_step_id'       => $data['from_step_id'] ?? $transition->from_step_id,
            'to_step_id'         => $data['to_step_id'] ?? $transition->to_step_id,
            'requires_recipient' => (bool) ($data['requires_recipient'] ?? $transition->requires_recipient),
        ]);

        if (array_key_exists('role_ids', $data)) {
            $transition->roles()->sync($data['role_ids'] ?? []);
        }

        if (array_key_exists('user_ids', $data)) {
            $transition->users()->sync($data['user_ids'] ?? []);
        }

        return $transition->fresh(['roles', 'users']);
    }

    /**
     * Remove a transition.
     */
    public function deleteTransition(DocumentWorkflowTransition $transition): void
    {
        $transition->roles()->detach();
        $transition->users()->detach();

        $transition->delete();
    }
}