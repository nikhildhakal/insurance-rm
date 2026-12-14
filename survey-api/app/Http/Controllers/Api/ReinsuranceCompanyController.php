<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReinsuranceCompany;
use Illuminate\Http\Request;

class ReinsuranceCompanyController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        return ReinsuranceCompany::with(['district:id,name', 'localLevel:id,name'])
            ->when($request->filled('company_origin'), fn ($query) => $query->where('company_origin', $request->query('company_origin')))
            ->when($search !== '', function ($query) use ($search) {
            $like = '%' . strtolower($search) . '%';
            $query->whereRaw('LOWER(company_name) like ?', [$like])
                ->orWhereRaw('LOWER(company_type) like ?', [$like])
                ->orWhereRaw('LOWER(email) like ?', [$like])
                ->orWhereRaw('LOWER(foreign_email) like ?', [$like]);
        })->latest()->paginate((int) $request->query('per_page', 20));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()?->id;
        $data['updated_by'] = $request->user()?->id;

        return response()->json(ReinsuranceCompany::create($data), 201);
    }

    public function show(ReinsuranceCompany $reinsurance_company)
    {
        return $reinsurance_company;
    }

    public function update(Request $request, ReinsuranceCompany $reinsurance_company)
    {
        $data = $this->validated($request);
        $data['updated_by'] = $request->user()?->id;
        $reinsurance_company->update($data);

        return $reinsurance_company->fresh();
    }

    public function destroy(ReinsuranceCompany $reinsurance_company)
    {
        $reinsurance_company->delete();

        return response()->json(null, 204);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'party_type' => 'nullable|in:broker,reinsurer',
            'company_type' => 'nullable|string|max:100',
            'company_origin' => 'nullable|string|max:100',
            'company_name' => 'nullable|string|max:255',
            'province_id' => 'nullable|integer|min:1|max:7',
            'district_id' => 'nullable|exists:districts,id',
            'local_level_id' => 'nullable|exists:municipalities,id',
            'ward_no' => 'nullable|string|max:50',
            'tole' => 'nullable|string|max:255',
            'house_no' => 'nullable|string|max:255',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'location_name' => 'nullable|string|max:255',
            'temporary_province_id' => 'nullable|integer|min:1|max:7',
            'temporary_district_id' => 'nullable|exists:districts,id',
            'temporary_local_level_id' => 'nullable|exists:municipalities,id',
            'temporary_ward_no' => 'nullable|string|max:50',
            'temporary_tole' => 'nullable|string|max:255',
            'temporary_house_no' => 'nullable|string|max:255',
            'temporary_latitude' => 'nullable|numeric',
            'temporary_longitude' => 'nullable|numeric',
            'temporary_location_name' => 'nullable|string|max:255',
            'vat_pan_registration_number' => 'nullable|string|max:100',
            'phone_number' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'rating' => 'nullable|numeric',
            'account_code' => 'nullable|string|max:100',
            'bank_account_details' => 'nullable|string',
            'foreign_country' => 'nullable|string|max:100',
            'foreign_city' => 'nullable|string|max:255',
            'foreign_full_address' => 'nullable|string',
            'foreign_registration_number' => 'nullable|string|max:100',
            'foreign_phone_number' => 'nullable|string|max:50',
            'foreign_email' => 'nullable|email|max:255',
            'foreign_account_code' => 'nullable|string|max:100',
            'foreign_bank_account_details' => 'nullable|string',
        ]);
    }
}
