<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bank;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;

class BankController extends Controller
{
    public function index(Request $request)
    {
        // The banks table was removed by a migration; keep lookups working without it.
        if (! Schema::hasTable('banks')) {
            return new LengthAwarePaginator([], 0, max(1, (int) $request->query('per_page', 20)));
        }

        $search = trim((string) $request->query('search', ''));

        return Bank::when($search !== '', function ($query) use ($search) {
            $like = '%' . strtolower($search) . '%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('LOWER(bank_name) like ?', [$like])
                    ->orWhereRaw('LOWER(code) like ?', [$like])
                    ->orWhereRaw('LOWER(bank_name_np) like ?', [$like])
                    ->orWhereRaw('LOWER(address) like ?', [$like])
                    ->orWhereRaw('LOWER(address_np) like ?', [$like])
                    ->orWhereRaw('LOWER(type) like ?', [$like]);
            });
        })->orderBy('bank_name', 'asc')->paginate((int) $request->query('per_page', 20));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        return response()->json(Bank::create($data), 201);
    }

    public function update(Request $request, Bank $bank)
    {
        $data = $this->validated($request);
        $bank->update($data);

        return $bank->fresh();
    }

    public function destroy(Bank $bank)
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($bank) {
            Bank::whereKey($bank->id)->lockForUpdate()->firstOrFail()->delete();
        });

        return response()->json(null, 204);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'bank_name' => 'required|string|max:255',
            'code' => 'nullable|string|max:255',
            'bank_name_np' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'address_np' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'type' => 'required|in:Bank,Finance',
        ]);
    }
}
