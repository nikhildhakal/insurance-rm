<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\PolicyDetail;
use App\Models\VehicleParticular;
use App\Models\DriverLicense;
use App\Models\PoliceReport;
use App\Models\IncidentDetail;
use App\Models\ExecutiveSummary;
use App\Models\Enclosure;
use App\Models\SurveyVisit;
use App\Models\Workshop;
use App\Models\LossAssessmentItem;
use App\Models\Client;
use App\Models\DeputationQuotation;
use App\Models\UploadedDocument;
use App\Models\User;
use App\Models\Comment;
use App\Models\Company;
use App\Models\VehicleModel;
use App\Notifications\StatusReportSubmittedNotification;
use App\Models\StatusReport;
use App\Models\ReportCheck;
use App\Models\PerformaInvoice;
use App\Models\WorkshopDetail;
use App\Services\InsuranceFeeCalculator;
use App\Services\FileUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;
use Carbon\Carbon;
use Dotenv\Exception\ValidationException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Spatie\Browsershot\Browsershot;

class ReportsController extends Controller
{
    private function resolveVehicleClaim($claimId): ?Claim
    {
        return Claim::find($claimId);
    }

    private function syncVehicleMarketReferences(array $payload): void
    {
        $companyName = trim((string) ($payload['manufacturing_company'] ?? ''));
        $modelName = trim((string) ($payload['make_model'] ?? ''));

        if ($companyName === '') {
            return;
        }

        $company = Company::firstOrCreate(['name' => $companyName]);

        if ($modelName === '') {
            return;
        }

        $year = $payload['manufactured_year'] ?? null;
        $normalizedYear = is_numeric($year) && strlen((string) $year) === 4 ? (int) $year : null;

        VehicleModel::firstOrCreate([
            'company_id' => $company->id,
            'name' => $modelName,
            'year' => $normalizedYear,
        ]);
    }


