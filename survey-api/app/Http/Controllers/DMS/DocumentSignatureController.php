<?php

namespace App\Http\Controllers\DMS;

use App\Http\Controllers\Controller;
use App\Models\DMS\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentSignatureController extends Controller
{
    public function show(Request $request, $id)
    {
        $user = $request->user();
        $document = Document::findOrFail($id);

        $isAuthorized = (bool) $user?->hasAnyRole(['super_admin', 'admin'])
            || ($user && $user->id === $document->signed_by);  // Allow the signer

        if (!$isAuthorized) {
            abort(403, 'Unauthorized to view this signature.');
        }

        $path = $document->signature_path;

        if (!Storage::exists($path)) {
            abort(404);
        }

        // Return the file as a download or inline response
        return Storage::response($path, $document->public_id . '_signature.png', [
            'Content-Type' => 'image/png',
        ]);
    }

    public function store(Request $request, string $key)
    {
        $document = Document::where('public_id', $key)
            ->orWhere('id', $key)
            ->firstOrFail();

        $request->validate([
            'signature'      => ['required', 'file', 'mimes:png,jpg,jpeg,svg', 'max:5120'],
            'signature_type' => ['required', 'in:drawn,uploaded'],
            'remarks'        => ['nullable', 'string', 'max:1000'],
        ]);

        // Store the signature file
        $path = $request->file('signature')->store("dms/{$document->public_id}/signatures");

        // Save to document — adjust fields to match your documents table
        $document->update([
            'signature_path'    => $path,
            'signature_type'    => $request->signature_type,
            'signature_remarks' => $request->remarks,
            'signed_by'         => auth()->id(),
            'signed_at'         => now(),
        ]);

        // Optionally record a workflow action
        $document->workflowActions()->create([
            'action'       => 'signed',
            'from_user_id' => auth()->id(),
            'remarks'      => $request->remarks,
            'acted_at'     => now(),
        ]);

        return response()->json([
            'message'  => 'Signature submitted successfully.',
            'document' => $document->fresh()->load([
                'category',
                'creator',
                'modifier',
                'currentStep',
                'workflowActions.fromUser',
                'workflowActions.toUser',
                'workflow',
                'signedBy',
            ]),
        ]);
    }
}
