<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\Municipality;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    // GET /api/districts
    public function districts()
    {
        return District::when(
            request()->filled('province_id'),
            fn($q) => $q->where('province_id', request()->integer('province_id'))
        )
            ->orderBy('name')
            ->get(['id', 'name', 'nepali_name', 'province_id']);
    }

    public function municipalities(Request $request)
    {
        $request->validate(['district_id' => 'nullable|exists:districts,id']);

        return Municipality::when(
            $request->filled('district_id'),
            fn($q) => $q->where('district_id', $request->district_id)
        )
            ->orderBy('name')
            ->get(['id', 'name', 'nepali_name', 'type', 'type_np', 'district_id', 'province']);
    }
}
