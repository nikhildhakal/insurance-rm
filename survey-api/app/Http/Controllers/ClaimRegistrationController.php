<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Support\ClaimPolicyLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClaimRegistrationController extends Controller
{
    public function policy(Request $request): JsonResponse
    {
        $data = $request->validate(['policy_number' => 'required|string|max:255']);
        $found = ClaimPolicyLookup::byNumber($data['policy_number']);

        if (!$found) {
            return response()->json(['found' => false]);
        }

        ['policy' => $policy, 'data' => $policyData, 'client' => $client, 'department' => $department, 'product' => $product] = $found;

        return response()->json([
            'found' => true,
            'policy_id' => $policy->id,
            'policy_number' => $policy->policy_number,
            'type_of_coverage' => $policy->type_of_coverage ?? null,
            'client' => [
                'name' => $client->c_name,
                'code' => $client->code,
                'address' => $client->c_address ?: ($policyData['permanent_address_np'] ?? null),
                'phone' => $client->c_phone ?: ($policyData['mobile_number'] ?? $policyData['phone_no'] ?? null),
                'email' => $client->email,
            ],
            'department' => $department?->only(['id', 'name', 'code']),
            'product' => $product ? [
                'id' => $product->id,
                'name' => $product->product_name,
                'short_form' => $product->short_form,
            ] : null,
        ]);
    }

    /** Departments and their classes, for claims whose policy is not in the system. */
    public function options(): JsonResponse
    {
        $departments = Department::query()
            ->where('is_enabled', true)
            ->with(['products' => fn ($query) => $query->where('is_enabled', true)->orderBy('product_name')])
            ->orderBy('name')
            ->get();

        return response()->json($departments->map(fn (Department $department) => [
            'id' => $department->id,
            'name' => $department->name,
            'code' => $department->code,
            'products' => $department->products->map(fn ($product) => [
                'id' => $product->id,
                'name' => $product->product_name,
                'short_form' => $product->short_form,
            ])->values(),
        ])->values());
    }
}
