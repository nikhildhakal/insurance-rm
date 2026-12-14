<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account\AccountSubType;
use App\Models\Account\AccountType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountSubTypeController extends Controller
{
    public function index(Request $request)
    {
        $perPage = max(1, min((int) $request->query('per_page', 20), 500));
        $search = trim((string) $request->query('search', ''));

        $subTypes = AccountSubType::with([
            'accountType:id,name,slug,status',
            'user:id,name',
            'parent:id,code,name',
        ])
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . mb_strtolower($search) . '%';

                $query->where(function ($q) use ($like) {
                    $q->whereRaw('LOWER(code) like ?', [$like])
                        ->orWhereRaw('LOWER(name) like ?', [$like])
                        ->orWhereHas('accountType', function ($typeQuery) use ($like) {
                            $typeQuery->whereRaw('LOWER(name) like ?', [$like]);
                        })
                        ->orWhereHas('user', function ($userQuery) use ($like) {
                            $userQuery->whereRaw('LOWER(name) like ?', [$like]);
                        });
                });
            })
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return response()->json($subTypes);
    }

    public function accountTypes()
    {
        return response()->json(
            AccountType::query()
                ->select('id', 'name', 'slug', 'status')
                ->orderBy('name')
                ->get()
        );
    }

    public function store(Request $request)
    {
        $subType = DB::transaction(function () use ($request) {
            $data = $this->validatedData($request);

            return AccountSubType::create($data + [
                'user_id' => $request->user()?->id,
            ]);
        });

        return response()->json($subType->load([
            'accountType:id,name,slug,status',
            'user:id,name',
            'parent:id,code,name',
        ]), 201);
    }

    public function show(AccountSubType $accountSubType)
    {
        return response()->json($accountSubType->load([
            'accountType:id,name,slug,status',
            'user:id,name',
            'parent:id,code,name',
        ]));
    }

    public function update(Request $request, AccountSubType $accountSubType)
    {
        DB::transaction(function () use ($request, $accountSubType) {
            // One group change at a time, so two saves can't put groups inside each other.
            AccountSubType::withTrashed()->orderBy('id')->lockForUpdate()->get(['id']);
            $data = $this->validatedData($request, $accountSubType);
            $accountSubType->chartOfAccounts()->orderBy('id')->lockForUpdate()->get();
            $accountSubType->update($data + [
                'user_id' => $request->user()?->id,
            ]);
            // Everything under a group shares its account type. Saved one by one so the bank ledger rule applies.
            AccountSubType::withTrashed()
                ->whereIn('id', AccountSubType::descendantIds($accountSubType->id))
                ->where('account_type_id', '!=', $accountSubType->account_type_id)
                ->get()
                ->each(function (AccountSubType $descendant) use ($accountSubType) {
                    $descendant->chartOfAccounts()->orderBy('id')->lockForUpdate()->get();
                    $descendant->update(['account_type_id' => $accountSubType->account_type_id]);
                });
        });

        return response()->json($accountSubType->fresh()->load([
            'accountType:id,name,slug,status',
            'user:id,name',
            'parent:id,code,name',
        ]));
    }

    public function destroy(AccountSubType $accountSubType)
    {
        DB::transaction(function () use ($accountSubType) {
            $accountSubType->chartOfAccounts()->orderBy('id')->lockForUpdate()->get();
            $accountSubType->delete();
        });

        return response()->noContent();
    }

    private function validatedData(Request $request, ?AccountSubType $current = null): array
    {
        $ignoreId = $current?->id;
        $data = $request->validate([
            'account_type_id' => ['required', 'integer', 'exists:account_types,id'],
            'code' => [
                'required',
                'string',
                'max:255',
                Rule::unique('account_sub_types', 'code')->ignore($ignoreId),
            ],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('account_sub_types', 'name')->ignore($ignoreId),
            ],
            // Left out of an update, the parent and order stay as they are.
            'parent_id' => ['nullable', 'integer', Rule::exists('account_sub_types', 'id')->whereNull('deleted_at')],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999999'],
        ]);

        $parentId = array_key_exists('parent_id', $data) ? $data['parent_id'] : $current?->parent_id;
        $parent = $parentId ? AccountSubType::find($parentId) : null;
        if ($parent && $current && in_array($parent->id, AccountSubType::descendantIds($current->id), true)) {
            throw ValidationException::withMessages(['parent_id' => 'A group cannot be placed inside itself or one of its own groups.']);
        }
        if ($parent && (int) $parent->account_type_id !== (int) $data['account_type_id']) {
            throw ValidationException::withMessages(['parent_id' => 'The parent group must have the same account type.']);
        }

        return $data;
    }
}
