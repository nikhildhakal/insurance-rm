<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CurrencyController extends Controller
{
    public function index()
    {
        return Currency::withExists(['exchangeRate as has_exchange_rate'])
            ->orderBy('code')
            ->get();
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        return response()->json(Currency::create($data), 201);
    }

    public function update(Request $request, Currency $currency)
    {
        $currency->update($this->validated($request, $currency));

        return $currency->fresh();
    }

    public function destroy(Currency $currency)
    {
        if ($currency->exchangeRate()->exists()) {
            return response()->json([
                'message' => 'This currency is used by an exchange rate and cannot be deleted.',
            ], 422);
        }

        $currency->delete();

        return response()->noContent();
    }

    private function validated(Request $request, ?Currency $currency = null): array
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
        ]);

        return $request->validate([
            'code' => [
                'required',
                'string',
                'max:10',
                Rule::unique('currencies', 'code')->ignore($currency?->id),
            ],
        ]);
    }
}
