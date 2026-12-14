<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\ClaimStatus;
use App\Models\ClaimType;
use App\Models\DamageType;
use App\Models\Client;
use App\Models\Department;
use App\Models\Policy;
use App\Models\Product;
use App\Support\ClaimPolicyLookup;
use App\Models\PolicyDetail;
use App\Models\UploadedDocument;
use App\Models\User;
use App\Jobs\SendRegistrationNotification;
use App\Services\FileUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;


class DeputationController extends Controller
{
    public function getInfo(Request $request): JsonResponse
    {
        $user = $request->user();

        $claimTypes = ClaimType::pluck('display_name');
        $surveyors = User::whereHas('roles', fn($q) => $q->where('name', 'surveyor'))->pluck('name');

        return response()->json([
            "insurer"     => $user->company_name ?? '',
            "claim_types" => $claimTypes,
            "surveyors" => $surveyors
        ]);
    }

    public function store(Request $request)
    {
        $found = $request->filled('policy_id')
            ? ClaimPolicyLookup::byId((int) $request->policy_id)
            : null;

        // A found policy supplies its own department and class; otherwise the user picks them.
        $departmentId = $found['department']->id ?? $request->department_id;
        $productId = $found && $found['department'] && $found['product']
            ? $found['product']->id
            : $request->product_id;

        $manual = $request->filled('policy_id') ? 'nullable' : 'required';

        $validator = Validator::make(array_merge($request->all(), [
            'department_id' => $departmentId,
            'product_id' => $productId,
        ]), [
            'policy_id'      => 'nullable|integer',
            'client_name'    => "{$manual}|string|max:255",
            'code'           => 'nullable|string|max:255',
            'address'        => "{$manual}|string",
            'phone'          => $request->filled('policy_id') ? 'nullable' : 'required|regex:/^[0-9]{10}$/',
            'email'          => $request->filled('policy_id') ? 'nullable' : 'nullable|email',
            'insurer'        => 'required|string',
            'damage'         => 'nullable|string',
            'damage_id'      => 'nullable|exists:damage_types,id',
            'estimated_loss' => 'nullable|numeric',
            'policy_number'  => "{$manual}|string|max:255",
            'select_reason'  => 'nullable|string',
            'remarks'        => 'nullable|string',
            'claim_no'       => 'nullable|string|max:100',
            'claim_type_code' => 'nullable|string',
            'department_id'  => 'required|integer|exists:departments,id',
            'product_id'     => 'required|integer|exists:products,id',
            'files'          => 'nullable|array',
            'files.*'        => 'file|mimes:pdf,doc,docx,jpg,jpeg,png,webp|max:10240',
        ]);

        $validator->after(function ($validator) use ($request, $found, $departmentId, $productId) {
            if ($request->filled('policy_id') && !$found) {
                $validator->errors()->add('policy_number', 'This policy is not available for claim registration.');
            }

            $product = $productId ? Product::find($productId) : null;
            if ($product && (int) $product->department_id !== (int) $departmentId) {
                $validator->errors()->add('product_id', 'The class does not belong to the selected department.');
            }
        });

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $department = Department::findOrFail($departmentId);
            $product = Product::findOrFail($productId);

            $client = $found['client'] ?? Client::create([
                'created_by'  => auth()->id(),
                'surveyor_id' => null,
                'c_name'      => $request->client_name,
                'code'        => $request->code,
                'c_address'   => $request->address,
                'c_phone'     => $request->phone,
                'email'       => $request->email,
            ]);

            $policyDetail = PolicyDetail::create($this->policyDetailAttributes($request, $found));

            $reason = $request->select_reason
                ?: ($department->code === Policy::MOTOR_DEPARTMENT_CODE ? 'Automobile' : $department->name);

            $claimType = ClaimType::where('name', $reason)->orWhere('display_name', $reason)->first()
                ?? ClaimType::create(['name' => $reason, 'display_name' => $reason, 'description' => $reason]);

            // A motor policy's coverage decides the damage; otherwise the user picks it.
            $coverageDamage = $department->code === Policy::MOTOR_DEPARTMENT_CODE
                ? Policy::claimDamageForCoverage($found['policy']->type_of_coverage ?? null)
                : null;
            $damage = $coverageDamage ?? $request->damage;

            $damageId = (!$coverageDamage && $request->damage_id)
                ? $request->damage_id
                : DamageType::where('name', $damage)
                    ->orWhere('display_name', $damage)
                    ->value('id');

            $claim = Claim::create([
                'client_id'        => $client->id,
                'policy_detail_id' => $policyDetail->id,
                'claim_type_id'    => $claimType->id,
                'created_by'       => auth()->id(),
                'insurer'          => $request->insurer,
                'damage_id'        => $damageId,
                'estimated_loss'   => $request->estimated_loss,
                'loss_reason'      => $reason,
                'remarks'          => $request->remarks,
                'deputation_date'  => now(),
                'claim_no'         => filled($request->claim_no) ? trim($request->claim_no) : null,
                'claim_type_code'  => $request->claim_type_code,
                'department'       => $department->code,
                'class_code'       => $product->short_form,
            ]);

            // Preserve the frontend-generated value, but guarantee a number
            // when a registration is created without one.
            if (blank($claim->claim_no)) {
                $claim->update([
                    'claim_no' => 'CLM-' . str_pad((string) $claim->id, 6, '0', STR_PAD_LEFT),
                ]);
            }

            $policyDetail->update(['claim_id' => $claim->id]);

            $uploadedFiles = [];
            if ($request->hasFile('files')) {
                foreach ($request->file('files') as $file) {
                    $path = $file->store("claims/{$claim->id}/documents", 'public');
                    $imageDimensions = FileUploadService::getUploadedImageDimensions($file);

                    $uploadedFiles[] = UploadedDocument::create([
                        'claim_id'      => $claim->id,
                        'category'      => 'registration',
                        'original_name' => $file->getClientOriginalName(),
                        'file_path'     => $path,
                        'file_type'     => $file->getClientMimeType(),
                        'file_size'     => $file->getSize(),
                        'image_width'   => $imageDimensions['image_width'],
                        'image_height'  => $imageDimensions['image_height'],
                        'uploaded_at'   => now(),
                    ]);
                }
            }

            DB::commit();

            ClaimStatus::updateOrCreate(
                ['claim_id' => $claim->id],
                [
                    'claim_registration'    => 1,
                    'claim_registration_at' => now(),
                    'registered_by'         => auth()->id(),
                ]
            );

            $currentUserId = auth()->id();
            $admins = User::where(function ($q) {
                $q->whereHas('roles', fn($q) => $q->whereIn('name', ['super_admin', 'admin']))
                    ->orWhereHas('roles', fn($r) => $r->whereIn('name', ['super_admin', 'admin']));
            })->where('id', '!=', $currentUserId)->get();

            try {
                foreach ($admins as $admin) {
                    SendRegistrationNotification::dispatch(
                        $client->fresh(),
                        $claim->fresh(),
                        $admin
                    )->onConnection('redis')->onQueue('notifications');
                }
            } catch (\Exception $e) {
                \Log::warning('Notification dispatch failed: ' . $e->getMessage());
            }

            return response()->json([
                'message' => 'Registration created successfully',
                'data'    => [
                    'client'         => $client,
                    'claim'          => $claim,
                    'uploaded_files' => $uploadedFiles,
                ],
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to create registration',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    private function policyDetailAttributes(Request $request, ?array $found): array
    {
        if (!$found) {
            return ['policy_no' => trim($request->policy_number)];
        }

        ['policy' => $policy, 'data' => $data] = $found;
        $sumInsured = $data['sum_insured'] ?? null;
        $vehicleNumber = $data['vehicle_registration_no'] ?? null;

        return [
            'policy_id'          => $policy->id,
            'policy_no'          => $policy->policy_number,
            'period_cover_start' => $policy->policy_period_from,
            'period_cover_end'   => $policy->policy_period_to,
            'sum_insured'        => is_numeric($sumInsured) ? $sumInsured : null,
            'vehicle_number'     => is_string($vehicleNumber) ? $vehicleNumber : null,
        ];
    }
}
