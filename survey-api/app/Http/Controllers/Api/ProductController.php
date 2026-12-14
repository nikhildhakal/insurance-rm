<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Department;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $perPage = max(1, min((int) $request->query('per_page', 20), 100));
        $search = trim((string) $request->query('search', ''));

        $products = Product::with([
            'department.enabledDisabledByUser:id,name',
            'enabledDisabledByUser:id,name',
        ])
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . strtolower($search) . '%';
                $query->where(function ($q) use ($like) {
                    $q->whereRaw('LOWER(department_name) like ?', [$like])
                        ->orWhereRaw('LOWER(department_name_np) like ?', [$like])
                        ->orWhereRaw('LOWER(product_name) like ?', [$like])
                        ->orWhereRaw('LOWER(product_name_np) like ?', [$like]);
                });
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return response()->json($products);
    }

    public function departments()
    {
        return response()->json(
            Department::query()
                ->with('enabledDisabledByUser:id,name')
                ->select('id', 'name', 'code', 'name_np', 'is_enabled', 'remarks', 'enabled_disabled_by')
                ->orderBy('name')
                ->get()
        );
    }

    public function storeDepartment(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:departments,name',
            'code' => 'required|string|max:30|unique:departments,code',
            'name_np' => 'nullable|string|max:255',
            'is_enabled' => 'sometimes|boolean',
            'remarks' => 'nullable|string|max:2000',
        ]);

        $department = Department::create($validated + [
            'enabled_disabled_by' => $request->user()?->id,
        ]);

        return response()->json($department->load('enabledDisabledByUser:id,name'), 201);
    }

    public function updateDepartment(Request $request, Department $department)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('departments', 'name')->ignore($department->id)],
            'code' => ['required', 'string', 'max:30', Rule::unique('departments', 'code')->ignore($department->id)],
            'name_np' => 'nullable|string|max:255',
            'is_enabled' => 'required|boolean',
            'remarks' => 'nullable|string|max:2000',
        ]);

        if ((bool) $department->is_enabled !== (bool) $validated['is_enabled']) {
            $validated['enabled_disabled_by'] = $request->user()?->id;
        }

        $department->update($validated);

        return response()->json($department->fresh()->load('enabledDisabledByUser:id,name'));
    }

    public function destroyDepartment(Department $department)
    {
        if ($department->products()->exists()) {
            return response()->json([
                'message' => 'This department cannot be deleted while it has products.',
            ], 422);
        }

        $department->delete();

        return response()->json(null, 204);
    }

    public function store(StoreProductRequest $request)
    {
        $product = DB::transaction(function () use ($request) {
            return Product::create($this->withCodes($request->validated()) + [
                'created_by' => $request->user()?->id,
                'updated_by' => $request->user()?->id,
                'enabled_disabled_by' => $request->user()?->id,
            ]);
        });

        return response()->json($product->load([
            'department.enabledDisabledByUser:id,name',
            'enabledDisabledByUser:id,name',
        ]), 201);
    }

    public function show(Product $product)
    {
        return response()->json($product->load([
            'department.enabledDisabledByUser:id,name',
            'enabledDisabledByUser:id,name',
        ]));
    }

    public function update(UpdateProductRequest $request, Product $product)
    {
        DB::transaction(function () use ($request, $product) {
            $values = $this->withCodes($request->validated(), $product) + [
                'updated_by' => $request->user()?->id,
            ];
            if (
                array_key_exists('is_enabled', $values)
                && (bool) $product->is_enabled !== (bool) $values['is_enabled']
            ) {
                $values['enabled_disabled_by'] = $request->user()?->id;
            }
            $product->update($values);
        });

        return response()->json($product->fresh()->load([
            'department.enabledDisabledByUser:id,name',
            'enabledDisabledByUser:id,name',
        ]));
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return response()->json(null, 204);
    }

    private function withCodes(array $data, ?Product $product = null): array
    {
        if (!empty($data['department_id'])) {
            $department = Department::find($data['department_id']);
        } elseif (!empty($data['department_name'])) {
            $department = Department::firstOrCreate(
                ['name' => $data['department_name']],
                ['name_np' => $data['department_name_np'] ?? null]
            );
            $data['department_id'] = $department->id;
        } else {
            $department = $product?->department;
        }

        if ($department) {
            $data['department_name'] = $department->name;
            $data['department_name_np'] = $department->name_np;
        }

        $data['department_code'] = ($data['department_code'] ?? null)
            ?: $product?->department_code
            ?: null;

        $data['product_code'] = ($data['product_code'] ?? null)
            ?: $product?->product_code
            ?: Str::slug(($data['department_name'] ?? '') . '-' . ($data['product_name'] ?? $product?->product_name ?? ''));

        return $data;
    }
}
