<?php

namespace App\Support;

use App\Models\Client;
use App\Models\Department;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

/** Reads the policy a claim is registered against. Only approved policies with a client count. */
class ClaimPolicyLookup
{
    /** Latest approved record for the exact policy number (endorsements share a number). */
    public static function byNumber(string $number): ?array
    {
        return self::first(fn ($query) => $query->where('policy_number', trim($number)));
    }

    public static function byId(int $id): ?array
    {
        return self::first(fn ($query) => $query->where('id', $id));
    }

    private static function first(callable $constraint): ?array
    {
        $query = DB::table('policies')
            ->whereNull('deleted_at')
            ->whereNotNull('verified_at')
            ->whereNotNull('policy_number')
            ->where('policy_number', '!=', '');
        $constraint($query);

        $policy = $query->orderByDesc('id')->first();
        $client = $policy?->client_id ? Client::find($policy->client_id) : null;

        if (!$client) {
            return null;
        }

        return [
            'policy' => $policy,
            'data' => json_decode($policy->policy_data ?? '', true) ?: [],
            'client' => $client,
            'department' => $policy->department_id ? Department::find($policy->department_id) : null,
            'product' => $policy->product_id ? Product::find($policy->product_id) : null,
        ];
    }
}
