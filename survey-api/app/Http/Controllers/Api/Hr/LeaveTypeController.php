<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\SaveLeaveTypeRequest;
use App\Models\LeaveType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaveTypeController extends Controller
{
    /** Active types for requesting; everything (with usage counts) for "manage leave types". */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->can('request leave') || $user->can('view leaves') || $user->can('manage leave types'), 403);

        $types = LeaveType::query()
            ->when(! $user->can('manage leave types'), fn ($q) => $q->active())
            ->withCount('leaves')
            ->orderBy('name')
            ->get();

        return response()->json($types);
    }

    public function store(SaveLeaveTypeRequest $request): JsonResponse
    {
        return response()->json(LeaveType::create($request->validated())->loadCount('leaves'), 201);
    }

    public function update(SaveLeaveTypeRequest $request, LeaveType $leaveType): JsonResponse
    {
        $leaveType->update($request->validated());

        return response()->json($leaveType->loadCount('leaves'));
    }

    /** Types with leave history are kept; deactivate them instead. */
    public function destroy(Request $request, LeaveType $leaveType): JsonResponse
    {
        abort_unless($request->user()->can('manage leave types'), 403);

        if ($leaveType->leaves()->exists()) {
            return response()->json([
                'message' => 'This leave type has leave history and cannot be deleted. Mark it inactive instead.',
            ], 422);
        }

        $leaveType->delete();

        return response()->json(['message' => 'Deleted']);
    }
}
