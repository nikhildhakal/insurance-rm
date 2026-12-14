<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAgentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'honour' => 'nullable|string|max:50',
            'name' => 'required|string|max:255',
            'province_id' => 'nullable|integer|min:1|max:7',
            'district_id' => 'nullable|exists:districts,id',
            'local_level_id' => 'nullable|exists:municipalities,id',
            'ward_no' => 'nullable|string|max:50',
            'tole' => 'nullable|string|max:255',
            'date_of_birth' => 'nullable|regex:/^\d{4}-\d{2}-\d{2}$/',
            'citizenship_no' => 'nullable|string|max:100',
            'citizenship_issue_district_id' => 'nullable|exists:districts,id',
            'citizenship_issue_date' => 'nullable|regex:/^\d{4}-\d{2}-\d{2}$/',
            'pan_no' => 'nullable|string|max:100',
            'mobile_no' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'gender' => 'nullable|string|max:50',
            'agent_licence_no' => 'nullable|string|max:100',
            'licence_issue_date' => 'nullable|regex:/^\d{4}-\d{2}-\d{2}$/',
            'licence_expiry_date' => 'nullable|regex:/^\d{4}-\d{2}-\d{2}$/',
            'father_name' => 'nullable|string|max:255',
            'father_citizenship_no' => 'nullable|string|max:100',
            'father_citizenship_issue_district_id' => 'nullable|exists:districts,id',
            'father_province_id' => 'nullable|integer|min:1|max:7',
            'father_district_id' => 'nullable|exists:districts,id',
            'father_local_level_id' => 'nullable|exists:municipalities,id',
            'father_ward_no' => 'nullable|string|max:50',
            'father_tole' => 'nullable|string|max:255',
            'grandfather_name' => 'nullable|string|max:255',
            'grandfather_citizenship_no' => 'nullable|string|max:100',
            'grandfather_citizenship_issue_district_id' => 'nullable|exists:districts,id',
            'grandfather_province_id' => 'nullable|integer|min:1|max:7',
            'grandfather_district_id' => 'nullable|exists:districts,id',
            'grandfather_local_level_id' => 'nullable|exists:municipalities,id',
            'grandfather_ward_no' => 'nullable|string|max:50',
            'grandfather_tole' => 'nullable|string|max:255',
            'mother_name' => 'nullable|string|max:255',
            'spouse_name' => 'nullable|string|max:255',
            'spouse_citizenship_no' => 'nullable|string|max:100',
            'spouse_citizenship_issue_district_id' => 'nullable|exists:districts,id',
            'spouse_province_id' => 'nullable|integer|min:1|max:7',
            'spouse_district_id' => 'nullable|exists:districts,id',
            'spouse_local_level_id' => 'nullable|exists:municipalities,id',
            'spouse_ward_no' => 'nullable|string|max:50',
            'spouse_tole' => 'nullable|string|max:255',
            'citizenship_document' => 'nullable|file|max:10240',
            'photo' => 'nullable|image|max:5120',
            'agent_licence_document' => 'nullable|file|max:10240',
            'pan_document' => 'nullable|file|max:10240',
            'certificate_document' => 'nullable|file|max:10240',
        ];
    }
}
