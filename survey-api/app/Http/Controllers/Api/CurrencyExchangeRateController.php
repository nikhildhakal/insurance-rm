<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CurrencyExchangeRate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CurrencyExchangeRateController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);

        return CurrencyExchangeRate::query()
            ->with(['currency:id,code', 'updatedBy:id,name'])
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('currency', function ($currencyQuery) use ($search) {
                    $currencyQuery->where('code', 'like', '%'.$search.'%');
                });
            })
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $userId = $request->user()?->id;

        $rate = DB::transaction(function () use ($data, $userId) {
            $existingRates = CurrencyExchangeRate::lockForUpdate()->get();
            $makeDefault = (bool) ($data['is_default'] ?? false) || $existingRates->isEmpty();

            if ($makeDefault) {
                CurrencyExchangeRate::where('is_default', true)->update([
                    'is_default' => false,
                    'updated_by' => $userId,
                    'updated_at' => now(),
                ]);
            }

            return CurrencyExchangeRate::create([
                ...$data,
                'is_default' => $makeDefault,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);
        });

        return response()->json($rate->load(['currency:id,code', 'updatedBy:id,name']), 201);
    }

    public function update(Request $request, CurrencyExchangeRate $currencyExchangeRate)
    {
        $data = $this->validated($request, $currencyExchangeRate);
        $userId = $request->user()?->id;

        DB::transaction(function () use ($data, $currencyExchangeRate, $userId) {
            CurrencyExchangeRate::lockForUpdate()->get();
            $makeDefault = (bool) ($data['is_default'] ?? false);

            if ($makeDefault) {
                CurrencyExchangeRate::where('id', '!=', $currencyExchangeRate->id)
                    ->where('is_default', true)
                    ->update([
                        'is_default' => false,
                        'updated_by' => $userId,
                        'updated_at' => now(),
                    ]);
            } elseif ($currencyExchangeRate->is_default) {
                $makeDefault = true;
            }

            $currencyExchangeRate->update([
                ...$data,
                'is_default' => $makeDefault,
                'updated_by' => $userId,
            ]);
        });

        return $currencyExchangeRate->fresh()->load(['currency:id,code', 'updatedBy:id,name']);
    }

    public function destroy(Request $request, CurrencyExchangeRate $currencyExchangeRate)
    {
        $userId = $request->user()?->id;

        DB::transaction(function () use ($currencyExchangeRate, $userId) {
            CurrencyExchangeRate::lockForUpdate()->get();
            $wasDefault = $currencyExchangeRate->is_default;
            $currencyExchangeRate->delete();

            if ($wasDefault) {
                CurrencyExchangeRate::orderBy('id')->first()?->update([
                    'is_default' => true,
                    'updated_by' => $userId,
                ]);
            }
        });

        return response()->noContent();
    }

    private function validated(
        Request $request,
        ?CurrencyExchangeRate $currencyExchangeRate = null,
    ): array {
        return $request->validate([
            'currency_id' => [
                'required',
                'integer',
                'exists:currencies,id',
                Rule::unique('currency_exchange_rates', 'currency_id')
                    ->ignore($currencyExchangeRate?->id),
            ],
            'exchange_rate' => ['required', 'numeric', 'gt:0', 'max:999999999999.999999'],
            'is_default' => ['sometimes', 'boolean'],
        ]);
    }
}
