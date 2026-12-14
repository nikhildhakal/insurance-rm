<?php

namespace App\Http\Controllers\Api;

use App\Mail\PolicyExpiryNoticeMail;
use App\Http\Controllers\Controller;
use App\Models\Policy;
use App\Services\PolicyExpiryNoticeService;
use App\Services\PolicyExpiryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PolicyExpiryController extends Controller
{
    public function index(Request $request, PolicyExpiryService $expiry)
    {
        $data = $request->validate([
            'department_id' => 'nullable|integer',
            'product_id' => 'nullable|integer',
            'branch_id' => 'nullable|integer',
            'fiscal_year_id' => 'nullable|integer',
            'expiry_month' => 'nullable|integer|between:1,12',
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
            'field_officer_id' => 'nullable|integer',
            'agent_id' => 'nullable|integer',
            'status' => ['nullable', Rule::in(['all', ...array_keys(PolicyExpiryService::STATUSES)])],
            'sort' => ['nullable', Rule::in(['expiry_date', 'document_no'])],
            'days_below' => 'nullable|integer|between:1,3650',
            'policy_id' => 'nullable|integer',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|between:1,1000',
        ]);
        $perPage = (int) ($data['per_page'] ?? 25);
        $page = (int) ($data['page'] ?? 1);
        // Branch users only ever see their own branch.
        $pinned = $request->user()->pinnedBranchId();

        // Opening a notification: show only that policy, ignoring the other filters.
        $filters = empty($data['policy_id']) ? $data : ['status' => 'all', 'ids' => [(int) $data['policy_id']]];
        if ($pinned) {
            $filters['branch_id'] = $pinned;
        }
        $rows = $expiry->rows($filters);
        $total = count($rows);

        return response()->json([
            'data' => $expiry->present(array_slice($rows, ($page - 1) * $perPage, $perPage)),
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'last_page' => max(1, (int) ceil($total / $perPage)),
        ]);
    }

    public function filters(Request $request)
    {
        $pinned = $request->user()->pinnedBranchId();
        $policies = DB::table('policies')->whereNull('deleted_at')->whereNotNull('verified_at')
            ->when($pinned, fn ($q) => $q->where('branch_id', $pinned));
        $people = function (string $key) use ($policies) {
            $ids = (clone $policies)->pluck("policy_data->$key as id")->filter(fn ($id) => is_numeric($id))->unique();

            return DB::table('users')->whereIn('id', $ids->values())->orderBy('name')->get(['id', 'name']);
        };

        return [
            'departments' => DB::table('departments')->orderBy('name')->get(['id', 'name']),
            'products' => DB::table('products')->whereNull('deleted_at')->orderBy('product_name')->get(['id', 'department_id', 'product_name as name']),
            'branches' => DB::table('branches')->where('disabled', false)->when($pinned, fn ($q) => $q->where('id', $pinned))
                ->orderBy('branch_name_english')->get(['id', 'branch_name_english as name']),
            'fiscal_years' => DB::table('fiscal_years')->orderByDesc('fiscal_year')->get(['id', 'fiscal_year as name']),
            'field_officers' => $people('development_officer'),
            'agents' => $people('agency'),
            'statuses' => PolicyExpiryService::STATUSES,
            'pinned_branch_id' => $pinned,
        ];
    }

    public function notice(Request $request, int $id, PolicyExpiryService $expiry, PolicyExpiryNoticeService $documents)
    {
        $detail = $this->detail($request, $id, $expiry);
        $renewalPolicyId = $this->renewalPolicyId($request, $id);
        $saved = DB::table('policy_expiry_notices')->where('policy_id', $id)->first();

        return response()->json($this->payload($id, $detail, $saved, $documents, $request, $renewalPolicyId));
    }

    /** First "Generate Notice": saves the default draft so the row switches to "Edit Notice". */
    public function generateNotice(Request $request, int $id, PolicyExpiryService $expiry, PolicyExpiryNoticeService $documents)
    {
        $detail = $this->detail($request, $id, $expiry);
        if (!DB::table('policy_expiry_notices')->where('policy_id', $id)->exists()) {
            $draft = $this->draft($detail, $request);
            DB::table('policy_expiry_notices')->insert(['policy_id' => $id, 'subject' => $draft['subject'], 'body' => $draft['body'],
                'language' => 'en', 'generated_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        }

        return response()->json($this->payload($id, $detail, DB::table('policy_expiry_notices')->where('policy_id', $id)->first(), $documents, $request), 201);
    }

    public function updateNotice(Request $request, int $id, PolicyExpiryService $expiry)
    {
        $data = $request->validate(['subject' => 'required|string|max:255', 'body' => 'required|string|max:10000', 'language' => ['required', Rule::in(['en', 'ne'])]]);
        $this->detail($request, $id, $expiry);
        abort_unless(DB::table('policy_expiry_notices')->where('policy_id', $id)->exists(), 404, 'Generate the notice first.');
        DB::table('policy_expiry_notices')->where('policy_id', $id)->update($data + ['updated_at' => now()]);

        return response()->json(['saved' => true]);
    }

    public function noticePdf(Request $request, int $id, PolicyExpiryService $expiry, PolicyExpiryNoticeService $documents)
    {
        $language = $request->validate(['language' => ['required', Rule::in(['en', 'ne'])]])['language'];
        $renewalPolicyId = $this->renewalPolicyId($request, $id);

        return response($documents->pdf($this->detail($request, $id, $expiry), $language, $renewalPolicyId), 200, [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="renewal-notice.pdf"',
        ]);
    }

    public function sendNotice(Request $request, int $id, PolicyExpiryService $expiry, PolicyExpiryNoticeService $documents)
    {
        $data = $request->validate([
            'subject' => 'required|string|max:255', 'body' => 'required|string|max:10000',
            'attach' => 'nullable|boolean', 'language' => ['nullable', Rule::in(['en', 'ne'])],
        ]);
        $detail = $this->detail($request, $id, $expiry);
        $renewalPolicyId = $this->renewalPolicyId($request, $id);
        abort_unless(filter_var($detail['email'], FILTER_VALIDATE_EMAIL), 422, 'Client KYC does not contain a valid email address.');
        $language = !empty($data['attach']) ? ($data['language'] ?? 'en') : null;
        $path = null;
        if ($language) {
            $path = 'policy-expiry-notices/' . Str::uuid() . '.pdf';
            Storage::disk('local')->put($path, $documents->pdf($detail, $language, $renewalPolicyId));
        }
        Mail::to($detail['email'])->send(new PolicyExpiryNoticeMail($data['subject'], $data['body'], $path ? Storage::disk('local')->path($path) : null));
        $log = ['policy_id' => $id, 'user_id' => $request->user()->id, 'recipient' => $detail['email'], 'subject' => $data['subject'], 'body' => $data['body'],
            'attachment_language' => $language, 'sent_at' => now(), 'created_at' => now(), 'updated_at' => now()];
        $log['id'] = DB::table('policy_expiry_email_logs')->insertGetId($log);
        DB::table('policy_expiry_notices')->updateOrInsert(['policy_id' => $id], ['subject' => $data['subject'], 'body' => $data['body'],
            'language' => $language ?? 'en', 'generated_by' => $request->user()->id, 'updated_at' => now()]);

        return response()->json(['sent' => $log]);
    }

    private function payload(int $id, array $detail, ?object $saved, PolicyExpiryNoticeService $documents, Request $request, ?int $renewalPolicyId = null): array
    {
        $draft = $this->draft($detail, $request);

        return [
            'notice' => $saved ? ['to' => $draft['to'], 'subject' => $saved->subject, 'body' => $saved->body, 'language' => $saved->language] : $draft + ['language' => 'en'],
            'generated' => (bool) $saved,
            'html' => [
                'en' => $documents->html($detail, 'en', $renewalPolicyId),
                'ne' => $documents->html($detail, 'ne', $renewalPolicyId),
            ],
            'history' => DB::table('policy_expiry_email_logs')->where('policy_id', $id)->latest('sent_at')->get(),
        ];
    }

    private function detail(Request $request, int $id, PolicyExpiryService $expiry): array
    {
        $filters = ['ids' => [$id], 'status' => 'all'];
        if ($pinned = $request->user()->pinnedBranchId()) $filters['branch_id'] = $pinned;
        $rows = $expiry->rows($filters);
        abort_if(!$rows, 404, 'Policy not found.');
        return $expiry->present([$rows[0]])[0];
    }

    private function renewalPolicyId(Request $request, int $id): ?int
    {
        if ($request->input('renewal_policy_id') === null || $request->input('renewal_policy_id') === '') {
            return null;
        }

        $data = $request->validate([
            'renewal_policy_id' => [
                'required',
                'integer',
                Rule::exists('policies', 'id')->where(fn ($query) => $query
                    ->where('parent_policy_id', $id)
                    ->where('policy_type', Policy::POLICY_TYPE_RENEWAL)
                    ->whereNull('deleted_at')),
            ],
        ]);

        return (int) $data['renewal_policy_id'];
    }

    private function draft(array $detail, Request $request): array
    {
        $name = $detail['insured_name'] ?: 'Customer';
        $gender = strtolower((string) ($detail['gender'] ?? ''));
        $salutation = str_contains($gender, 'female') || str_contains($gender, 'woman') ? 'Madam' : (str_contains($gender, 'male') || str_contains($gender, 'man') ? 'Sir' : 'Sir/Madam');
        $days = (int) $detail['remaining_days'];
        $class = $detail['class'] ?: 'insurance';
        $company = config('app.name');
        $subject = "Policy expiry notice - {$detail['policy_number']}";
        $body = "Dear {$salutation} {$name},\n\nYour {$class} policy with {$company} (Policy No: {$detail['policy_number']}) is due to expire in {$days} days, on {$detail['expiry_date']}. We value your continued protection and kindly request that you confirm if you would like to renew it so we can arrange uninterrupted coverage.\n\nIf the policy is not renewed before expiry, cover will end and claims arising after the expiry date may not be registered or admissible under the policy terms. Please contact us at your earliest convenience for assistance.\n\nWith regard,\n{$request->user()->name}\n{$company}";
        return ['to' => $detail['email'] ?? '', 'subject' => $subject, 'body' => $body];
    }

    public function rules()
    {
        return DB::table('policy_expiry_notification_rules')->orderByDesc('days_before')->get();
    }

    public function storeRule(Request $request)
    {
        $id = DB::table('policy_expiry_notification_rules')->insertGetId(
            $this->ruleData($request) + ['created_at' => now()],
        );

        return response()->json(DB::table('policy_expiry_notification_rules')->find($id), 201);
    }

    public function updateRule(Request $request, int $id)
    {
        abort_unless(DB::table('policy_expiry_notification_rules')->where('id', $id)->exists(), 404);
        DB::table('policy_expiry_notification_rules')->where('id', $id)->update($this->ruleData($request, $id));

        return response()->json(DB::table('policy_expiry_notification_rules')->find($id));
    }

    public function destroyRule(int $id)
    {
        DB::table('policy_expiry_notification_rules')->where('id', $id)->delete();

        return response()->json(null, 204);
    }

    private function ruleData(Request $request, ?int $id = null): array
    {
        $data = $request->validate([
            'days_before' => ['required', 'integer', 'between:0,365',
                Rule::unique('policy_expiry_notification_rules', 'days_before')->ignore($id)],
            'title' => 'required|string|max:255',
            'message' => 'required|string|max:1000',
            'enabled' => 'required|boolean',
        ]);

        return $data + ['updated_by' => $request->user()->id, 'updated_at' => now()];
    }
}
