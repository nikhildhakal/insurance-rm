<?php

namespace App\Services;

use App\Models\Policy;
use App\Services\Rollup\PolicyRollupService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One row per policy: the approved fresh/renewal document plus its endorsements.
 * Shared by the expiry page and the notification command.
 */
class PolicyExpiryService
{
    public const STATUSES = [
        'active' => 'Active',
        'expiring_soon' => 'Expiring Soon',
        'expired' => 'Expired',
        'renewal_in_progress' => 'Renewal in Progress',
        'renewed' => 'Renewed',
        'cancelled' => 'Cancelled',
    ];

    public function __construct(private PolicyRollupService $rollup)
    {
    }

    public function maxNoticeDays(): int
    {
        if (!Schema::hasTable('policy_expiry_notification_rules')) {
            return 30;
        }

        return (int) (DB::table('policy_expiry_notification_rules')->where('enabled', true)->max('days_before') ?? 30);
    }

    /**
     * Base documents matching the filters, each with ->status_key and ->days_left, sorted.
     * Status depends on the whole chain, so it is applied here rather than in SQL.
     * ponytail: loads every matching base row; move status to a stored column past ~50k policies.
     *
     * @return object[]
     */
    public function rows(array $filters = []): array
    {
        $query = DB::table('policies as p')
            ->whereNull('p.deleted_at')
            ->whereNotNull('p.verified_at')
            ->whereNotNull('p.policy_period_to')
            ->whereNotNull('p.policy_number')->where('p.policy_number', '!=', '')
            ->where(fn ($q) => $q->whereIn('p.policy_type', [Policy::POLICY_TYPE_FRESH, Policy::POLICY_TYPE_RENEWAL])
                ->orWhereNull('p.policy_type'))
            ->select(['p.id', 'p.branch_id', 'p.created_by', 'p.policy_number', 'p.document_no', 'p.policy_period_to']);

        foreach (['department_id', 'product_id', 'branch_id', 'fiscal_year_id'] as $column) {
            if (!empty($filters[$column])) {
                $query->where("p.$column", $filters[$column]);
            }
        }
        if (!empty($filters['expiry_month'])) {
            $query->whereMonth('p.policy_period_to', (int) $filters['expiry_month']);
        }
        if (!empty($filters['from'])) {
            $query->whereDate('p.policy_period_to', '>=', $filters['from']);
        }
        if (!empty($filters['to'])) {
            $query->whereDate('p.policy_period_to', '<=', $filters['to']);
        }
        // Fewer than N days remaining; already expired policies are included.
        if (!empty($filters['days_below'])) {
            $query->whereDate('p.policy_period_to', '<', Carbon::today()->addDays((int) $filters['days_below'])->toDateString());
        }
        // Officer and agent live in the saved form data (users.id), as number or string.
        foreach (['field_officer_id' => 'development_officer', 'agent_id' => 'agency'] as $filter => $key) {
            if (!empty($filters[$filter])) {
                $id = (int) $filters[$filter];
                $query->where(fn ($q) => $q->where("p.policy_data->$key", $id)->orWhere("p.policy_data->$key", (string) $id));
            }
        }
        if (!empty($filters['ids'])) {
            $query->whereIn('p.id', $filters['ids']);
        }

        $sort = ($filters['sort'] ?? '') === 'document_no' ? 'p.document_no' : 'p.policy_period_to';
        $rows = $query->orderBy($sort)->orderBy('p.id')->get()->all();

        $tree = $this->tree();
        $soon = $this->maxNoticeDays();
        $today = Carbon::today();
        $wanted = $filters['status'] ?? null;
        $result = [];
        foreach ($rows as $row) {
            $row->days_left = (int) $today->diffInDays(Carbon::parse($row->policy_period_to)->startOfDay(), false);
            $row->status_key = $this->status((int) $row->id, $tree, $row->days_left, $soon);
            $matches = match ($wanted) {
                'all' => true,
                null, '' => !in_array($row->status_key, ['renewed', 'cancelled'], true),
                default => $row->status_key === $wanted,
            };
            if ($matches) {
                $result[] = $row;
            }
        }

        return $result;
    }

