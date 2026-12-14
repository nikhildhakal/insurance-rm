<?php

namespace App\Http\Controllers\DMS;

use App\Http\Controllers\Controller;
use App\Models\DMS\Document;
use App\Models\DocumentComment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DocumentCommentController extends Controller
{
    public function index(Document $document): JsonResponse
    {
        $comments = $document->comments()->with([
            'user:id,name',
            'replies.user:id,name',
            'replies.editedBy:id,name',
            'editedBy:id,name',
        ])->get();
        return response()->json($comments);
    }

    public function save(Request $request, Document $document): JsonResponse
    {
        $data = $request->validate([
            'body'      => ['required', 'string', 'max:10000'],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('document_comments', 'id')
                    ->where('document_id', $document->id)
                    ->whereNull('parent_id') // prevent nesting replies under replies
                    ->whereNull('deleted_at'),
            ],
        ]);

        $comment = $document->comments()->create([
            'user_id'   => $request->user()->id,
            'parent_id' => $data['parent_id'] ?? null,
            'body'      => $data['body'],
        ]);

        // Return with relations so the frontend can render immediately
        return response()->json(
            $comment->load(['user:id,name', 'replies']),
            201
        );
    }

    /**
     * Update a comment (owner only).
     */
    public function update(Request $request, DocumentComment $comment): JsonResponse
    {
        abort_unless(
            $comment->user_id === $request->user()->id,
            403,
            'You can only edit your own comments.'
        );

        abort_if($comment->trashed(), 404);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:10000'],
        ]);

        $comment->update([
            'edited_body' => $comment->body, // preserve original
            'body'        => $data['body'],
            'edited_at'   => now(),
            'edited_by'   => $request->user()->id,
        ]);

        return response()->json($comment->fresh(['user', 'editedBy']));
    }

    /**
     * Delete a comment (owner or admin).
     */
    public function destroy(Request $request, DocumentComment $comment): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $comment->user_id === $user->id ||
            $user->hasAnyRole(['admin', 'super_admin']),
            403,
            'You do not have permission to delete this comment.'
        );

        abort_if($comment->trashed(), 404);

        $comment->update(['deleted_by' => $user->id]);
        $comment->delete(); // soft delete

        return response()->json(null, 204);
    }
}
