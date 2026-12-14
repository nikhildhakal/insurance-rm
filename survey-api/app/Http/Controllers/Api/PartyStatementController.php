<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\FiscalYear;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Party statements: every ledger line tagged to a client (premium receivable, client
 * deposit) or to an agent user (commission payable), one section per ledger head, with an
 * opening balance and a running balance. Balances are debit minus credit: positive (Dr)
 * = the party owes; negative (Cr) = owed to / held for the party.
 */
class PartyStatementController extends Controller
{
    /** Clients that have ledger lines, for the client picker. */
    public function clients(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $clients = Client::query()
            ->select('clients.id', 'clients.c_name', 'clients.code')
            ->whereIn('clients.id', $this->partyLines(Client::class)->select('t.party_id'))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('clients.c_name', 'like', "%{$search}%")
                ->orWhere('clients.code', 'like', "%{$search}%")))
            ->orderBy('clients.c_name')
            ->limit(500)
            ->get()
            ->each->setAppends([]);

        return response()->json($clients);
    }

    /** Agent users that have ledger lines, for the agent picker. */
    public function agents(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $agents = DB::table('users')
            ->select('id', 'name', 'code')
            ->whereIn('id', $this->partyLines(User::class)->select('t.party_id'))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")))
            ->orderBy('name')
            ->limit(500)
            ->get();

        return response()->json($agents);
    }

    public function client(Request $request): JsonResponse
    {
        $data = $request->validate([
            'client_id' => ['required', 'integer'],
            'fiscal_year_id' => ['nullable', 'integer', 'exists:fiscal_years,id'],
        ]);

        $client = Client::withTrashed()->select('id', 'c_name', 'code', 'c_phone', 'c_address')->findOrFail($data['client_id']);
        $client->setAppends([]);

        return response()->json($this->statement(
            Client::class,
            $client->id,
            ['id' => $client->id, 'name' => $client->c_name, 'code' => $client->code],
            $data['fiscal_year_id'] ?? null,
        ));
    }

    public function agent(Request $request): JsonResponse
    {
        $data = $request->validate([
            'agent_id' => ['required', 'integer'],
            'fiscal_year_id' => ['nullable', 'integer', 'exists:fiscal_years,id'],
        ]);

        $agent = DB::table('users')->where('id', $data['agent_id'])->first(['id', 'name', 'code']);
        abort_unless($agent, 404, 'Agent not found.');

        return response()->json($this->statement(
            User::class,
            $agent->id,
            ['id' => $agent->id, 'name' => $agent->name, 'code' => $agent->code],
            $data['fiscal_year_id'] ?? null,
        ));
    }

    private function statement(string $partyType, int $partyId, array $party, ?int $fiscalYearId): array
    {
        $fiscalYear = $fiscalYearId
            ? FiscalYear::query()->find($fiscalYearId, ['id', 'fiscal_year', 'start_date', 'end_date'])
            : null;
        $from = $fiscalYear?->start_date ? substr((string) $fiscalYear->start_date, 0, 10) : null;
        $to = $fiscalYear?->end_date ? substr((string) $fiscalYear->end_date, 0, 10) : null;

        $lines = $this->partyLines($partyType)
            ->where('t.party_id', $partyId)
            ->join('chart_of_accounts as coa', 'coa.id', '=', 't.chart_of_account_id')
            ->leftJoin('transaction_types as tt', 'tt.id', '=', 'te.transaction_type_id')
            ->leftJoin('policies as p', 'p.id', '=', 'te.policy_id')
            ->leftJoin('clients as c', 'c.id', '=', 'te.client_id')
            ->when($to, fn ($q) => $q->where('te.transaction_date', '<=', $to))
            ->orderBy('te.transaction_date')
            ->orderBy('te.id')
            ->orderBy('t.id')
            ->get([
                't.id', 't.chart_of_account_id', 't.general_ledger', 't.debit_amount', 't.credit_amount',
                'te.id as entry_id', 'te.voucher_no', 'te.transaction_date', 'te.description',
                'tt.name as voucher_type', 'tt.code as voucher_code', 'p.policy_number', 'c.c_name as client_name',
                'coa.code as account_code', 'coa.account_name',
            ]);

        $ledgers = $lines->groupBy('chart_of_account_id')->map(function ($rows) use ($from) {
            $first = $rows->first();
            $opening = 0.0;
            $balance = 0.0;
            $entries = [];
            $debit = 0.0;
            $credit = 0.0;

            foreach ($rows as $row) {
                $dr = (float) $row->debit_amount;
                $cr = (float) $row->credit_amount;
                if ($from && $row->transaction_date < $from) {
                    $opening = round($opening + $dr - $cr, 2);
                    $balance = $opening;
                    continue;
                }
                $balance = round($balance + $dr - $cr, 2);
                $debit += $dr;
                $credit += $cr;
                $entries[] = [
                    'id' => $row->id,
                    'entry_id' => $row->entry_id,
                    'date' => $row->transaction_date,
                    'voucher_no' => $row->voucher_no,
                    'voucher_type' => $row->voucher_type,
                    'voucher_code' => $row->voucher_code,
                    'policy_number' => $row->policy_number,
                    'client_name' => $row->client_name,
                    'narration' => $row->general_ledger,
                    'description' => $row->description,
                    'debit' => $dr,
                    'credit' => $cr,
                    'balance' => $balance,
                ];
            }

            return [
                'chart_of_account_id' => $first->chart_of_account_id,
                'account_code' => $first->account_code,
                'account_name' => $first->account_name,
                'opening_balance' => $opening,
                'total_debit' => round($debit, 2),
                'total_credit' => round($credit, 2),
                'closing_balance' => $balance,
                'lines' => $entries,
            ];
        })->sortBy('account_code')->values();

        return [
            'party' => $party,
            'fiscal_year' => $fiscalYear?->only(['id', 'fiscal_year']),
            'from' => $from,
            'to' => $to,
            'ledgers' => $ledgers,
        ];
    }

    /** Lines tagged to a party type on vouchers that aren't deleted. */
    private function partyLines(string $partyType)
    {
        return DB::table('transactions as t')
            ->join('transaction_entries as te', 'te.id', '=', 't.transaction_entry_id')
            ->whereNull('te.deleted_at')
            ->where('t.party_type', $partyType);
    }
}