    public function searchPan(Request $request)
    {
        $request->validate(['pan' => 'required|digits:9']);
        $pan = $request->input('pan');

        // Cache PAN results for 1 hour (PAN data rarely changes)
        $cacheKey = 'pan_result_' . $pan;

        $data = \Cache::remember($cacheKey, now()->addHour(), function () use ($pan) {
            return $this->fetchPanFromBrowsershot($pan);
        });

        return response()->json([
            'success' => true,
            'pan'     => $pan,
            'data'    => $data,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    private function fetchPanFromBrowsershot(string $pan): array
    {
        $browsershot = Browsershot::url('https://ird.gov.np/pan-search/');
        // ... your existing browsershot setup ...
        $html = $browsershot->bodyHtml();
        return $this->parsePanResult($html);
    }

    private function fetchCsrfToken(): string
    {
        $res  = \Http::withOptions(['verify' => false])->get('https://ird.gov.np/pan-search/');
        preg_match('/<meta name="csrf-token" content="(.+?)"/', $res->body(), $m);
        return $m[1] ?? '';
    }

    /**
     * Extract content inside <div id="result">
     */
    private function parsePanResult($html)
    {
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);

        // Important: Proper UTF-8 encoding
        $html = mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8');
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        $xpath = new \DOMXPath($dom);

        $result = [
            'panDetails' => [],
            'panRegistrationDetail' => [],
            'businessDetail' => []
        ];

        // PAN Main Details
        $rows = $xpath->query("//div[@id='result']//table[1]//tr");
        foreach ($rows as $row) {
            $th = $xpath->query("th", $row)->item(0);
            $td = $xpath->query("td", $row)->item(0);

            if ($th && $td) {
                $key = trim($th->textContent);
                $value = trim($td->textContent);

                $camelKey = $this->camelCaseKey($key);
                $result['panDetails'][0][$camelKey] = $value;
            }
        }

        // Registration Details
        $regTable = $xpath->query("//div[@id='result']//h5[contains(text(),'Registration')]/following-sibling::table[1]")->item(0);
        if ($regTable) {
            $regRows = $xpath->query("tbody/tr", $regTable);
            foreach ($regRows as $row) {
                $cells = $xpath->query("td", $row);
                if ($cells->length >= 4) {
                    $result['panRegistrationDetail'][] = [
                        'acctType'        => trim($cells->item(0)->textContent),
                        'registrationDate' => trim($cells->item(1)->textContent),
                        'filing_Period'   => trim($cells->item(2)->textContent),
                        'accountStatus'   => trim($cells->item(3)->textContent)
                    ];
                }
            }
        }

        return $result;
    }

    private function camelCaseKey($key)
    {
        $key = str_replace([' ', '(', ')', '.'], '_', strtolower($key));
        $key = preg_replace('/[^a-z0-9_]/', '', $key);
        return lcfirst(str_replace('_', '', ucwords($key, '_')));
    }

    public function getPoliceReport($claimId)
    {
        $report = PoliceReport::where('claim_id', $claimId)->first();

        if (!$report) {
            return response()->json([
                'claim_id' => $claimId,
                'police_station_name' => '',
                'report_no' => '',
                'report_date' => null,
                'police_officer_name' => '',
                'remarks' => '',
            ]);
        }

        return response()->json($report);
    }

    public function claimReportStatus()
    {
        $claims = Claim::with(['client', 'damageType'])
            ->where(function ($q) {
                $q->whereDoesntHave('status', fn($sq) => $sq->where('report_submitted', 1));
            })
            ->latest()
            ->get()
            ->values()
            ->map(function ($claim, $i) {
                $policy = PolicyDetail::where('claim_id', $claim->id)->latest('id')->first();

                return [
                    'sn' => $i + 1,
                    'claim_id' => $claim->id,
                    'client_name' => $claim->client?->c_name,
                    'phone' => $claim->client?->c_phone,
                    'policy_no' => $policy?->policy_no,
                    'vehicle_no' => $policy?->vehicle_number,
                    'damage' => $claim->damageType?->display_name ?? $claim->damageType?->name,
                ];
            });

        return response()->json($claims);
    }

    public function savePoliceReport(Request $request, $claimId)
    {
        $validated = $request->validate([
            'police_station_name' => 'nullable|string|max:255',
            'report_no' => 'nullable|string|max:255',
            'report_date' => 'nullable|date',
            'police_officer_name' => 'nullable|string|max:255',
            'remarks' => 'nullable|string',
        ]);

        $report = PoliceReport::updateOrCreate(
            ['claim_id' => $claimId],
            $validated
        );

        return response()->json([
            'message' => 'Police report saved successfully',
            'data' => $report
        ]);
    }

    public function getIncidentDetails($claimId)
    {
        $details = IncidentDetail::where('claim_id', $claimId)->first();

        if (!$details) {
            return response()->json([
                'claim_id' => $claimId, // client id to claim id
                'date_of_instruction' => null,
                'contact_person' => '',
                'phone_number' => '',
                'date_of_incident' => null,
                'place_of_incident' => '',
                'reason_of_loss' => '',
                'other_reason' => '',
                'survey_place' => '',
                'remarks' => '',
            ]);
        }

        return response()->json($details);
    }

    public function saveIncidentDetails(Request $request, $claimId)
    {
        $validated = $request->validate([
            'date_of_instruction' => 'nullable|date',
            'contact_person' => 'nullable|string|max:255',
            'phone_number' => 'nullable|string|max:255',
            'date_of_incident' => 'nullable|date',
            'place_of_incident' => 'nullable|string|max:255',
            'reason_of_loss' => 'nullable|string|max:255',
            'other_reason' => 'nullable|string|max:255',
            'survey_place' => 'nullable|string|max:255',
            'remarks' => 'nullable|string',
        ]);

        $details = IncidentDetail::updateOrCreate(
            ['claim_id' => $claimId],
            $validated
        );

        return response()->json([
            'message' => 'Incident details saved successfully',
            'data' => $details
        ]);
    }

    public function getExecutiveSummary($claimId)
    {
        $summary = ExecutiveSummary::where('claim_id', $claimId)->first();

        if (!$summary) {
            return response()->json([
                'claim_id' => $claimId,
                'remarks' => '',
            ]);
        }

        return response()->json($summary);
    }

    public function saveExecutiveSummary(Request $request, $claimId)
    {
        $validated = $request->validate([
            'remarks' => 'nullable|string',
        ]);

        $summary = ExecutiveSummary::updateOrCreate(
            ['claim_id' => $claimId],
            $validated
        );

        return response()->json([
            'message' => 'Executive summary saved successfully',
            'data' => $summary,
        ]);
    }

    public function deleteExecutiveSummary($claimId)
    {
        $summary = ExecutiveSummary::where('claim_id', $claimId)->first();

        if (!$summary) {
            return response()->json(['message' => 'Executive summary not found'], 404);
        }

        $summary->delete();

        return response()->json([
            'message' => 'Executive summary deleted successfully',
        ]);
    }

    public function getEnclosure($claimId)
    {
        $enclosure = Enclosure::where('claim_id', $claimId)->first();

        if (!$enclosure) {
            return response()->json([
                'claim_id' => $claimId,
                'final_survey_report' => '',
                'concerned_submitted_documents' => '',
                'photographs' => '',
                'professional_fee_expenses_bill' => '',
                'performance_service_fee_bill' => '',
                'police_report' => '',
                'estimates_of_repair_od' => '',
                'final_bill_of_repair_od' => '',
                'copy_of_bill_book_od' => '',
                'copy_of_license_od' => '',
                'estimates_of_repair_tp' => '',
                'final_bill_of_repair_tp' => '',
                'copy_of_bill_book_tp' => '',
                'copy_of_license_tp' => '',
                'claim_form' => '',
                'drivers_letter' => '',
                'number_of_pictures' => null,
                'remarks' => '',
                'incident_video' => null,
                'incident_video_url' => null,
                'incident_video_original_name' => null,
                'incident_video_file_type' => null,
                'incident_video_file_size' => null,
                'incident_video_uploaded_at' => null,
            ]);
        }

        $data = $enclosure->toArray();

        // Get video from uploaded_documents table
        if ($enclosure->incident_video) {
            $videoDoc = UploadedDocument::find($enclosure->incident_video);
            if ($videoDoc) {
                $data['incident_video_url'] = FileUploadService::getDocumentUrl($videoDoc->file_path);
            } else {
                $data['incident_video_url'] = null;
            }
        } else {
            $data['incident_video_url'] = null;
        }

        return response()->json($data);
    }

    public function saveEnclosure(Request $request, $claimId)
    {
        $claim = Claim::findOrFail($claimId);
        try {
            $validated = $request->validate([
                'final_survey_report' => 'nullable|string|max:255',
                'concerned_submitted_documents' => 'nullable|string|max:255',
                'photographs' => 'nullable|string|max:255',
                'professional_fee_expenses_bill' => 'nullable|string|max:255',
                'performance_service_fee_bill' => 'nullable|string|max:255',
                'police_report' => 'nullable|string|max:255',
                'estimates_of_repair_od' => 'nullable|string|max:255',
                'final_bill_of_repair_od' => 'nullable|string|max:255',
                'copy_of_bill_book_od' => 'nullable|string|max:255',
                'copy_of_license_od' => 'nullable|string|max:255',
                'estimates_of_repair_tp' => 'nullable|string|max:255',
                'final_bill_of_repair_tp' => 'nullable|string|max:255',
                'copy_of_bill_book_tp' => 'nullable|string|max:255',
                'copy_of_license_tp' => 'nullable|string|max:255',
                'claim_form' => 'nullable|string|max:255',
                'drivers_letter' => 'nullable|string|max:255',
                'number_of_pictures' => 'nullable|integer|min:0',
                'remarks' => 'nullable|string',
                'files' => 'nullable|array',
                'files.*' => [
                    'nullable',
                    'file',
                    'max:512000',
                    'mimes:mp4,mov,avi,wmv,webm,ogg,mkv,3gp,m4v,mpeg,mpg,flv'
                ],
                'categories' => 'nullable|array',
                'categories.*' => 'nullable|string',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        }

        $enclosure = Enclosure::where('claim_id', $claimId)->first();

        // Handle video deletion request
        if ($request->input('delete_video')) {
            if ($enclosure?->incident_video) {
                $videoDoc = UploadedDocument::find($enclosure->incident_video);
                if ($videoDoc) {
                    FileUploadService::deleteDocument($videoDoc->file_path);
                    $videoDoc->delete();
                }
            }
            $validated['incident_video'] = null;
            $validated['incident_video_original_name'] = null;
            $validated['incident_video_file_type'] = null;
            $validated['incident_video_file_size'] = null;
            $validated['incident_video_uploaded_at'] = null;
        }
        // Handle video upload - Save to uploaded_documents table like UploadDocument.vue
        elseif ($request->file('files')) {
            $files = $request->file('files');
            if (is_array($files) && count($files) > 0) {
                // Delete old video document if exists
                if ($enclosure?->incident_video) {
                    $oldDoc = UploadedDocument::find($enclosure->incident_video);
                    if ($oldDoc) {
                        FileUploadService::deleteDocument($oldDoc->file_path);
                        $oldDoc->delete();
                    }
                }

                $file = $files[0]; // Get first file
                $category = $request->input('categories.0', 'incident_video');
                $documentType = Str::slug($category, '_');

                // Upload file to storage (same as DocumentController)
                $uploadedPath = FileUploadService::uploadDocument(
                    $file,
                    (int) $claim->id,
                    $documentType
                );


                if ($uploadedPath) {
                    $imageDimensions = FileUploadService::getUploadedImageDimensions($file);

                    // Create record in uploaded_documents table linked by claim_id
                    $document = UploadedDocument::create([
                        'claim_id'      => $claim->id,
                        'category'      => $category,
                        'original_name' => $file->getClientOriginalName(),
                        'file_path'     => $uploadedPath,
                        'file_type'     => $file->getMimeType(),
                        'file_size'     => $file->getSize(),
                        'image_width'   => $imageDimensions['image_width'],
                        'image_height'  => $imageDimensions['image_height'],
                        'uploaded_at'   => now(),
                    ]);


                    // Store document ID in enclosure for reference
                    $validated['incident_video'] = $document->id;
                    $validated['incident_video_original_name'] = $document->original_name;
                    $validated['incident_video_file_type'] = $document->file_type;
                    $validated['incident_video_file_size'] = $document->file_size;
                    $validated['incident_video_uploaded_at'] = $document->uploaded_at;
                }
            }
        }

        unset($validated['files']);
        unset($validated['categories']);

        $enclosure = Enclosure::updateOrCreate(
            ['claim_id' => $claimId],
            $validated
        );


        $data = $enclosure->toArray();

        // Get video URL from uploaded_documents table
        if ($enclosure->incident_video) {
            $videoDoc = UploadedDocument::find($enclosure->incident_video);
            $data['incident_video_url'] = $videoDoc ? FileUploadService::getDocumentUrl($videoDoc->file_path) : null;
        } else {
            $data['incident_video_url'] = null;
        }

        return response()->json([
            'message' => 'Enclosure saved successfully',
            'data' => $data,
        ]);
    }

    public function deleteEnclosure($claimId)
    {
        $enclosure = Enclosure::where('claim_id', $claimId)->first();

        if (!$enclosure) {
            return response()->json(['message' => 'Enclosure not found'], 404);
        }

        // Delete video from uploaded_documents table
        if ($enclosure->incident_video) {
            $videoDoc = UploadedDocument::find($enclosure->incident_video);
            if ($videoDoc) {
                FileUploadService::deleteDocument($videoDoc->file_path);
                $videoDoc->delete();
            }
        }

        $enclosure->delete();

        return response()->json([
            'message' => 'Enclosure deleted successfully',
        ]);
    }

    public function getDriverLicense($claimId, $type = 'OD')
    {
        $type = strtoupper($type);

        if ($type === 'TP') {
            return response()->json(
                DriverLicense::where('claim_id', $claimId)
                    ->where('type', $type)
                    ->orderBy('id')
                    ->get()
            );
        }

        $license = DriverLicense::where('claim_id', $claimId)
            ->where('type', $type)
            ->first();

        if (!$license) {
            return response()->json([
                'claim_id' => $claimId,
                'type' => $type,
                'name' => '',
                'license_no' => '',
                'category' => '',
                'date_of_issue' => null,
                'validity' => null,
                'issued_by' => '',
                'remarks' => '',
            ]);
        }

        return response()->json($license);
    }

    public function saveDriverLicense(Request $request, $claimId, $type = 'OD')
    {
        $type = strtoupper($type);

        if ($type === 'TP') {
            $validated = $request->validate([
                'entries' => 'required|array|min:1',
                'entries.*.id' => 'nullable|integer',
                'entries.*.name' => 'nullable|string|max:255',
                'entries.*.license_no' => 'nullable|string|max:255',
                'entries.*.category' => 'nullable|string|max:255',
                'entries.*.date_of_issue' => 'nullable|date',
                'entries.*.validity' => 'nullable|date',
                'entries.*.issued_by' => 'nullable|string|max:255',
                'entries.*.remarks' => 'nullable|string',
            ]);

            $entries = $validated['entries'] ?? [];
            $fillable = ['name', 'license_no', 'category', 'date_of_issue', 'validity', 'issued_by', 'remarks'];

            $licenses = DB::transaction(function () use ($claimId, $type, $entries, $fillable) {
                $existing = DriverLicense::where('claim_id', $claimId)
                    ->where('type', $type)
                    ->get()
                    ->keyBy('id');

                $persistedIds = [];

                foreach ($entries as $entry) {
                    $entryId = $entry['id'] ?? null;

                    if ($entryId !== null && !$existing->has($entryId)) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'entries' => ['One or more TP driver license entries are invalid.'],
                        ]);
                    }

                    $payload = Arr::only($entry, $fillable);

                    if ($entryId !== null) {
                        $license = $existing->get($entryId);
                        $license->fill($payload);
                        $license->save();
                    } else {
                        $license = DriverLicense::create([
                            'claim_id' => $claimId,
                            'type' => $type,
                            ...$payload,
                        ]);
                    }

                    $persistedIds[] = $license->id;
                }

                DriverLicense::where('claim_id', $claimId)
                    ->where('type', $type)
                    ->whereNotIn('id', $persistedIds)
                    ->delete();

                return DriverLicense::where('claim_id', $claimId)
                    ->where('type', $type)
                    ->orderBy('id')
                    ->get();
            });

            return response()->json([
                'message' => 'Driver licenses saved successfully',
                'data' => $licenses,
            ]);
        }

        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'license_no' => 'nullable|string|max:255',
            'category' => 'nullable|string|max:255',
            'date_of_issue' => 'nullable|date',
            'validity' => 'nullable|date',
            'issued_by' => 'nullable|string|max:255',
            'remarks' => 'nullable|string',
        ]);