    /** @return array{nodes: array<int, object>, children: array<int, int[]>} */
    private function tree(): array
    {
        $nodes = [];
        $children = [];
        $rows = DB::table('policies')->whereNull('deleted_at')
            ->get(['id', 'parent_policy_id', 'policy_type', 'verified_at', 'credit_note_generated_at', 'status']);
        foreach ($rows as $row) {
            $nodes[$row->id] = $row;
            if ($row->parent_policy_id) {
                $children[$row->parent_policy_id][] = $row->id;
            }
        }

        return compact('nodes', 'children');
    }

    private function status(int $baseId, array $tree, int $daysLeft, int $soon): string
    {
        $cancelled = (bool) $tree['nodes'][$baseId]->credit_note_generated_at;
        $renewed = false;
        $renewing = false;
        $queue = [$baseId];
        $seen = [$baseId => true];
        while ($queue) {
            foreach ($tree['children'][array_pop($queue)] ?? [] as $childId) {
                if (isset($seen[$childId])) {
                    continue;
                }
                $seen[$childId] = true;
                $child = $tree['nodes'][$childId];
                if ($child->policy_type === Policy::POLICY_TYPE_RENEWAL) {
                    // A renewal starts a new chain; a rejected one does not count.
                    $renewed = $renewed || $child->verified_at;
                    $renewing = $renewing || (!$child->verified_at && (int) $child->status !== 2);
                    continue;
                }
                $cancelled = $cancelled || $child->credit_note_generated_at
                    || ($child->policy_type === 'cancellation_policy' && $child->verified_at);
                $queue[] = $childId;
            }
        }

        return match (true) {
            (bool) $cancelled => 'cancelled',
            (bool) $renewed => 'renewed',
            $renewing => 'renewal_in_progress',
            $daysLeft < 0 => 'expired',
            $daysLeft <= $soon => 'expiring_soon',
            default => 'active',
        };
    }

