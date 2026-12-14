<?php

namespace App\Http\Controllers\DMS;

use App\Http\Controllers\Controller;
use App\Models\DMS\Document;
use App\Models\DMS\DocumentWorkflow;
use App\Models\DMS\DocumentWorkflowStep;
use App\Models\DMS\DocumentWorkflowTransition;
use App\Services\WorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WorkflowController extends Controller
{
    public function __construct(
        protected WorkflowService $workflowService,
    ) {}

    /**
     * Display a listing of workflows.
     */
    public function index(): JsonResponse
    {
        $workflows = $this->workflowService->list();

        return response()->json($workflows);
    }

    public function storeDraft(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255', 'unique:document_workflows,name'],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_active'   => ['nullable', 'boolean']
        ]);

        $workflow = $this->workflowService->createDraft($data);

        return response()->json($workflow, 201);
    }

    /**
     * Store a newly created workflow with steps and transitions.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255', 'unique:document_workflows,name'],
            'description' => ['nullable', 'string', 'max:5000'],

            'steps'                                 => ['required', 'array', 'min:2'],
            'steps.*.name'                          => ['required', 'string', 'max:255'],
            'steps.*.slug'                          => ['nullable', 'string', 'max:255'],
            'steps.*.is_initial'                    => ['nullable', 'boolean'],
            'steps.*.is_final'                      => ['nullable', 'boolean'],

            'transitions'                                 => ['required', 'array', 'min:1'],
            'transitions.*.name'                          => ['required', 'string', 'max:255'],
            'transitions.*.slug'                          => ['nullable', 'string', 'max:255'],
            'transitions.*.from_step_slug'                => ['required', 'string', 'max:255'],
            'transitions.*.to_step_slug'                  => ['required', 'string', 'max:255'],
            'transitions.*.requires_recipient'            => ['nullable', 'boolean'],
            'transitions.*.role_ids'   => ['nullable', 'array'],
            'transitions.*.role_ids.*' => ['integer', 'exists:roles,id'],
            'transitions.*.user_ids'   => ['nullable', 'array'],
            'transitions.*.user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $workflow = $this->workflowService->create($data);

        return response()->json($workflow, 201);
    }

    /**
     * Display the specified workflow.
     */
    public function show(DocumentWorkflow $workflow): JsonResponse
    {
        return response()->json(
            $this->workflowService->show($workflow)
        );
    }

    /**
     * Update the specified workflow's name/description.
     */
    public function update(Request $request, DocumentWorkflow $workflow): JsonResponse
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('document_workflows', 'name')->ignore($workflow->id),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_active'   => ['nullable', 'boolean']
        ]);

        $workflow = $this->workflowService->update($workflow, $data);

        return response()->json($workflow);
    }

    /**
     * Remove the specified workflow.
     */
    public function destroy(DocumentWorkflow $workflow): JsonResponse
    {
        $this->workflowService->delete($workflow);

        return response()->json([
            'message' => 'Workflow deleted successfully.',
        ]);
    }

    // -------------------------------------------------------------------------
    // Step endpoints
    // -------------------------------------------------------------------------

    /**
     * Add bulk steps to a workflow.
     */
    public function storeStep(Request $request, DocumentWorkflow $workflow): JsonResponse
    {
        $data = $request->validate([
            '*.id'         => ['nullable', 'integer', 'exists:document_workflow_steps,id'],
            '*.name'       => ['required', 'string', 'max:255'],
            '*.slug'       => ['nullable', 'string', 'max:255'],
            '*.position'   => ['required', 'integer', 'min:1'],
            '*.is_initial' => ['nullable', 'boolean'],
            '*.is_final'   => ['nullable', 'boolean'],
        ]);

        $steps = $this->workflowService->syncSteps($workflow, $data);

        return response()->json($steps);
    }

    /**
     * Update a step.
     */
    public function updateStep(Request $request, DocumentWorkflow $workflow, DocumentWorkflowStep $step): JsonResponse
    {
        if ($step->workflow_id !== $workflow->id) {
            abort(404);
        }

        $data = $request->validate([
            'name'       => ['nullable', 'string', 'max:255'],
            'slug'       => ['nullable', 'string', 'max:255'],
            'position'   => ['nullable', 'integer', 'min:1'],
            'is_initial' => ['nullable', 'boolean'],
            'is_final'   => ['nullable', 'boolean'],
        ]);

        $step = $this->workflowService->updateStep($step, $data);

        return response()->json($step);
    }

    /**
     * Remove a step.
     */
    public function destroyStep(DocumentWorkflow $workflow, DocumentWorkflowStep $step): JsonResponse
    {
        if ($step->workflow_id !== $workflow->id) {
            abort(404);
        }

        $this->workflowService->deleteStep($step);

        return response()->json([
            'message' => 'Workflow step deleted successfully.',
        ]);
    }

    // -------------------------------------------------------------------------
    // Transition endpoints
    // -------------------------------------------------------------------------

    /**
     * Add bulk transitions to a workflow.
     */
    public function storeTransition(Request $request, DocumentWorkflow $workflow): JsonResponse
    {
        $data = $request->validate([
            '*.id'               => ['nullable', 'integer', 'exists:document_workflow_transitions,id'],
            '*.name'             => ['required', 'string', 'max:255'],
            '*.slug'             => ['nullable', 'string', 'max:255'],
            '*.from_step_id'     => ['required', 'integer', Rule::exists('document_workflow_steps', 'id')->where('workflow_id', $workflow->id)],
            '*.to_step_id'       => ['required', 'integer', Rule::exists('document_workflow_steps', 'id')->where('workflow_id', $workflow->id)],
            '*.requires_recipient' => ['nullable', 'boolean'],
            '*.role_ids'         => ['nullable', 'array'],
            '*.role_ids.*'       => ['integer', 'exists:roles,id'],
            '*.user_ids'         => ['nullable', 'array'],
            '*.user_ids.*'       => ['integer', 'exists:users,id'],
        ]);

        $transitions = $this->workflowService->syncTransitions($workflow, $data);
        $workflow->update([
            'is_draft'           => false,
            'is_active'          => true,
        ]);

        return response()->json($transitions);
    }

    /**
     * Update a transition.
     */
    public function updateTransition(Request $request, DocumentWorkflow $workflow, DocumentWorkflowTransition $transition): JsonResponse
    {
        if ($transition->workflow_id !== $workflow->id) {
            abort(404);
        }

        $data = $request->validate([
            'name'               => ['nullable', 'string', 'max:255'],
            'slug'               => ['nullable', 'string', 'max:255'],
            'from_step_id'       => ['nullable', 'integer', Rule::exists('document_workflow_steps', 'id')->where('workflow_id', $workflow->id)],
            'to_step_id'         => ['nullable', 'integer', Rule::exists('document_workflow_steps', 'id')->where('workflow_id', $workflow->id)],
            'requires_recipient' => ['nullable', 'boolean'],
        ]);

        $transition = $this->workflowService->updateTransition($transition, $data);

        return response()->json($transition);
    }

    /**
     * Remove a transition.
     */
    public function destroyTransition(DocumentWorkflow $workflow, DocumentWorkflowTransition $transition): JsonResponse
    {
        if ($transition->workflow_id !== $workflow->id) {
            abort(404);
        }

        $this->workflowService->deleteTransition($transition);

        return response()->json([
            'message' => 'Workflow transition deleted successfully.',
        ]);
    }
}