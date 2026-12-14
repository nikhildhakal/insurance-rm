<?php

namespace App\Http\Controllers;

use App\Models\DMS\Document;
use App\Models\DMS\DocumentCategory;
use App\Models\DMS\DocumentWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DocumentCategoryController extends Controller
{
    public function dashboardStats(Request $request): JsonResponse
    {
        $scope = $request->query('scope');
        $userId = $request->user()->id;

        $base = Document::query()->active();

        if ($scope === 'my') {
            $base->where(fn ($q) => $q
                ->where('created_by', $userId)
                ->orWhereHas('activeAssignments', fn ($q) => $q->where('user_id', $userId))
            );
        }

        return response()->json([
            'total_documents'    => (clone $base)->count(),
            'pending_documents'  => (clone $base)->whereNotNull('workflow_id')
                                            ->where(function ($q) {
                                                $q->whereNull('current_workflow_step_id')
                                                ->orWhereHas('currentStep', fn ($q) => $q->where('is_final', false));
                                            })->count(),
            'approved_documents' => (clone $base)->where('workflow_status', 'approved')->count(),
            'archived_documents' => Document::archived()->count(),
            'active_workflows'   => DocumentWorkflow::active()->count(),
            'memo_inbox'         => Document::query()
                ->active()
                ->where('document_type', Document::TYPE_MEMO)
                ->whereHas('activeAssignments', fn ($q) => $q->where('user_id', $userId))
                ->whereHas('transitionEvents')
                ->count(),
            'memo_sent'          => Document::query()
                ->active()
                ->where('document_type', Document::TYPE_MEMO)
                ->whereHas('transitionEvents', fn ($q) => $q->where('actor_id', $userId))
                ->count(),
            'memo_drafts'        => Document::query()
                ->active()
                ->where('document_type', Document::TYPE_MEMO)
                ->where('created_by', $userId)
                ->whereDoesntHave('transitionEvents')
                ->count(),
        ]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return response()->json(
            DocumentCategory::withCount(['documents as file_count'])
                ->orderBy('name')
                ->get()
        );
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:document_categories,name'],
            'description' => ['required', 'string', 'max:1000'],
        ]);

        $documentCategory = DocumentCategory::create($data);

        return response()->json($documentCategory, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(DocumentCategory $documentCategory)
    {
        return response()->json($documentCategory);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(DocumentCategory $documentCategory)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, DocumentCategory $documentCategory)
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('document_categories', 'name')->ignore($documentCategory->id),
            ],
            'description' => ['required', 'string', 'max:1000'],
        ]);

        $documentCategory->update($data);

        return response()->json($documentCategory->fresh());
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(DocumentCategory $documentCategory)
    {
        $documentCategory->delete();

        return response()->json([
            'message' => 'Document category deleted successfully.',
        ]);
    }
}