    /** Full table columns for the rows of one page. */
    public function present(array $rows): array
    {
        if (!$rows) {
            return [];
        }
        $bases = DB::table('policies')->whereIn('id', array_map(fn ($row) => $row->id, $rows))->get()->keyBy('id');
        $chains = [];
        foreach ($rows as $row) {
            $chain = $this->rollup->chain($bases[$row->id]);
            // Client details follow the newest approved document that holds them (e.g. ownership transfer).
            $transfer = DB::table('policies')->whereNull('deleted_at')->whereNotNull('verified_at')
                ->where('policy_number', $row->policy_number)->where('policy_type', Policy::POLICY_TYPE_OWNERSHIP_TRANSFER)
                ->orderByDesc('id')->first();
            $chains[$row->id] = $chain + ['latest' => $transfer ?? $chain['base']];
        }

        $data = [];
        $clientIds = [];
        $userIds = [];
        foreach ($chains as $id => $chain) {
            $data[$id] = json_decode($chain['latest']->policy_data ?: '{}', true) ?: [];
            array_push($clientIds, $chain['latest']->client_id, $data[$id]['care_of'] ?? null, $data[$id]['bank_finance_client_id'] ?? null);
            $userIds[] = $data[$id]['development_officer'] ?? null;
        }
        $ids = fn (array $values) => array_values(array_unique(array_filter($values, 'is_numeric')));
        $clients = DB::table('clients')->whereIn('id', $ids($clientIds))->get(['id', 'c_name', 'c_phone', 'email'])->keyBy('id');
        $kyc = DB::table('client_kyc_details')->whereIn('client_id', $ids($clientIds))
            ->get(['client_id', 'name_en', 'mobile_number', 'phone_no', 'email_id', 'gender_id'])->keyBy('client_id');
        $genders = DB::table('lookup_values')->whereIn('id', $kyc->pluck('gender_id')->filter())->pluck('value_en', 'id');
        $users = DB::table('users')->whereIn('id', $ids($userIds))->pluck('name', 'id');
        $lookup = fn (string $table, string $column, string $key) => DB::table($table)
            ->whereIn('id', $ids(array_map(fn ($chain) => $chain['latest']->{$key}, $chains)))->pluck($column, 'id');
        $branches = $lookup('branches', 'branch_name_english', 'branch_id');
        $departments = $lookup('departments', 'name', 'department_id');
        $products = $lookup('products', 'product_name', 'product_id');
        $productCodes = $lookup('products', 'product_code', 'product_id');
        $fiscalYears = $lookup('fiscal_years', 'fiscal_year', 'fiscal_year_id');
        $noticeSent = Schema::hasTable('policy_expiry_email_logs')
            ? DB::table('policy_expiry_email_logs')->whereIn('policy_id', array_keys($chains))->pluck('policy_id')->flip()
            : collect();
        $noticeGenerated = Schema::hasTable('policy_expiry_notices')
            ? DB::table('policy_expiry_notices')->whereIn('policy_id', array_keys($chains))->pluck('policy_id')->flip()
            : collect();
        $pendingRenewals = DB::table('policies')
            ->whereIn('parent_policy_id', array_keys($chains))
            ->whereNull('deleted_at')
            ->where('policy_type', Policy::POLICY_TYPE_RENEWAL)
            ->whereNull('verified_at')
            ->where('status', '!=', 2)
            ->orderByDesc('id')
            ->get(['id', 'parent_policy_id', 'document_no'])
            ->groupBy('parent_policy_id');

        return array_map(function ($row) use ($noticeGenerated, $pendingRenewals, $chains, $data, $clients, $kyc, $genders, $users, $branches, $departments, $products, $productCodes, $fiscalYears, $noticeSent) {
            $chain = $chains[$row->id];
            $base = $chain['base'];
            $latest = $chain['latest'];
            $form = $data[$row->id];
            $motor = Policy::typeOfCoverageFrom($form);
            $vehicle = $form['vehicle_registration_no'] ?? null;
            $client = $clients[$latest->client_id] ?? null;
            $detail = $kyc[$latest->client_id] ?? null;
            $careOf = is_numeric($form['care_of'] ?? null) ? ($clients[$form['care_of']]->c_name ?? null) : ($form['care_of'] ?? null);
            $amounts = $this->amounts($chain);
            $newest = $chain['changes'] ? end($chain['changes']) : $latest;
            $pendingRenewal = $pendingRenewals->get($row->id)?->first();

            return [
                'id' => $row->id,
                'client_id' => $latest->client_id,
                'product_code' => $productCodes[$latest->product_id] ?? null,
                'branch' => $branches[$latest->branch_id] ?? null,
                'fiscal_year' => $fiscalYears[$base->fiscal_year_id] ?? null,
                'policy_number' => $base->policy_number,
                'document_no' => ($newest->id > $latest->id ? $newest : $latest)->document_no,
                'department' => $departments[$latest->department_id] ?? null,
                'class' => $products[$latest->product_id] ?? null,
                'issued_date' => $this->date($base->issue_date_ad ?? null) ?? $this->date($base->approved_at ?? $base->verified_at),
                'effective_date' => $this->date($base->policy_period_from),
                'expiry_date' => $this->date($base->policy_period_to),
                'remaining_days' => $row->days_left,
                'insured_name' => $client?->c_name ?: $detail?->name_en,
                'insured_contact' => $detail?->mobile_number ?: $detail?->phone_no ?: $client?->c_phone,
                'email' => $detail?->email_id ?: ($client->email ?? null),
                'gender' => $genders[$detail->gender_id ?? 0] ?? null,
                'bank_name' => ($form['bank_finance'] ?? null)
                    ?: (is_numeric($form['bank_finance_client_id'] ?? null) ? ($clients[$form['bank_finance_client_id']]->c_name ?? null) : null),
                'care_of_name' => $careOf ? trim($careOf . (!empty($form['care_of_branch_name']) ? " ({$form['care_of_branch_name']})" : '')) : null,
                'field_officer' => is_numeric($form['development_officer'] ?? null) ? ($users[$form['development_officer']] ?? null) : null,
                'vehicle_no' => is_array($vehicle) ? ($vehicle['display'] ?? null) : $vehicle,
                'motor_cover_type' => $motor ?? ($base->type_of_coverage ?? null),
                'status' => $row->status_key,
                'status_label' => self::STATUSES[$row->status_key],
                'notice_sent' => $noticeSent->has($row->id),
                'notice_generated' => $noticeGenerated->has($row->id),
                'renewal_policy_id' => $pendingRenewal?->id,
                'renewal_document_no' => $pendingRenewal?->document_no,
            ] + $amounts;
        }, $rows);
    }

