<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientBranch;
use App\Models\ClientDirector;
use App\Models\ClientSignatory;
use App\Models\SetupHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ClientKycController extends Controller
{
    // GET /api/clients/{client}/kyc
    public function show(Client $client)
    {
        $client->load([
            'kycDetail',
            'kycDetail.passportIssueDistrict',
            'familyDetail.addresses',
            'companyDetail',
            'branches',
            'directors.addresses',
            'signatories.addresses',
            'riskFactors',
            'addresses',
        ]);

        foreach ([$client->directors, $client->signatories] as $people) {
            foreach ($people as $person) {
                $person->setAttribute(
                    'photo_url',
                    $person->photo_path ? Storage::disk('public')->url($person->photo_path) : null,
                );
            }
        }

        return $client;
    }

    public function history(Client $client)
    {
        $rows = SetupHistory::with('user')
            ->where('module', 'Client KYC')
            ->where('subject_type', Client::class)
            ->where('subject_id', $client->id)
            ->oldest('id')
            ->get();
        $result = collect();
        $pending = collect();
        foreach ($rows as $row) {
            if ($row->action === 'submitted' || ($row->action === 'updated' && data_get($row->new_values, 'kyc_status') === 'verified')) {
                $changes = [];
                foreach ($pending as $change) $changes = array_replace_recursive($changes, $change->new_values ?: []);
                $row->action = 'submitted';
                $row->new_values = ['description' => 'KYC submitted', 'changes' => $changes];
                $pending = collect(); $result->push($row); continue;
            }
            if ($row->action === 'updated') { $pending->push($row); continue; }
            $result = $result->merge($pending)->push($row);
            $pending = collect();
        }
        return $result->merge($pending)->sortByDesc('id')->values();
    }

    // PUT /api/clients/{client}/kyc - saves kyc + family + company in one transaction
    public function update(Request $request, Client $client)
    {
        $data = $request->validate([
            'kyc' => 'sometimes|array',
            'kyc.*' => 'nullable',
            'kyc.marital_status' => 'nullable|string|max:255',
            'kyc.marital_status_other' => 'nullable|string|max:255',
            'kyc.religion' => 'nullable|string|max:255',
            'kyc.religion_other' => 'nullable|string|max:255',
            'kyc.passport_no' => 'nullable|string|max:255',
            'kyc.passport_issue_date_bs' => 'nullable|string|max:255',
            'kyc.passport_issue_district_id' => 'nullable|exists:districts,id',
            'family' => 'sometimes|array',
            'family.fathers_name' => 'nullable|string',
            'family.fathers_citizenship_no' => 'nullable|string',
            'family.father_citz_district_id' => 'nullable',
            'family.grandfathers_name' => 'nullable|string',
            'family.grandfathers_citizenship_no' => 'nullable|string',
            'family.grandfather_citz_district_id' => 'nullable',
            'family.mothers_name' => 'nullable|string',
            'family.mother_citizen_no' => 'nullable|string',
            'family.mother_citz_district_id' => 'nullable',
            'family.spouse_name' => 'nullable|string',
            'family.spouse_citizen_no' => 'nullable|string',
            'family.spouse_citz_district_id' => 'nullable',
            'family.addresses' => 'sometimes|array',
            'family.addresses.*.context' => 'required_with:family.addresses|in:father,grandfather,mother,spouse',
            'family.addresses.*.province_id' => 'nullable',
            'family.addresses.*.district_id' => 'nullable',
            'family.addresses.*.local_level_id' => 'nullable',
            'family.addresses.*.ward_no' => 'nullable|string',
            'family.addresses.*.tole' => 'nullable|string',
            'company' => 'sometimes|array',
            'company.*' => 'nullable',
            'risk_factor_ids' => 'sometimes|array',
            'risk_factor_ids.*' => 'exists:lookup_values,id',
        ]);

        $client->load(['kycDetail', 'familyDetail', 'companyDetail']);
        $before = [
            'kyc' => $client->kycDetail?->getAttributes() ?? [],
            'family' => $client->familyDetail?->getAttributes() ?? [],
            'company' => $client->companyDetail?->getAttributes() ?? [],
            'risk_factor_ids' => $client->riskFactors()->pluck('lookup_values.id')->sort()->values()->all(),
        ];

        DB::transaction(function () use ($data, $client) {
            if (isset($data['kyc'])) {
                // kyc_no is server-generated only, never trust client input for it
                $kycFields = collect($data['kyc'])->except('kyc_no')->all();

                $kycDetail = $client->kycDetail()->firstOrNew(['client_id' => $client->id]);
                if (!$kycDetail->exists) {
                    $kycDetail->client_id = $client->id;
                    $kycDetail->kyc_no = $this->generateKycNo($client);
                }
                $kycDetail->fill($kycFields);
                $kycDetail->save();

                // Update main client table from kyc inputs
                $clientSyncMap = [
                    'name_en' => 'c_name',
                    'mobile_number' => 'c_phone',
                ];

                $clientSyncFields = [];
                foreach ($clientSyncMap as $kycKey => $clientColumn) {
                    $value = $kycFields[$kycKey] ?? null;
                    if (is_string($value)) {
                        $value = trim($value);
                    }
                    if ($value !== null && $value !== '') {
                        $clientSyncFields[$clientColumn] = $value;
                    }
                }

                if (!empty($clientSyncFields)) {
                    $client->forceFill($clientSyncFields)->save();
                }
            }

            if (isset($data['family'])) {
                $familyAddresses = $data['family']['addresses'] ?? null;
                $familyFields = collect($data['family'])->except('addresses')->all();

                $familyDetail = $client->familyDetail()->updateOrCreate(
                    ['client_id' => $client->id],
                    $familyFields
                );

                if ($familyAddresses !== null) {
                    foreach ($familyAddresses as $addr) {
                        $familyDetail->addresses()->updateOrCreate(
                            ['context' => $addr['context']],
                            collect($addr)->except('context')->all()
                        );
                    }
                }
            }

            if (isset($data['company'])) {
                $client->companyDetail()->updateOrCreate(['client_id' => $client->id], $data['company']);
            }
            if (isset($data['risk_factor_ids'])) {
                $client->riskFactors()->sync($data['risk_factor_ids']);
            }

            $client->forceFill([
                'kyc_status' => $this->deriveKycStatus($client->fresh([
                    'kycDetail',
                    'familyDetail',
                    'companyDetail',
                    'branches',
                    'directors',
                    'signatories',
                ])),
            ])->save();
        });

        $fresh = $client->fresh(['kycDetail', 'familyDetail', 'companyDetail']);
        $changes = [];
        foreach (['kyc', 'family', 'company'] as $section) {
            if (isset($data[$section])) {
                $changes[$section] = $this->changedFields($before[$section], $fresh->{$section === 'kyc' ? 'kycDetail' : $section}?->getAttributes() ?? [], $data[$section]);
                if (!$changes[$section]) unset($changes[$section]);
            }
        }
        if (array_key_exists('risk_factor_ids', $data)) {
            $afterRisk = $client->fresh()->riskFactors()->pluck('lookup_values.id')->sort()->values()->all();
            if ($before['risk_factor_ids'] !== $afterRisk) $changes['risk_factor_ids'] = $afterRisk;
        }
        if ($changes) $this->recordHistory($client, 'updated', $changes);

        return $this->show($fresh);
    }

    public function submit(Request $request, Client $client)
    {
        $data = $request->validate([
            'confirmed' => ['required', 'accepted'],
        ]);

        $client->load([
            'kycDetail',
            'familyDetail',
            'companyDetail',
            'branches',
            'directors',
            'signatories',
        ]);

        if (!$client->kycDetail) {
            throw ValidationException::withMessages([
                'confirmed' => 'Complete the KYC form before submitting.',
            ]);
        }

        $client->forceFill([
            'kyc_status' => 'verified',
            'kyc_verified_at' => now(),
        ])->save();

        $this->recordHistory($client, 'submitted', ['description' => 'KYC submitted']);

        return $this->show($client);
    }

    private function recordHistory(Client $client, string $action, array $changes): void
    {
        SetupHistory::create([
            'user_id' => request()->user()?->id,
            'module' => 'Client KYC',
            'action' => $action,
            'subject_type' => Client::class,
            'subject_id' => $client->id,
            'new_values' => $changes,
            'ip_address' => request()->ip(),
        ]);
    }

    private function changedFields(array $before, array $after, array $input): array
    {
        $changes = [];
        foreach (array_keys($input) as $key) {
            if ($key === 'kyc_no') continue;
            $old = $before[$key] ?? null;
            $new = $after[$key] ?? ($input[$key] ?? null);
            if (json_encode($old) !== json_encode($new)) $changes[$key] = $new;
        }
        return $changes;
    }

    private function generateKycNo(Client $client): string
    {
        // deterministic + unique since client_id is 1-to-1 with client_kyc_details
        return 'KYC-' . str_pad($client->id, 6, '0', STR_PAD_LEFT);
    }

    private function deriveKycStatus(Client $client): string
    {
        if (($client->kyc_status ?? null) === 'verified' || $client->kyc_verified_at) {
            return 'verified';
        }

        if (!$client->kycDetail) {
            return 'remaining';
        }

        $sections = [
            (bool) $client->familyDetail,
            (bool) $client->companyDetail,
            $client->branches->isNotEmpty(),
            $client->directors->isNotEmpty(),
            $client->signatories->isNotEmpty(),
        ];

        if (!in_array(true, $sections, true)) {
            return 'started';
        }

        if (count(array_filter($sections)) >= count($sections)) {
            return 'completed';
        }

        return 'pending';
    }

    // ---- Directors ----
    public function storeDirector(Request $request, Client $client)
    {
        $data = $request->validate(['name' => 'required|string']);
        $fields = $request->except(['client_id', 'address', 'photo']);
        if ($request->hasFile('photo')) $fields['photo_path'] = $request->file('photo')->store('client-representatives', 'public');
        $director = $client->directors()->create($data + $fields);
        $this->saveRepresentativeAddresses($director, $request->input('address'));
        return $director->load('addresses');
    }

    public function updateDirector(Request $request, Client $client, ClientDirector $director)
    {
        $fields = $request->except(['address', 'photo']);
        if ($request->hasFile('photo')) $fields['photo_path'] = $request->file('photo')->store('client-representatives', 'public');
        $director->update($fields);
        $this->saveRepresentativeAddresses($director, $request->input('address'));
        return $director->load('addresses');
    }

    public function destroyDirector(Client $client, ClientDirector $director)
    {
        $director->delete();
        return response()->noContent();
    }

    // ---- Signatories ----
    public function storeSignatory(Request $request, Client $client)
    {
        $data = $request->validate(['name' => 'required|string']);
        $fields = $request->except(['client_id', 'address', 'photo']);
        if ($request->hasFile('photo')) $fields['photo_path'] = $request->file('photo')->store('client-representatives', 'public');
        $signatory = $client->signatories()->create($data + $fields);
        $this->saveSignatoryAddresses($signatory, $request->input('address'));
        return $signatory->load('addresses');
    }
    public function updateSignatory(Request $request, Client $client, ClientSignatory $signatory)
    {
        $fields = $request->except(['address', 'photo']);
        if ($request->hasFile('photo')) $fields['photo_path'] = $request->file('photo')->store('client-representatives', 'public');
        $signatory->update($fields);
        $this->saveSignatoryAddresses($signatory, $request->input('address'));
        return $signatory->load('addresses');
    }

    private function saveSignatoryAddresses(ClientSignatory $signatory, $value): void
    {
        if (!$value) return;
        $addresses = json_decode($value, true) ?: $value;
        if (isset($addresses['primary']) || isset($addresses['present']) || isset($addresses['temporary'])) {
            foreach (['primary', 'temporary'] as $context) {
                if (!empty($addresses[$context])) $signatory->addresses()->updateOrCreate(['context' => $context], $addresses[$context]);
            }
            return;
        }
        $signatory->addresses()->updateOrCreate(['context' => 'primary'], $addresses);
    }

    private function saveRepresentativeAddresses($representative, $value): void
    {
        if (!$value) return;
        $addresses = json_decode($value, true) ?: $value;
        if (isset($addresses['primary']) || isset($addresses['temporary'])) {
            foreach (['primary', 'temporary'] as $context) {
                if (!empty($addresses[$context])) {
                    $representative->addresses()->updateOrCreate(['context' => $context], $addresses[$context]);
                }
            }
            return;
        }
        $representative->addresses()->updateOrCreate(['context' => 'primary'], $addresses);
    }

    public function destroySignatory(Client $client, ClientSignatory $signatory)
    {
        $signatory->delete();
        return response()->noContent();
    }

    // ---- Branches ----
    public function storeBranch(Request $request, Client $client)
    {
        $data = $request->validate(['branch_name_en' => 'required|string'] + $this->branchLocationRules());
        return $client->branches()->create($data + $request->except('client_id'));
    }

    public function updateBranch(Request $request, Client $client, ClientBranch $branch)
    {
        $request->validate($this->branchLocationRules());
        $branch->update($request->all());
        return $branch;
    }

    private function branchLocationRules(): array
    {
        return [
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'location_name' => 'nullable|string|max:500',
        ];
    }

    public function destroyBranch(Client $client, ClientBranch $branch)
    {
        $branch->delete();
        return response()->noContent();
    }
    public function showDocuments(Client $client)
    {
        return $client->kycDocument()->firstOrNew(['client_id' => $client->id]);
    }
    public function updateDocuments(Request $request, Client $client)
    {
        $data = $request->validate([
            'id_type' => 'nullable|in:citizenship,nid,passport',
            'id_document' => 'nullable|file|max:10240',
            'personal_photo' => 'nullable|image|max:5120',
            'registration_certificate' => 'nullable|file|max:10240',
            'registration_type' => 'nullable|in:pan,vat',
            'registration_photo' => 'nullable|file|max:10240',
            'nid_document' => 'nullable|file|max:10240',
            'citizenship_document' => 'nullable|file|max:10240',
            'passport_document' => 'nullable|file|max:10240',
            'pan_document' => 'nullable|file|max:10240',
        ]);

        $doc = $client->kycDocument()->firstOrNew(['client_id' => $client->id]);

        foreach (['id_document', 'personal_photo', 'registration_certificate', 'registration_photo', 'nid_document', 'citizenship_document', 'passport_document', 'pan_document'] as $field) {
            if ($request->hasFile($field)) {
                if ($doc->{$field . '_path'}) {
                    Storage::disk('public')->delete($doc->{$field . '_path'});
                }
                $doc->{$field . '_path'} = $request->file($field)->store('client_kyc_documents', 'public');
            }
        }

        if ($request->filled('id_type')) $doc->id_type = $data['id_type'];
        if ($request->filled('registration_type')) $doc->registration_type = $data['registration_type'];
        $doc->client_id = $client->id;
        $doc->save();

        return $doc;
    }
}
