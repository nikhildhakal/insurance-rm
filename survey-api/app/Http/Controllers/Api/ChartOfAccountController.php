<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account\AccountHeadMapping;
use App\Models\Account\ChartOfAccount;
use App\Services\Accounting\ChartOfAccountImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ChartOfAccountController extends Controller
{
    public function index(Request $request)
    {
        $perPage = max(1, min((int) $request->query('per_page', 20), 500));
        $search = trim((string) $request->query('search', ''));

        $chartOfAccounts = ChartOfAccount::with([
            'user:id,name',
            'accountSubType:id,account_type_id,name,code',
            'accountSubType.accountType:id,name,slug,status',
        ])
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . mb_strtolower($search) . '%';

                $query->where(function ($q) use ($like) {
                    $q->whereRaw('LOWER(code) like ?', [$like])
                        ->orWhereRaw('LOWER(budget_code) like ?', [$like])
                        ->orWhereRaw('LOWER(account_name) like ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(remarks, \'\')) like ?', [$like])
                        ->orWhereHas('user', function ($userQuery) use ($like) {
                            $userQuery->whereRaw('LOWER(name) like ?', [$like]);
                        })
                        ->orWhereHas('accountSubType', function ($subTypeQuery) use ($like) {
                            $subTypeQuery->whereRaw('LOWER(name) like ?', [$like])
                                ->orWhereRaw('LOWER(code) like ?', [$like])
                                ->orWhereHas('accountType', function ($typeQuery) use ($like) {
                                    $typeQuery->whereRaw('LOWER(name) like ?', [$like]);
                                });
                        });
                });
            })
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return response()->json($chartOfAccounts);
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);

        $chartOfAccount = DB::transaction(function () use ($request, $data) {
            return ChartOfAccount::create($data + [
                'user_id' => $request->user()?->id,
            ]);
        });

        return response()->json($chartOfAccount->load([
            'user:id,name',
            'accountSubType:id,account_type_id,name,code',
            'accountSubType.accountType:id,name,slug,status',
        ]), 201);
    }

    public function show(ChartOfAccount $chartOfAccount)
    {
        return response()->json($chartOfAccount->load([
            'user:id,name',
            'accountSubType:id,account_type_id,name,code',
            'accountSubType.accountType:id,name,slug,status',
        ]));
    }

    public function update(Request $request, ChartOfAccount $chartOfAccount)
    {
        $data = $this->validatedData($request, $chartOfAccount->id);

        DB::transaction(function () use ($request, $chartOfAccount, $data) {
            $chartOfAccount = ChartOfAccount::whereKey($chartOfAccount->id)->lockForUpdate()->firstOrFail();
            $chartOfAccount->update($data + [
                'user_id' => $request->user()?->id,
            ]);
        });

        return response()->json($chartOfAccount->fresh()->load([
            'user:id,name',
            'accountSubType:id,account_type_id,name,code',
            'accountSubType.accountType:id,name,slug,status',
        ]));
    }

    public function destroy(ChartOfAccount $chartOfAccount)
    {
        // Soft delete skips the FK, so block heads that policy vouchers still post to.
        if (AccountHeadMapping::where('chart_of_account_id', $chartOfAccount->id)->exists()) {
            throw ValidationException::withMessages([
                'chart_of_account' => 'This ledger head is used in voucher head mapping. Change the mapping first.',
            ]);
        }

        DB::transaction(function () use ($chartOfAccount) {
            ChartOfAccount::whereKey($chartOfAccount->id)->lockForUpdate()->firstOrFail()->delete();
        });

        return response()->noContent();
    }

    /** Checks an import file and lists what it would create / update, saving nothing. */
    public function importPreview(Request $request, ChartOfAccountImport $import)
    {
        return response()->json($import->preview($this->importFile($request)));
    }

    /** Imports heads keyed on code: existing codes are updated, new codes created. */
    public function import(Request $request, ChartOfAccountImport $import)
    {
        $file = $this->importFile($request);
        $preview = $import->preview($file);
        $changesExisting = $preview['summary']['update'] + $preview['summary']['restore'] > 0;
        abort_if($changesExisting && !$request->user()?->can('edit accounting'), 403,
            'This file changes existing heads, which needs the edit accounting permission.');

        $summary = $import->import($file, $request->user()?->id);

        return response()->json([
            'message' => sprintf('Imported: %d created, %d updated, %d restored, %d unchanged.',
                $summary['create'], $summary['update'], $summary['restore'], $summary['unchanged']),
            'summary' => $summary,
        ]);
    }

    private function importFile(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'max:5120', 'mimes:csv,txt,xlsx']]);

        return $request->file('file');
    }

    private function validatedData(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'account_sub_type_id' => ['required', 'integer', 'exists:account_sub_types,id'],
            'code' => [
                'required',
                'string',
                'max:255',
                Rule::unique('chart_of_accounts', 'code')->ignore($ignoreId),
            ],
            'budget_code' => [
                'required',
                'string',
                'max:255',
            ],
            'account_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('chart_of_accounts', 'account_name')->ignore($ignoreId),
            ],
            'remarks' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999999'],
        ]);
    }
}