    /**
     * Previous = signed sum of the saved documents. Renewal notice = what renewal would carry;
     * for an unpublished class that is the original document, and the row is flagged.
     */
    private function amounts(array $chain): array
    {
        $base = $chain['base'];
        $productId = (int) $base->product_id;
        $analysis = $this->rollup->analysis($productId);
        $published = $this->rollup->published($productId);
        $calculator = $this->rollup->calculator($productId, (int) $base->department_id);
        $baseDocument = PolicyRollupService::document($base);
        $changes = array_map(PolicyRollupService::document(...), $chain['changes']);
        $documents = array_merge([$baseDocument + ['sign' => 1]], $changes);
        $rolled = $published ? $calculator->combine($baseDocument['data'], $baseDocument, $changes)['data'] : $baseDocument['data'];

        $show = $published['show'] ?? array_values(array_map(
            fn ($info) => $info['field_key'],
            array_filter($analysis['fields'], fn ($info) => $info['show_on_expiry']),
        ));
        $previous = [];
        $renewal = [];
        foreach ($show as $key) {
            $label = trim($analysis['fields']["|$key"]['label'] ?? $key);
            $total = array_sum(array_map(fn ($d) => $d['sign'] * abs($calculator->documentValue($d['data'], $key)), $documents));
            $previous[] = ['label' => $label, 'amount' => round($total, 2)];
            $renewal[] = ['label' => $label, 'amount' => round($calculator->documentValue($rolled, $key), 2)];
        }
        if (!$show) {
            $total = array_sum(array_map(fn ($d) => $d['sign'] * abs((float) str_replace(',', '', (string) ($d['data']['sum_insured'] ?? 0))), $documents));
            if ($total != 0) {
                $previous = $renewal = [['label' => 'Sum Insured', 'amount' => round($total, 2)]];
            }
        }

        // Premium before VAT and stamp duty; refunds subtract, nil endorsements are not in the chain.
        $premium = 0.0;
        foreach (array_merge([$base], $chain['changes']) as $policy) {
            $summary = json_decode($policy->policy_summary ?? 'null', true) ?: [];
            $amount = abs((float) ($summary['premium_total']['amount'] ?? 0));
            $premium += $policy->policy_type === Policy::POLICY_TYPE_REFUND ? -$amount : $amount;
        }

        return [
            'previous_sum_insured' => $previous,
            'renewal_sum_insured' => $renewal,
            'sum_insured_differs' => array_column($previous, 'amount') !== array_column($renewal, 'amount'),
            'rules_need_review' => !$published,
            'previous_premium' => round($premium, 2),
            'renewal_premium' => round($premium, 2),
        ];
    }

    private function date(mixed $value): ?string
    {
        return $value ? Carbon::parse($value)->toDateString() : null;
    }
}
