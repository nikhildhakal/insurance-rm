<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account\TransactionType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TransactionTypeController extends Controller
{
    public function index(Request $request)
    {
        $perPage = max(1, min((int) $request->query('per_page', 20), 500));
        $search = trim((string) $request->query('search', ''));

        $transactionTypes = TransactionType::with([
            'user:id,name',
        ])
            ->when($request->boolean('manual'), fn ($query) => $query->manual())
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . mb_strtolower($search) . '%';

                $query->where(function ($q) use ($like) {
                    $q->whereRaw('LOWER(name) like ?', [$like])
                        ->orWhereHas('user', function ($userQuery) use ($like) {
                            $userQuery->whereRaw('LOWER(name) like ?', [$like]);
                        });
                });
            })
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return response()->json($transactionTypes);
    }

    public function store(Request $request)
    {
        throw ValidationException::withMessages([
            'name' => 'Voucher types are fixed and new ones cannot be added.',
        ]);
    }

    public function show(TransactionType $transactionType)
    {
        return response()->json($transactionType->load([
            'user:id,name',
        ]));
    }

    public function update(Request $request, TransactionType $transactionType)
    {
        $this->assertNotFixed($transactionType);
        $data = $this->validatedData($request, $transactionType->id);
        $this->ensureSlugNotReserved(Str::slug($data['name']));

        DB::transaction(function () use ($request, $transactionType, $data) {
            $transactionType->update($data + [
                'user_id' => $request->user()?->id,
                'slug' => Str::slug($data['name']),
            ]);
        });

        return response()->json($transactionType->fresh()->load([
            'user:id,name',
        ]));
    }

    public function destroy(TransactionType $transactionType)
    {
        $this->assertNotFixed($transactionType);

        $transactionType->delete();

        return response()->noContent();
    }

    /** Posting, numbering and the voucher forms rely on the fixed types, so they stay as seeded. */
    private function assertNotFixed(TransactionType $transactionType): void
    {
        if ($transactionType->is_system) {
            throw ValidationException::withMessages(['name' => 'Fixed voucher types cannot be renamed or deleted.']);
        }
    }

    private function ensureSlugNotReserved(string $slug): void
    {
        if (array_key_exists($slug, TransactionType::TYPES)) {
            throw ValidationException::withMessages(['name' => 'This name is reserved for a fixed voucher type.']);
        }
    }

    private function validatedData(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('transaction_types', 'name')->ignore($ignoreId),
            ],
        ]);
    }
}
