<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class VendorController extends Controller
{
    public function index(Request $request)
    {
        $perPage = max(1, min((int) $request->query('per_page', 20), 500));
        $search = trim((string) $request->query('search', ''));

        $vendors = Vendor::with([
            'user:id,name',
        ])
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . mb_strtolower($search) . '%';

                $query->where(function ($q) use ($like) {
                    $q->whereRaw('LOWER(vendor_id) like ?', [$like])
                        ->orWhereRaw('LOWER(name) like ?', [$like])
                        ->orWhereRaw('LOWER(pan_no) like ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(address, \'\')) like ?', [$like])
                        ->orWhereHas('user', function ($userQuery) use ($like) {
                            $userQuery->whereRaw('LOWER(name) like ?', [$like]);
                        });
                });
            })
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return response()->json($vendors);
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);

        $vendor = DB::transaction(function () use ($request, $data) {
            return Vendor::create($data + [
                'user_id' => $request->user()?->id,
            ]);
        });

        return response()->json($vendor->load([
            'user:id,name',
        ]), 201);
    }

    public function show(Vendor $vendor)
    {
        return response()->json($vendor->load([
            'user:id,name',
        ]));
    }

    public function update(Request $request, Vendor $vendor)
    {
        $data = $this->validatedData($request, $vendor->id);

        DB::transaction(function () use ($request, $vendor, $data) {
            $vendor->update($data + [
                'user_id' => $request->user()?->id,
            ]);
        });

        return response()->json($vendor->fresh()->load([
            'user:id,name',
        ]));
    }

    public function destroy(Vendor $vendor)
    {
        $vendor->delete();

        return response()->noContent();
    }

    private function validatedData(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'vendor_id' => [
                'required',
                'string',
                'max:255',
                Rule::unique('vendors', 'vendor_id')->ignore($ignoreId),
            ],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('vendors', 'name')->ignore($ignoreId),
            ],
            'address' => [
                'nullable',
                'string',
                'max:255',
            ],
            'pan_no' => ['nullable', 'string'],
        ]);
    }
}
