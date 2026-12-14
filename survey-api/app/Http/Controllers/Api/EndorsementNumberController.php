<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EndorsementNumber;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EndorsementNumberController extends Controller
{
    public function index()
    {
        return EndorsementNumber::query()
            ->orderBy('code')
            ->get();
    }

    public function store(Request $request)
    {
        $endorsementNumber = EndorsementNumber::create($this->validated($request));

        return response()->json($endorsementNumber, 201);
    }

    public function update(Request $request, EndorsementNumber $endorsementNumber)
    {
        $endorsementNumber->update($this->validated($request, $endorsementNumber));

        return $endorsementNumber->fresh();
    }

    public function destroy(EndorsementNumber $endorsementNumber)
    {
        $endorsementNumber->delete();

        return response()->noContent();
    }

    private function validated(Request $request, ?EndorsementNumber $endorsementNumber = null): array
    {
        return $request->validate([
            'code' => [
                'required',
                'integer',
                'min:0',
                'max:4294967295',
                Rule::unique('endorsement_numbers', 'code')->ignore($endorsementNumber?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
        ]);
    }
}