        $license = DriverLicense::updateOrCreate(
            ['claim_id' => $claimId, 'type' => $type],
            $validated
        );

        return response()->json([
            'message' => 'Driver license saved successfully',
            'data' => $license
        ]);
    }

    public function getVehicleParticulars($claimId, $type = 'OD')
    {
        $type = strtoupper($type);
        $claim = Claim::find($claimId);
        if (!$claim) return response()->json([]);

        if ($type === 'TP') {
            return response()->json(
                VehicleParticular::where('claim_id', $claim->id)
                    ->where('type', $type)
                    ->orderBy('id')
                    ->get()
            );
        }

        $particulars = VehicleParticular::where('claim_id', $claim->id)
            ->where('type', $type)
            ->first();

        if (!$particulars) {
            return response()->json([
                'claim_id' => $claim->id,
                'type' => $type,
                'vehicle_number' => '',
                'manufactured_year' => '',
                'registered_date' => null,
                'owner_name' => '',
                'ac' => '',
                'manufacturing_company' => '',
                'make_model' => '',
                'chassis_no' => '',
                'engine_no' => '',
                'no_of_cylinders' => '',
                'loading_capacity' => '',
                'horsepower' => '',
                'use' => '',
                'condition' => '',
                'regd_validity' => null,
                'remarks' => '',
            ]);
        }

        return response()->json($particulars);
    }

    public function saveVehicleParticulars(Request $request, $claimId, $type = 'OD')
    {
        $type = strtoupper($type);
        $claim = Claim::find($claimId);

        if (!$claim) {
            return response()->json(['message' => 'Claim not found'], 404);
        }

        if ($type === 'TP') {
            $validated = $request->validate([
                'entries' => 'required|array|min:1',
                'entries.*.id' => 'nullable|integer',
                'entries.*.vehicle_number' => 'nullable|string|max:255',
                'entries.*.manufactured_year' => 'nullable|string|max:255',
                'entries.*.registered_date' => 'nullable|date',
                'entries.*.owner_name' => 'nullable|string|max:255',
                'entries.*.ac' => 'nullable|string|max:255',
                'entries.*.manufacturing_company' => 'nullable|string|max:255',
                'entries.*.make_model' => 'nullable|string|max:255',
                'entries.*.chassis_no' => 'nullable|string|max:255',
                'entries.*.engine_no' => 'nullable|string|max:255',
                'entries.*.no_of_cylinders' => 'nullable|string|max:255',
                'entries.*.loading_capacity' => 'nullable|string|max:255',
                'entries.*.horsepower' => 'nullable|string|max:255',
                'entries.*.use' => 'nullable|string|max:255',
                'entries.*.condition' => 'nullable|string|max:255',
                'entries.*.regd_validity' => 'nullable|date',
                'entries.*.remarks' => 'nullable|string',
            ]);

            $entries = $validated['entries'] ?? [];
            $fillable = [
                'vehicle_number',
                'manufactured_year',
                'registered_date',
                'owner_name',
                'ac',
                'manufacturing_company',
                'make_model',
                'chassis_no',
                'engine_no',
                'no_of_cylinders',
                'loading_capacity',
                'horsepower',
                'use',
                'condition',
                'regd_validity',
                'remarks',
            ];

            $particulars = DB::transaction(function () use ($claimId, $type, $entries, $fillable) {
                $claim = Claim::findOrFail($claimId);
                $existing = VehicleParticular::where('claim_id', $claim->id)
                    ->where('type', $type)
                    ->get()
                    ->keyBy('id');

                $persistedIds = [];

                foreach ($entries as $entry) {
                    $entryId = $entry['id'] ?? null;

                    if ($entryId !== null && !$existing->has($entryId)) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'entries' => ['One or more TP vehicle entries are invalid.'],
                        ]);
                    }

                    $payload = Arr::only($entry, $fillable);

                    $this->syncVehicleMarketReferences($payload);

                    if ($entryId !== null) {
                        $particular = $existing->get($entryId);
                        $particular->fill($payload);
                        $particular->save();
                    } else {
                        $particular = VehicleParticular::create([
                            'claim_id' => $claim->id,
                            'type' => $type,
                            ...$payload,
                        ]);
                    }

                    $persistedIds[] = $particular->id;
                }

                $toDeleteIds = VehicleParticular::where('claim_id', $claim->id)
                    ->where('type', $type)
                    ->whereNotIn('id', $persistedIds)
                    ->pluck('id');

                if ($toDeleteIds->isNotEmpty()) {
                    LossAssessmentItem::whereIn('tp_vehicle_particular_id', $toDeleteIds)->delete();
                    VehicleParticular::whereIn('id', $toDeleteIds)->delete();
                }

                return VehicleParticular::where('claim_id', $claim->id)
                    ->where('type', $type)
                    ->orderBy('id')
                    ->get();
            });

            return response()->json([
                'message' => 'Vehicle particulars saved successfully',
                'data' => $particulars,
            ]);
        }

        $validated = $request->validate([
            'vehicle_number' => 'nullable|string|max:255',
            'manufactured_year' => 'nullable|string|max:255',
            'registered_date' => 'nullable|date',
            'owner_name' => 'nullable|string|max:255',
            'ac' => 'nullable|string|max:255',
            'manufacturing_company' => 'nullable|string|max:255',
            'make_model' => 'nullable|string|max:255',
            'chassis_no' => 'nullable|string|max:255',
            'engine_no' => 'nullable|string|max:255',
            'no_of_cylinders' => 'nullable|string|max:255',
            'loading_capacity' => 'nullable|string|max:255',
            'horsepower' => 'nullable|string|max:255',
            'use' => 'nullable|string|max:255',
            'condition' => 'nullable|string|max:255',
            'regd_validity' => 'nullable|date',
            'remarks' => 'nullable|string',
        ]);

        $this->syncVehicleMarketReferences($validated);

        $particulars = VehicleParticular::updateOrCreate(
            ['claim_id' => $claim->id, 'type' => $type],
            $validated
        );

        return response()->json([
            'message' => 'Vehicle particulars saved successfully',
            'data' => $particulars
        ]);
    }

    public function getPolicyDetails($claimId)
    {
        $policyDetail = PolicyDetail::with('district')->where('claim_id', $claimId)->first();
        $incidentDetail = IncidentDetail::where('claim_id', $claimId)->first();

        if (!$policyDetail) {
            return response()->json([
                'claim_id' => $claimId,
                'district_id' => null,
                'district_name' => '',
                'policy_no' => '',
                'vehicle_number' => '',
                'policy_excess_mandatory_val' => '',
                'policy_excess_optional' => '',
                'risk_covered' => '',
                'period_cover_start' => null,
                'period_cover_end' => null,
                'sum_insured' => null,
                'type_of_policy' => '',
                'date_of_incident' => $incidentDetail?->date_of_incident ?? null,
                'remarks' => '',
            ]);
        }

        return response()->json(array_merge($policyDetail->toArray(), [
            'district_name' => $policyDetail->district?->name ?? '',
            'date_of_incident' => $incidentDetail?->date_of_incident ?? null,
        ]));
    }

    public function savePolicyDetails(Request $request, $claimId)
    {
        $request->merge([
            'district_id' => $request->input('district_id') ?: null,
        ]);

        $validated = $request->validate([
            'district_id' => 'nullable|exists:districts,id',
            'policy_no' => 'nullable|string|max:255',
            'vehicle_number' => 'nullable|string|max:255',
            'policy_excess_mandatory_val' => 'nullable|string|max:255',
            'policy_excess_optional' => 'nullable|string|max:255',
            'risk_covered' => 'nullable|string',
            'period_cover_start' => 'nullable|date',
            'period_cover_end' => 'nullable|date',
            'sum_insured' => 'nullable|string|max:100',
            'type_of_policy' => 'nullable|string|max:255',
            'date_of_incident' => 'nullable|date',
            'remarks' => 'nullable|string',
        ]);

        $policyDetail = PolicyDetail::updateOrCreate(
            ['claim_id' => $claimId],
            $validated
        );

        // Sync date_of_incident to incident_details table
        IncidentDetail::updateOrCreate(
            ['claim_id' => $claimId],
            [
                'date_of_incident' => $validated['date_of_incident'] ?? null,
            ]
        );

        return response()->json([
            'message' => 'Policy details saved successfully',
            'data' => $policyDetail
        ]);
    }

    // ─── Deputation Quotation Functions ─────────────────────────────────────────

    /**
     * Get deputation quotation details for a specific client
     */
    public function getDeputationQuotation($claimId)
    {
        $deputationQuotation = DeputationQuotation::with('entries.workshop')->where('claim_id', $claimId)->first();

        if (!$deputationQuotation) {
            return response()->json([
                'claim_id' => $claimId,
                'deputation_date' => null,
                'document_received_date' => null,
                'report_submission_date' => null,
                'bill_date' => null,
                'total_quotation_amount' => '',
                'total_quotation_amount_od' => '',
                'total_quotation_amount_tp' => '',
                'total_invoiced_amount' => '',
                'total_invoiced_amount_od' => '',
                'total_invoiced_amount_tp' => '',
                'reason_of_delay' => '',
                'remarks' => '',
                'quotations' => [],
                'invoices' => [],
                'workshops' => Workshop::orderBy('name')->get(['id', 'name', 'type']),
            ]);
        }

        return response()->json($this->formatDeputationQuotationResponse($deputationQuotation));
    }

    /**
     * Save deputation quotation details for a specific client
     */
    public function saveDeputationQuotation(Request $request, $claimId)
    {
        $validated = $request->validate([
            'deputation_date' => 'nullable|date',
            'document_received_date' => 'nullable|date',
            'report_submission_date' => 'nullable|date',
            'bill_date' => 'nullable|date',
            'reason_of_delay' => 'nullable|string',
            'remarks' => 'nullable|string',
            'quotations' => 'sometimes|nullable|array',
            'quotations.*.claim_type' => 'sometimes|nullable|in:od,tp,ot',
            'quotations.*.workshop_id' => 'sometimes|nullable|exists:workshops,id',
            'quotations.*.workshop_name' => 'sometimes|nullable|string|max:255',
            'quotations.*.workshop_type' => 'sometimes|nullable|string|max:20',
            'quotations.*.workshop_location' => 'sometimes|nullable|string|max:255',
            'quotations.*.tp_vehicle_particular_id' => 'sometimes|nullable|integer|exists:vehicle_particulars,id',
            'quotations.*.quotation_amount' => 'sometimes|nullable|numeric|min:0',

            'invoices' => 'sometimes|nullable|array',
            'invoices.*.claim_type' => 'sometimes|nullable|in:od,tp,ot',
            'invoices.*.workshop_id' => 'sometimes|nullable|exists:workshops,id',
            'invoices.*.workshop_name' => 'sometimes|nullable|string|max:255',
            'invoices.*.workshop_type' => 'sometimes|nullable|string|max:20',
            'invoices.*.workshop_location' => 'sometimes|nullable|string|max:255',
            'invoices.*.invoice_amount' => 'sometimes|nullable|numeric|min:0',
            'invoices.*.tp_vehicle_particular_id' => 'sometimes|nullable|integer|exists:vehicle_particulars,id',
        ]);
        $resolveWorkshopId = function (array $item): ?int {
            if (!empty($item['workshop_id'])) {
                return (int) $item['workshop_id'];
            }

            if (!empty($item['workshop_name'])) {
                $name = trim((string) $item['workshop_name']);
                $type = $this->normalizeWorkshopType($item['workshop_type'] ?? null);
                $location = trim((string) ($item['workshop_location'] ?? ''));

                $workshop = Workshop::firstOrCreate(
                    ['name' => $name],
                    ['type' => $type, 'location' => $location ?: null]
                );

                if ($location && $workshop->location !== $location) {
                    $workshop->update(['location' => $location]);
                }

                return $workshop->id;
            }

            return null;
        };
        $buildQuotationMatchKey = function (array $item): ?string {
            $name = trim((string) ($item['workshop_name'] ?? ''));

            if ($name === '') {
                return null;
            }

            $claimType = strtolower((string) ($item['claim_type'] ?? 'od'));
            $normalizedClaimType = $claimType === 'tp' || $claimType === 'ot' ? 'tp' : 'od';
            $tpVehicleParticularId = $normalizedClaimType === 'tp'
                ? (string) ($item['tp_vehicle_particular_id'] ?? '')
                : '';

            return strtolower($name) . '|' . $normalizedClaimType . '|' . $tpVehicleParticularId;
        };

        $quotationMatchKeys = collect($validated['quotations'] ?? [])
            ->map($buildQuotationMatchKey)
            ->filter()
            ->values();

        if (filled($validated['invoices'] ?? []) && $quotationMatchKeys->isEmpty()) {
            return response()->json([
                'message' => 'Please add quotation first',
            ], 422);
        }

        $quotationEntries = $this->prepareDeputationEntries($validated['quotations'] ?? [], 'quotation');
        $invoiceEntries = $this->prepareDeputationEntries($validated['invoices'] ?? [], 'invoice');
        $deputationQuotation = DB::transaction(function () use ($claimId, $validated, $quotationEntries, $invoiceEntries) {
            $deputationQuotation = DeputationQuotation::updateOrCreate(
                ['claim_id' => $claimId],
                [
                    'deputation_date' => $validated['deputation_date'] ?? null,
                    'document_received_date' => $validated['document_received_date'] ?? null,
                    'report_submission_date' => $validated['report_submission_date'] ?? null,
                    'bill_date' => $validated['bill_date'] ?? null,
                    'reason_of_delay' => $validated['reason_of_delay'] ?? '',
                    'remarks' => $validated['remarks'] ?? '',
                ]
            );

            $deputationQuotation->entries()->delete();
            $deputationQuotation->entries()->createMany([
                ...$quotationEntries,
                ...$invoiceEntries,
            ]);

            $deputationQuotation->load('entries.workshop');
            $deputationQuotation->syncComputedTotals();

            return $deputationQuotation->fresh(['entries.workshop']);
        });

        return response()->json([
            'message' => 'Deputation quotation saved successfully',
            'data' => $this->formatDeputationQuotationResponse($deputationQuotation),
        ]);
    }

    public function updateWorkshopVatPan(Request $request, $claimId)
    {
        $validated = $request->validate([
            'workshop_name'              => 'required|string|max:255',
            'vat_pan_no'                 => 'required|string|max:20',
            'vat_pan_verified'           => 'required|boolean',
            'pan_api_response'           => 'nullable|array', // Full API response
            'pan_api_response.panDetails'            => 'nullable|array',
            'pan_api_response.businessDetail'        => 'nullable|array',
            'pan_api_response.panRegistrationDetail' => 'nullable|array',
            'pan_api_response.panTaxClearance'       => 'nullable|array',
        ]);

        $workshop = Workshop::where('name', trim($validated['workshop_name']))->firstOrFail();

        // Update workshop with vat_pan_no and verified status
        $workshop->update([
            'vat_pan_no'       => $validated['vat_pan_no'],
            'vat_pan_verified' => $validated['vat_pan_verified'],
        ]);

        // Save full API details to WorkshopDetail
        if (!empty($validated['pan_api_response'])) {
            $panData = $validated['pan_api_response'];

            WorkshopDetail::updateOrCreate(
                ['workshop_id' => $workshop->id, 'pan' => $validated['vat_pan_no']],
                [
                    'name_eng'                   => $panData['panDetails'][0]['nameEng'] ?? null,
                    'name_nep'                   => $panData['panDetails'][0]['nameNep'] ?? null,
                    'address'                    => $panData['panDetails'][0]['address'] ?? null,
                    'ward'                       => $panData['panDetails'][0]['ward'] ?? null,
                    'office'                     => $panData['panDetails'][0]['office'] ?? null,
                    'effective_registration_date' => $panData['panDetails'][0]['effectiveRegistrationDate'] ?? null,
                    'trade_name_eng'             => $panData['businessDetail'][0]['trade_Name_Eng'] ?? null,
                    'trade_name_nep'             => $panData['businessDetail'][0]['trade_Name_Nep'] ?? null,
                    'main_business'              => $panData['businessDetail'][0]['main_Business'] ?? null,
                    'pan_registration_detail'    => $panData['panRegistrationDetail'] ?? [],
                    'pan_tax_clearance'          => $panData['panTaxClearance'] ?? [],
                    'vat_pan_verified'           => $validated['vat_pan_verified'],
                ]
            );
        }

        return response()->json(['message' => 'VAT/PAN and details saved successfully']);
    }



    public function getWorkshopPan($workshopId)
    {
        $workshop = Workshop::find($workshopId);

        if (!$workshop) {
            return response()->json([
                'success' => false,
                'message' => 'Workshop not found',
            ], 404);
        }

        $detail = WorkshopDetail::where('workshop_id', $workshop->id)
            ->latest()
            ->first();

        if (!$detail) {
            return response()->json([
                'success' => false,
                'message' => 'No PAN details found for this workshop',
            ], 404);
        }

        // Return in same format as PAN API response
        return response()->json([
            'success' => true,
            'data' => [
                'panDetails' => [
                    [
                        'pan'                        => $detail->pan,
                        'nameEng'                    => $detail->name_eng,
                        'nameNep'                    => $detail->name_nep,
                        'address'                    => $detail->address,
                        'ward'                       => $detail->ward,
                        'office'                     => $detail->office,
                        'effectiveRegistrationDate'  => $detail->effective_registration_date,
                    ]
                ],
                'businessDetail' => [
                    [
                        'trade_Name_Eng' => $detail->trade_name_eng,
                        'trade_Name_Nep' => $detail->trade_name_nep,
                        'main_Business'  => $detail->main_business,
                    ]
                ],
                'panRegistrationDetail' => $detail->pan_registration_detail ?? [],
                'panTaxClearance'       => $detail->pan_tax_clearance ?? [],
            ]
        ]);
    }
    /**
     * Delete a specific quotation entry
     */
    public function deleteDeputationQuotation(Request $request, $claimId)
    {
        $request->validate([
            'entry_id' => 'required|integer|exists:deputation_quotation_entries,id'
        ]);

        $deputationQuotation = DeputationQuotation::with('entries')->where('claim_id', $claimId)->first();

        if (!$deputationQuotation) {
            return response()->json([
                'message' => 'Deputation quotation not found'
            ], 404);
        }

        $entry = $deputationQuotation->entries()
            ->where('id', $request->integer('entry_id'))
            ->where('entry_type', 'quotation')
            ->first();

        if (!$entry) {
            return response()->json(['message' => 'Quotation not found'], 404);
        }

        $entry->delete();
        $deputationQuotation->load('entries.workshop');
        $deputationQuotation->syncComputedTotals();
        $deputationQuotation->refresh()->load('entries.workshop');

        return response()->json([
            'message' => 'Quotation deleted successfully',
            'data' => $deputationQuotation->quotations
        ]);
    }

    /**
     * Delete a specific invoice entry
     */
    public function deleteDeputationInvoice(Request $request, $claimId)
    {
        $request->validate([
            'entry_id' => 'required|integer|exists:deputation_quotation_entries,id'
        ]);

        $deputationQuotation = DeputationQuotation::with('entries')->where('claim_id', $claimId)->first();

        if (!$deputationQuotation) {
            return response()->json([
                'message' => 'Deputation quotation not found'
            ], 404);
        }

        $entry = $deputationQuotation->entries()
            ->where('id', $request->integer('entry_id'))
            ->where('entry_type', 'invoice')
            ->first();

        if (!$entry) {
            return response()->json(['message' => 'Invoice not found'], 404);
        }

        $entry->delete();
        $deputationQuotation->load('entries.workshop');
        $deputationQuotation->syncComputedTotals();
        $deputationQuotation->refresh()->load('entries.workshop');

        return response()->json([
            'message' => 'Invoice deleted successfully',
            'data' => $deputationQuotation->invoices
        ]);
    }

    private function prepareDeputationEntries(array $items, string $entryType): array
    {
        $amountKey = $entryType === 'quotation' ? 'quotation_amount' : 'invoice_amount';

        return collect($items)
            ->map(function ($item) use ($entryType, $amountKey) {
                $workshopId = $item['workshop_id'] ?? null;

                if (blank($workshopId) && filled($item['workshop_name'] ?? null)) {
                    $name = trim((string) $item['workshop_name']);
                    $type = $this->normalizeWorkshopType($item['workshop_type'] ?? null);
                    $location = trim((string) ($item['workshop_location'] ?? ''));

                    $workshop = Workshop::firstOrCreate(
                        ['name' => $name],
                        ['type' => $type, 'location' => $location ?: null]
                    );

                    if ($location && $workshop->location !== $location) {
                        $workshop->update(['location' => $location]);
                    }

                    $workshopId = $workshop->id;
                }

                if (blank($workshopId)) {
                    return null;
                }

                $claimType = strtolower((string) ($item['claim_type'] ?? 'od'));

                return [
                    'entry_type' => $entryType,
                    'claim_type' => $claimType === 'tp' || $claimType === 'ot' ? 'tp' : 'od',
                    'workshop_id' => (int) $workshopId,
                    'amount' => (float) ($item[$amountKey] ?? 0),
                    'tp_vehicle_particular_id' => $item['tp_vehicle_particular_id'] ?? null,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    private function normalizeWorkshopType(?string $type): string
    {
        return match (strtolower(trim((string) $type))) {
            'authorize', 'authorized' => 'Authorized',
            default => 'Local',
        };
    }

    public function getPerformaInvoice($claimId)
    {
        $claim = Claim::findOrFail($claimId);
        $client = $claim->client()->with(['deputationQuotation.entries.workshop'])->firstOrFail();
        $deputation = $client->deputationQuotation;
        $basis = $this->resolvePerformaBasis($deputation);
        $fee = InsuranceFeeCalculator::details($basis['amount']);
        $policy = PolicyDetail::where('claim_id', $claim->id)->latest('id')->first();
        $incident = IncidentDetail::where('claim_id', $claim->id)->first();
        $surveyVisitPlace = SurveyVisit::where('claim_id', $claim->id)->oldest('id')->value('place_of_survey');
        $invoice = PerformaInvoice::where('claim_id', $claimId)->first();

        if ($invoice && (float) $invoice->fee_payable !== $fee['fee']) {
            $invoice->forceFill(['fee_payable' => $fee['fee']])->saveQuietly();
        }

        return response()->json([
            'invoice_type' => $invoice?->invoice_type ?? 'outstation',
            'report_no' => $invoice?->report_no ?? '',
            'subtotal' => $invoice?->subtotal ?? 0,
            'vat_amount' => $invoice?->vat_amount ?? 0,
            'total' => $invoice?->total ?? 0,
            'fee_payable' => $fee['fee'],
            'fee_slab' => $fee['label'],
            'gross_assessed_amount' => $basis['amount'],
            'client_info' => [
                'insurer' => $claim->insurer,
                'policy_no' => $policy?->policy_no,
                'claim_no' => $claim->claim_no,
                'insured' => $client->c_name,
                'address' => $client->c_address,
                'survey_place' => $surveyVisitPlace ?: $incident?->survey_place,
                'surveyor' => $claim->surveyors->first()?->name ?? $client->surveyor?->name ?? '',
                'surveyor_station' => $claim->surveyors->first()?->surveyor_station ?? '',
            ],
            'items' => $invoice?->items ?? [],
            'remarks' => $invoice?->remarks ?? '',
            'registration_type' => $claim->stamp ? 'vat' : 'pan',
            'selected_workshop' => $basis['workshop_name'],
        ]);
    }

    public function savePerformaInvoice(Request $request, $claimId)
    {
        $validated = $request->validate([
            'invoice_type' => 'nullable|string|max:50',
            'report_no' => 'nullable|string|max:255',
            'subtotal' => 'nullable|numeric|min:0',
            'vat_amount' => 'nullable|numeric|min:0',
            'total' => 'nullable|numeric|min:0',
            'items' => 'nullable|array',
            'remarks' => 'nullable|string',
        ]);

        $claim = Claim::findOrFail($claimId);
        $client = $claim->client()->with(['deputationQuotation.entries.workshop'])->firstOrFail();
        $basis = $this->resolvePerformaBasis($client->deputationQuotation);
        $fee = InsuranceFeeCalculator::details($basis['amount']);
        $invoice = PerformaInvoice::updateOrCreate(
            ['claim_id' => $claimId],
            [
                'invoice_type' => $validated['invoice_type'] ?? null,
                'report_no' => $validated['report_no'] ?? null,
                'subtotal' => $validated['subtotal'] ?? 0,
                'vat_amount' => $validated['vat_amount'] ?? 0,
                'total' => $validated['total'] ?? 0,
                'fee_payable' => $fee['fee'],
                'items' => $validated['items'] ?? [],
                'remarks' => $validated['remarks'] ?? null,
            ]
        );

        return response()->json([
            'message' => 'Performa invoice saved successfully',
            'data' => $invoice,
        ]);
    }

    private function resolvePerformaBasis(?DeputationQuotation $deputation): array
    {
        if (!$deputation) {
            return ['amount' => 0.0, 'workshop_name' => ''];
        }

        $entries = $deputation->relationLoaded('entries') ? $deputation->entries : $deputation->entries()->with('workshop')->get();
        $invoice = $entries->where('entry_type', 'invoice')->sortBy('id')->first();

        if (!$invoice) {
            return ['amount' => 0.0, 'workshop_name' => ''];
        }

        $quotation = $entries->where('entry_type', 'quotation')->first(function ($row) use ($invoice) {
            return (int) $row->workshop_id === (int) $invoice->workshop_id
                && (string) $row->claim_type === (string) $invoice->claim_type;
        }) ?? $entries->where('entry_type', 'quotation')->firstWhere('workshop_id', $invoice->workshop_id);

        $workshopName = $invoice->workshop?->name ?? '';
        $amount = (float) ($quotation?->amount ?? $invoice->amount ?? 0);

        return [
            'amount' => $amount,
            'workshop_name' => $workshopName,
        ];
    }

    private function formatDeputationQuotationResponse(DeputationQuotation $deputationQuotation): array
    {
        return [
            'id' => $deputationQuotation->id,
            'claim_id' => $deputationQuotation->claim_id,
            'deputation_date' => $deputationQuotation->deputation_date?->format('Y-m-d'),
            'document_received_date' => $deputationQuotation->document_received_date?->format('Y-m-d'),
            'report_submission_date' => $deputationQuotation->report_submission_date?->format('Y-m-d'),
            'bill_date' => $deputationQuotation->bill_date?->format('Y-m-d'),
            'total_quotation_amount' => $deputationQuotation->entries->where('entry_type', 'quotation')->sum('amount'),
            'total_quotation_amount_od' => $deputationQuotation->entries->where('entry_type', 'quotation')->where('claim_type', 'od')->sum('amount'),
            'total_quotation_amount_tp' => $deputationQuotation->entries->where('entry_type', 'quotation')->where('claim_type', 'tp')->sum('amount'),
            'total_invoiced_amount' => $deputationQuotation->entries->where('entry_type', 'invoice')->sum('amount'),
            'total_invoiced_amount_od' => $deputationQuotation->entries->where('entry_type', 'invoice')->where('claim_type', 'od')->sum('amount'),
            'total_invoiced_amount_tp' => $deputationQuotation->entries->where('entry_type', 'invoice')->where('claim_type', 'tp')->sum('amount'),
            'reason_of_delay' => $deputationQuotation->reason_of_delay,
            'remarks' => $deputationQuotation->remarks,
            'quotations' => $deputationQuotation->quotations,
            'invoices' => $deputationQuotation->invoices,
            'workshops' => Workshop::orderBy('name')->get(['id', 'name', 'type']),
        ];
    }


    private function buildPerformaInvoiceSummary(Client $client, Claim $claim): array
    {
        $latestSurveyVisit = SurveyVisit::where('claim_id', $claim->id)
            ->latest('date_of_survey')
            ->latest('id')
            ->first();

        $policy = $client->policyDetails;
        $surveyor = $client->surveyor;
        $registrationLabel = strtoupper((string) ($surveyor?->registration_type ?: 'pan'));

        return [
            ['label' => 'Claim No.', 'value' => $claim->claim_no ?: ''],
            ['label' => 'Insured', 'value' => $client->c_name ?: ''],
            ['label' => 'Insurer', 'value' => $claim->insurer ?: ''],
            ['label' => 'Vehicle No.', 'value' => $policy?->vehicle_number ?: ''],
            ['label' => 'Survey Place', 'value' => $latestSurveyVisit?->place_of_survey ?: ''],
            ['label' => 'Survey Date', 'value' => optional($latestSurveyVisit?->date_of_survey)->format('Y-m-d') ?: ''],
            ['label' => 'Surveyor', 'value' => $surveyor?->name ?: ''],
            ['label' => $registrationLabel . ' No.', 'value' => $surveyor?->vat_pan_no ?: ''],
        ];
    }

    // ─── Upload Functions ─────────────────────────────────────────────────────

    public function uploadPolicy(Request $request)
    {
        try {
            $validated = $request->validate([
                'claim_id' => 'required|exists:claims,id',
                'policy_pdf' => 'required|file|mimes:pdf|max:10240',
            ]);

            $claim = Claim::findOrFail($validated['claim_id']);
            // Upload file (use claim id)
            $path = FileUploadService::uploadDocument(
                $request->file('policy_pdf'),
                $claim->id,
                'policy'
            );

            if (!$path) {
                throw new \Exception('Failed to upload policy document.');
            }

            $document = UploadedDocument::create([
                'claim_id'       => $claim->id,
                'category'       => 'policy',
                'original_name'  => $request->file('policy_pdf')->getClientOriginalName(),
                'document_title' => $request->document_title
                    ?: $request->file('policy_pdf')->getClientOriginalName(),
                'file_path'      => $path,
                'file_type'      => $request->file('policy_pdf')->getMimeType(),
                'file_size'      => $request->file('policy_pdf')->getSize(),
                'uploaded_at'    => now(),
            ]);

            $claim->policy_pdf = $path;
            $claim->save();

            return response()->json([
                'success' => true,
                'message' => 'Policy uploaded successfully',
                'path'    => $path,
                'url'     => FileUploadService::getDocumentUrl($path),
                'document' => [
                    'id'          => $document->id,
                    'name'        => $document->document_title,
                    'url'         => FileUploadService::getDocumentUrl($path),
                    'uploaded_at' => $document->uploaded_at,
                ],
            ], 200);
        } catch (ValidationException $e) {

            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $e->errors(), // exact validation errors
            ], 422);
        } catch (\Exception $e) {



            return response()->json([
                'success' => false,
                'message' => $e->getMessage(), // exact backend error
                // remove below in production if sensitive
                'debug' => [
                    'line' => $e->getLine(),
                    'file' => basename($e->getFile()),
                ]
            ], 500);
        }
    }

    public function getPolicies($claim_id)
    {
        $claim = Claim::findOrFail($claim_id);

        $policies = UploadedDocument::where('claim_id', $claim->id)
            ->orderBy('uploaded_at', 'desc')
            ->get()
            ->map(function (UploadedDocument $doc) {
                return [
                    'id' => $doc->id,
                    'name' => $doc->document_title ?: $doc->original_name,
                    'path' => $doc->file_path,
                    'url' => FileUploadService::getDocumentUrl($doc->file_path),
                    'uploaded_at' => $doc->uploaded_at,
                ];
            })
            ->toArray();

        if (empty($policies) && $claim->policy_pdf) {
            $policies[] = [
                'id' => 0,
                'name' => 'Policy Document',
                'path' => $claim->policy_pdf,
                'url' => FileUploadService::getDocumentUrl($claim->policy_pdf),
                'uploaded_at' => $claim->updated_at,
            ];
        }

        return response()->json([
            'success' => true,
            'policies' => $policies
        ]);
    }

    public function deletePolicy($claim_id)
    {
        $claim = Claim::findOrFail($claim_id);

        if ($claim->policy_pdf) {
            FileUploadService::deleteDocument($claim->policy_pdf);
        }

        $claim->policy_pdf = null;
        $claim->save();

        return response()->json([
            'success' => true,
            'message' => 'Policy deleted successfully'
        ]);
    }

    public function getSurveyVisits($claimId)
    {
        $visits = SurveyVisit::where('claim_id', $claimId)
            ->get()
            ->map(function ($visit) {
                $from = $visit->from_time ? Carbon::parse($visit->from_time)->format('h:i A') : '--';
                $to   = $visit->to_time   ? Carbon::parse($visit->to_time)->format('h:i A')   : '--';
                $visit->formatted_date_of_survey = $visit->date_of_survey ? Carbon::parse($visit->date_of_survey)->format('Y-m-d') : '--';
                $visit->visit_time = "$from to $to";
                return $visit;
            });

        return response()->json($visits);
    }

    public function saveSurveyVisit(Request $request, $claimId)
    {
        $validated = $request->validate([
            'id' => 'nullable|exists:survey_visits,id',
            'type' => 'required|string|in:OD,TP',
            'place_of_survey' => 'nullable|string|max:255',
            'date_of_survey' => 'nullable|date',
            'from_time' => 'nullable',
            'to_time' => 'nullable',
            'remarks' => 'nullable|string',
        ]);

        if (isset($validated['id'])) {
            $visit = SurveyVisit::findOrFail($validated['id']);
            $visit->update($validated);
        } else {
            $visit = SurveyVisit::create(array_merge($validated, ['claim_id' => $claimId]));
        }

        return response()->json([
            'message' => 'Survey visit saved successfully',
            'data' => $visit
        ]);
    }

    public function deleteSurveyVisit($visitId)
    {
        $visit = SurveyVisit::findOrFail($visitId);
        $visit->delete();

        return response()->json([
            'message' => 'Survey visit deleted successfully'
        ]);
    }

    public function getLossAssessmentItems(Request $request, $claimId)
    {
        $claim = Claim::findOrFail($claimId);

        $items = LossAssessmentItem::with('tpVehicleParticular:id,vehicle_number')
            ->where('claim_id', $claim->id)
            ->orderByRaw("CASE WHEN type = 'OD' THEN 0 ELSE 1 END")
            ->orderBy('tp_vehicle_particular_id')
            ->orderBy('id')
            ->get();
        return response()->json($items);
    }

    public function saveLossAssessmentItems(Request $request, $claimId)
    {
        $validated = $request->validate([
            'type' => 'required|string|in:OD,TP',
            'items' => 'required|array',
            'items.*.id' => 'nullable|integer',
            'items.*.tp_vehicle_particular_id' => 'nullable|integer|exists:vehicle_particulars,id',
            'items.*.bill_no' => 'nullable|string|max:255',
            'items.*.item_name' => 'nullable|string|max:255',
            'items.*.item_type' => 'nullable|string|max:255',
            'items.*.quantity' => 'nullable|numeric|min:0',
            'items.*.rate' => 'nullable|numeric|min:0',
            'items.*.discount_percentage' => 'nullable|numeric|min:0|max:100',
            'items.*.claimed_amount' => 'nullable|numeric|min:0',
            'items.*.assessed_amount' => 'nullable|numeric|min:0',
            'items.*.depreciation_percentage' => 'nullable|numeric|min:0|max:100',
            'items.*.depreciation_amount' => 'nullable|numeric|min:0',
            'items.*.salvage_percentage' => 'nullable|numeric|min:0|max:100',
            'items.*.salvage_amount' => 'nullable|numeric|min:0',
            'items.*.tax_type' => 'nullable|string|max:20',
            'items.*.tax_amount' => 'nullable|numeric|min:0',
            'items.*.total_amount' => 'nullable|numeric|min:0',
            'quotations.*.quotation_amount' => 'sometimes|nullable|numeric|min:0',
            'invoices.*.invoice_amount' => 'sometimes|nullable|numeric|min:0',
            'items.*.remarks' => 'nullable|string',
        ]);

        $claim = Claim::findOrFail($claimId);
        $type = $validated['type'];
        $savedItems = [];

        foreach ($validated['items'] as $itemData) {
            if (!empty($itemData['item_name']) || !empty($itemData['bill_no'])) {
                $qty = (float) ($itemData['quantity'] ?? 0);
                $rate = (float) ($itemData['rate'] ?? 0);
                $discount = ($type === 'OD') ? (float) ($itemData['discount_percentage'] ?? 0) : 0;
                $tpVehicleParticularId = $type === 'TP' ? ($itemData['tp_vehicle_particular_id'] ?? null) : null;

                // Secure backend calculation of claimed_amount
                $calculatedClaimed = ($qty * $rate) * (1 - $discount / 100);

                $item = null;
                if (!empty($itemData['id'])) {
                    $item = LossAssessmentItem::query()
                        ->where(function ($query) use ($claim) {
                            $query->where('claim_id', $claim->id)
                                ->orWhereNull('claim_id');
                        })
                        ->where('id', $itemData['id'])
                        ->first();
                }

                if (!$item) {
                    $item = new LossAssessmentItem();
                    $item->claim_id = $claim->id;
                    $item->client_id = $claim->client_id;
                }

                $item->type = $type;
                $item->claim_id = $claim->id;
                $item->tp_vehicle_particular_id = $tpVehicleParticularId;
                $item->bill_no = $itemData['bill_no'] ?? '';
                $item->item_name = $itemData['item_name'] ?? '';
                $item->item_type = $itemData['item_type'] ?? '';
                $item->quantity = $qty;
                $item->rate = $rate;
                $item->discount_percentage = $discount;
                $item->claimed_amount = $calculatedClaimed;
                $item->assessed_amount = $itemData['assessed_amount'] ?? 0;
                $item->depreciation_percentage = $itemData['depreciation_percentage'] ?? 0;
                $item->depreciation_amount = $itemData['depreciation_amount'] ?? 0;
                $item->salvage_percentage = $itemData['salvage_percentage'] ?? 0;
                $item->salvage_amount = $itemData['salvage_amount'] ?? 0;
                $item->tax_type = $itemData['tax_type'] ?? 'PAN';
                $item->tax_amount = $itemData['tax_amount'] ?? 0;
                $item->total_amount = $itemData['total_amount'] ?? 0;
                $item->remarks = $itemData['remarks'] ?? null;
                $item->save();
                $savedItems[] = $item;
            }
        }

        $savedIds = collect($savedItems)->pluck('id');
        $loadedItems = LossAssessmentItem::with('tpVehicleParticular:id,vehicle_number')
            ->whereIn('id', $savedIds)
            ->get();

        return response()->json([
            'message' => 'Loss assessment items saved successfully',
            'data' => $loadedItems
        ]);
    }

    public function getStatusReports($claimId)
    {
        // Status reports are keyed by claim_id now
        $reports = StatusReport::where('claim_id', $claimId)->get()->sortByDesc('report_date')->values();
        return response()->json($reports);
    }

    public function getClaimReportStatusDetail($claimId)
    {
        $claim = Claim::with(['client', 'damageType'])->findOrFail($claimId);
        $reports = StatusReport::where('claim_id', $claim->id)
            ->get()
            ->sortByDesc('report_date')
            ->values();
        $policy = PolicyDetail::where('claim_id', $claim->id)->latest('id')->first();

        return response()->json([
            'claim_id' => $claim->id,
            'client_name' => $claim->client?->c_name,
            'phone' => $claim->client?->c_phone,
            'policy_no' => $policy?->policy_no,
            'vehicle_no' => $policy?->vehicle_number,
            'damage' => $claim->damageType?->display_name ?? $claim->damageType?->name,
            'reports' => $reports,
        ]);
    }

    public function saveStatusReport(Request $request, $claimId)
    {
        ini_set('memory_limit', '512M');

        $validated = $request->validate([
            'id' => 'nullable|exists:status_reports,id',
            'title' => 'required|string|max:255',
            'report_date' => 'required|date',
            'remarks' => 'nullable|string',
            'photos' => 'nullable|array',
        ]);

        $claim = Claim::findOrFail($claimId);

        if (isset($validated['id'])) {
            $report = StatusReport::findOrFail($validated['id']);
            $report->update($validated);
        } else {
            $report = StatusReport::create(array_merge($validated, ['claim_id' => $claimId]));

            $currentUserId = auth()->id();
            $users = User::whereHas('roles', fn($q) => $q->whereIn('name', ['admin', 'super_admin']))
                ->where('id', '!=', $currentUserId)
                ->get();
            if ($users->isNotEmpty()) {
                Notification::send(
                    $users,
                    new StatusReportSubmittedNotification(
                        $claim->client,
                        $report,
                        $request->user()?->name ?? ''
                    )
                );
            }
        }

        return response()->json([
            'message' => 'Status report saved successfully',
            'data' => $report
        ]);
    }

    public function deleteStatusReport($reportId)
    {
        $report = StatusReport::findOrFail($reportId);
        $report->delete();

        return response()->json([
            'message' => 'Status report deleted successfully'
        ]);
    }

    public function checkShow($claimId)
    {
        $reportCheck = ReportCheck::where('claim_id', $claimId)->first();

        return response()->json([
            'success' => true,
            'data' => $reportCheck,
        ]);
    }

    public function checkStore(Request $request, $claimId)
    {
        $validated = $request->validate([
            'manual_checks' => 'nullable|array',
            'manual_inputs' => 'nullable|array',
            'automated_snapshot' => 'nullable|array',
        ]);

        $reportCheck = ReportCheck::updateOrCreate(
            ['claim_id' => $claimId],
            [
                'manual_checks' => $validated['manual_checks'] ?? null,
                'manual_inputs' => $validated['manual_inputs'] ?? null,
                'automated_snapshot' => $validated['automated_snapshot'] ?? null,
            ]
        );

        return response()->json([
            'success' => true,
            'data' => $reportCheck,
        ]);
    }

    public function getComments($claimId)
    {
        $comments = Comment::where('claim_id', $claimId)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get();

        // Transform comments to group by section for frontend compatibility
        $groupedComments = [];
        $sections = [
            'subject',
            'policy_details',
            'assessment_summary',
            'enclosures',
            'executive_summary',
            'motor_survey',
            'vehicle_particulars',
            'driver_license',
            'survey',
            'incident_details',
            'survey_description_od',
            'survey_description_tp',
            'survey_description',
            'documents_received',
            'quotation_received',
            'invoice_received',
            'observation',
            'conclusion',
            'professional_fee',
            'annexes',
            'loss_assessment',
            'status'
        ];

        foreach ($comments as $comment) {
            foreach ($sections as $section) {
                if (!empty($comment->$section)) {
                    // Convert snake_case to kebab-case for frontend
                    $sectionKey = str_replace('_', '-', $section);
                    if (!isset($groupedComments[$sectionKey])) {
                        $groupedComments[$sectionKey] = [];
                    }
                    $groupedComments[$sectionKey][] = [
                        'id' => $comment->id,
                        'content' => $comment->$section,
                        'created_at' => $comment->created_at,
                        'updated_at' => $comment->updated_at,
                        'user' => $comment->user,
                        'status' => $comment->status,
                    ];
                }
            }
        }

        return response()->json([
            'success' => true,
            'comments' => $groupedComments
        ]);
    }

    /**
     * Save a new comment for a claim
     */
    public function saveComment(Request $request, $claimId)
    {
        $validated = $request->validate([
            'section_id' => 'required|string|max:255',
            'content' => 'required|string',
        ]);

        // Convert section_id from kebab-case to snake_case for database column
        $sectionId = str_replace('-', '_', $validated['section_id']);
        $userId = $request->user()->id;

        // Find or create comment row for this user and claim
        $comment = Comment::firstOrCreate(
            ['claim_id' => $claimId, 'user_id' => $userId],
            []
        );

        // Update the specific section column
        $comment->$sectionId = $validated['content'];
        $comment->save();

        $comment->load('user');

        // Return in the format expected by frontend
        return response()->json([
            'success' => true,
            'comment' => [
                'id' => $comment->id,
                'content' => $comment->$sectionId,
                'created_at' => $comment->created_at,
                'updated_at' => $comment->updated_at,
                'user' => $comment->user,
            ]
        ]);
    }

    /**
     * Update an existing comment
     */
    public function updateComment(Request $request, $claimId, $commentId)
    {
        $validated = $request->validate([
            'section_id' => 'nullable|string|max:255',
            'content' => 'required|string',
        ]);

        $comment = Comment::where('claim_id', $claimId)
            ->where('id', $commentId)
            ->firstOrFail();

        // Allow super_admin to edit any comment, otherwise only allow the user who created it
        if ($comment->user_id !== $request->user()->id && !$request->user()->hasAnyRole(['super_admin', 'admin'])) {
            return response()->json([
                'success' => false,
                'message' => 'You can only edit your own comments'
            ], 403);
        }

        // If section_id is provided, use it; otherwise, we need to find which column has content
        $sectionId = null;
        if (!empty($validated['section_id'])) {
            $sectionId = str_replace('-', '_', $validated['section_id']);
        } else {
            // Find which section column has content in this comment row
            $sections = [
                'subject',
                'policy_details',
                'assessment_summary',
                'enclosures',
                'executive_summary',
                'motor_survey',
                'vehicle_particulars',
                'driver_license',
                'survey',
                'incident_details',
                'survey_description_od',
                'survey_description_tp',
                'survey_description',
                'documents_received',
                'quotation_received',
                'invoice_received',
                'observation',
                'conclusion',
                'professional_fee',
                'annexes',
                'loss_assessment',
                'status'
            ];
            foreach ($sections as $section) {
                if (!empty($comment->$section)) {
                    $sectionId = $section;
                    break;
                }
            }
        }

        // If we still don't have a section_id, return an error
        if (!$sectionId) {
            return response()->json([
                'success' => false,
                'message' => 'Could not determine which section to update'
            ], 400);
        }

        // Update the specific section column
        $comment->$sectionId = $validated['content'];
        $comment->save();

        $comment->load('user');

        return response()->json([
            'success' => true,
            'comment' => [
                'id' => $comment->id,
                'content' => $comment->$sectionId,
                'created_at' => $comment->created_at,
                'updated_at' => $comment->updated_at,
                'user' => $comment->user,
            ]
        ]);
    }

    /**
     * Delete a comment
     */
    public function deleteComment(Request $request, $claimId, $commentId)
    {
        $validated = $request->validate([
            'section_id' => 'nullable|string|max:255',
        ]);

        $comment = Comment::where('claim_id', $claimId)
            ->where('id', $commentId)
            ->firstOrFail();

        // Allow super_admin to delete any comment, otherwise only allow the user who created it
        if ($comment->user_id !== $request->user()->id && !$request->user()->hasAnyRole(['super_admin', 'admin'])) {
            return response()->json([
                'success' => false,
                'message' => 'You can only delete your own comments'
            ], 403);
        }

        // If section_id is provided, use it; otherwise, find which column has content
        $sectionId = null;
        if (!empty($validated['section_id'])) {
            $sectionId = str_replace('-', '_', $validated['section_id']);
        } else {
            // Find which section column has content in this comment row
            $sections = [
                'subject',
                'policy_details',
                'assessment_summary',
                'enclosures',
                'executive_summary',
                'motor_survey',
                'vehicle_particulars',
                'driver_license',
                'survey',
                'incident_details',
                'survey_description_od',
                'survey_description_tp',
                'survey_description',
                'documents_received',
                'quotation_received',
                'invoice_received',
                'observation',
                'conclusion',
                'professional_fee',
                'annexes'
            ];
            foreach ($sections as $section) {
                if (!empty($comment->$section)) {
                    $sectionId = $section;
                    break;
                }
            }
        }

        // If we still don't have a section_id, return an error
        if (!$sectionId) {
            return response()->json([
                'success' => false,
                'message' => 'Could not determine which section to delete'
            ], 400);
        }

        // Clear the specific section column instead of deleting the entire row
        $comment->$sectionId = null;
        $comment->save();

        return response()->json([
            'success' => true,
            'message' => 'Comment deleted successfully'
        ]);
    }

    /**
     * Update comment status (any user can update status)
     */
    public function updateCommentStatus(Request $request, $claimId, $commentId)
    {
        $validated = $request->validate([
            'status' => 'nullable|string|max:255',
        ]);

        $comment = Comment::where('claim_id', $claimId)
            ->where('id', $commentId)
            ->firstOrFail();

        // Update the status
        $comment->status = $validated['status'];
        $comment->save();

        $comment->load('user');

        return response()->json([
            'success' => true,
            'comment' => [
                'id' => $comment->id,
                'status' => $comment->status,
                'updated_at' => $comment->updated_at,
                'user' => $comment->user,
            ]
        ]);
    }

    public function generate(Request $request)
    {
        $request->validate([
            'html'     => 'required|string',
            'styles'   => 'nullable|string',
            'filename' => 'nullable|string|max:100',
        ]);

        $html     = $request->input('html');
        $styles   = $request->input('styles', '');
        $filename = $request->input('filename', 'report');

        $safeFilename = str_ends_with(strtolower($filename), '.pdf') ? $filename : "{$filename}.pdf";

        $fullHtml = <<<HTML
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="utf-8"/>
        <meta name="viewport" content="width=device-width, initial-scale=1"/>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <style>
            *, *::before, *::after { box-sizing: border-box; }
            html, body {
                margin: 0;
                padding: 0;
                background: white;
                font-family: 'Noto Sans Devanagari', 'Arial Unicode MS', Arial, serif, sans-serif;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            #report-to-print,
            .report-document,
            .report-page,
            .schedule-seven,
            .schedule-page {
                background: white !important;
                border: 0 !important;
                box-shadow: none !important;
            }

            .no-print, button,
            [class*="Comment"], [class*="comment"] {
                display: none !important;
            }

            {$styles}

            .report-page {
                width: 100%;
                padding: 0;
                margin: 0;
            }

            body.print-report-only #report-to-print.report-document {
                display: block !important;
                min-height: 0 !important;
                padding: 0 !important;
                position: static !important;
                top: auto !important;
                left: auto !important;
            }

            body.print-report-only #report-to-print.report-document > .report-page:first-child,
            body.print-report-only #report-to-print.report-document > .report-cover-page:first-child {
                page-break-before: auto !important;
                break-before: auto !important;
                margin-top: 0 !important;
            }

            .report-page:first-child {
                min-height: calc(297mm - 0.5in);
            }

            .page-break-start {
                page-break-before: always;
                break-before: page;
            }

            .page-one {
                page-break-after: always !important;
                break-after: page !important;
            }

            .report-page:not(.report-cover) {
                padding: 0.25in;
            }

            .report-cover-page {
                height: 297mm !important;
                min-height: 297mm !important;
                max-height: 297mm !important;
                overflow: hidden !important;
                page-break-after: always !important;
                break-after: page !important;
                padding: 0 !important;
                margin: 0 !important;

                /* KEY: make it a flex container */
                display: flex !important;
                flex-direction: column !important;
            }
            .report-cover-inner {
                flex: 1 1 auto !important;       /* stretch to fill parent */
                height: 100% !important;
                display: flex !important;
                flex-direction: column !important;
                justify-content: space-between !important;
                padding: 1.5rem !important;      /* uniform padding on all 4 sides */
                margin: 0 !important;
            }
                /* top / mid / bottom groups share the vertical space evenly */
                .cover-top-group,
                .cover-bottom-group {
                    flex-shrink: 0 !important;
                }

                .cover-mid-group {
                    flex: 1 !important;              /* mid group eats the leftover space */
                    display: flex !important;
                    flex-direction: column !important;
                    justify-content: center !important;  /* centers content in the middle zone */
                }

                .page-break-start {
                    page-break-before: always !important;
                    break-before: page !important;
                }

            .table-section { break-inside: avoid; }
            thead { display: table-header-group; break-after: avoid; }
            tr { break-inside: avoid; }
            .keep-together { break-inside: avoid; }
            /* Prevent unwanted breaks between consecutive report-page sections */
                .report-page + .report-page {
                    page-break-before: auto !important;
                    break-before: auto !important;
                }

                /* Keep summary blocks together — never break inside them */
                .table-section {
                    break-inside: avoid !important;
                    page-break-inside: avoid !important;
                }

                /* Prevent break between a heading and its table */
                .table-section > .text-sm.font-semibold {
                    break-after: avoid !important;
                    page-break-after: avoid !important;
                }

                /* Prevent break between summary text and what follows */
                .table-section > p.text-sm {
                    break-after: avoid !important;
                    page-break-after: avoid !important;
                }

                /* Specifically target the OD section ending + TP section starting */
                .report-page {
                    page-break-after: auto !important;
                    break-after: auto !important;
                }

                /* Only the cover should force a page break */
                .report-cover-page {
                    page-break-after: always !important;
                    break-after: page !important;
                }

                .report-cover-page + .page-break-start {
                    page-break-before: auto !important;
                    break-before: auto !important;
                }

                body.print-report-only #report-to-print.report-document {
                    display: block !important;
                    min-height: 0 !important;
                    padding: 0 !important;
                    position: static !important;
                    top: auto !important;
                    left: auto !important;
                }

                body.print-report-only #report-to-print.report-document > .report-page:first-child,
                body.print-report-only #report-to-print.report-document > .report-cover-page:first-child {
                    page-break-before: auto !important;
                    break-before: auto !important;
                    margin-top: 0 !important;
                }

                #report-loss-assessment .table-section,
                #report-loss-assessment .table-section table,
                #report-loss-assessment .table-section tbody {
                    break-inside: auto !important;
                    page-break-inside: auto !important;
                    break-before: auto !important;
                    page-break-before: auto !important;
                    overflow: visible !important;
                }

                #report-loss-assessment .table-section tr {
                    break-inside: avoid !important;
                    page-break-inside: avoid !important;
                }
        </style>
    </head>
    <body class="print-report-only">
        <div id="report-to-print" class="report-document">
            {$html}
        </div>
    </body>
    </html>
    HTML;

        $shot = Browsershot::html($fullHtml);

        if ($nodeBinary = config('browsershot.node_binary')) {
            $shot->setNodeBinary($nodeBinary);
        }
        if ($npmBinary = config('browsershot.npm_binary')) {
            $shot->setNpmBinary($npmBinary);
        }
        if ($chromePath = config('browsershot.chrome_path')) {
            $shot->setChromePath($chromePath);
        }
        if (config('browsershot.no_sandbox')) {
            $shot->noSandbox();
        }

        $pdf = $shot
            ->format('A4')
            ->margins(0, 0, 0, 0)
            ->showBackground()
            ->timeout(60)                    // ✅ Explicit 60s timeout instead of hanging forever
            ->waitUntilDOMContentLoaded()    // ✅ Was: waitUntilNetworkIdle() — that waits for ALL
            //    network traffic to stop, causing 15-30s delays.
            //    DOM content loaded fires as soon as the HTML is parsed.
            ->pdf();

        return response($pdf, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$safeFilename}\"",
            'Content-Length'      => strlen($pdf),
        ]);
    }
}
