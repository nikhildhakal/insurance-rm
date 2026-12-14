<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\PolicyExpiryNotification;
use App\Services\PolicyExpiryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendPolicyExpiryNotices extends Command
{
    protected $signature = 'policy:send-expiry-notices {--dry-run : List what would be sent without sending}';

    protected $description = 'Notify the policy branch and super admins about expiring policies';

    public function handle(PolicyExpiryService $expiry): int
    {
        $rules = DB::table('policy_expiry_notification_rules')->where('enabled', true)->orderBy('days_before')->get();
        if ($rules->isEmpty()) {
            $this->info('No enabled notice rules.');

            return self::SUCCESS;
        }

        $due = array_values(array_filter(
            $expiry->rows(['from' => now()->toDateString(), 'to' => now()->addDays((int) $rules->max('days_before'))->toDateString()]),
            fn ($row) => $row->days_left >= 0,
        ));
        $superAdmins = $this->usersWithRole('super_admin')->get();
        $sent = 0;

        foreach (array_chunk($due, 100) as $chunk) {
            $logged = DB::table('policy_expiry_notification_logs')->whereIn('policy_id', array_column($chunk, 'id'))->get()
                ->groupBy('policy_id');
            $pending = [];
            foreach ($chunk as $row) {
                $done = ($logged[$row->id] ?? collect())->pluck('rule_id')->all();
                // Smallest window first: after missed runs only the most urgent rule is sent.
                $open = $rules->filter(fn ($rule) => $row->days_left <= $rule->days_before)->values();
                $rule = $open->first();
                if ($rule && !in_array($rule->id, $done)) {
                    $pending[$row->id] = [$row, $rule, $open->slice(1)->reject(fn ($other) => in_array($other->id, $done))];
                }
            }
            if (!$pending) {
                continue;
            }
            $details = collect($expiry->present(array_column($pending, 0)))->keyBy('id');

            foreach ($pending as $id => [$row, $rule, $skipped]) {
                $detail = $details[$id];
                $replace = [
                    '{client}' => $detail['insured_name'] ?? 'Client',
                    '{policy_no}' => $detail['policy_number'],
                    '{expiry_date}' => $detail['expiry_date'],
                    '{days}' => (string) $row->days_left,
                    '{branch}' => $detail['branch'] ?? '',
                ];
                // The branch_office users of the policy branch, plus the one who created it.
                $recipients = $this->usersWithRole('branch_office')
                    ->where(fn ($q) => $q->where('id', $row->created_by)
                        ->when($row->branch_id, fn ($q, $branch) => $q->orWhere('branch_id', $branch)))
                    ->get()->concat($superAdmins)->unique('id')->values();
                if ($this->option('dry-run')) {
                    $this->line("{$detail['policy_number']} ({$row->days_left} days, rule {$rule->days_before}) -> {$recipients->count()} user(s)");
                    continue;
                }
                if ($recipients->isEmpty()) {
                    continue;
                }
                DB::transaction(function () use ($id, $rule, $skipped, $recipients, $replace) {
                    // The unique (policy, rule) log is written first so concurrent runs cannot send twice.
                    $log = ['policy_id' => $id, 'created_at' => now()];
                    if (!DB::table('policy_expiry_notification_logs')->insertOrIgnore($log + [
                        'rule_id' => $rule->id, 'status' => 'sent', 'recipients' => $recipients->count(),
                    ])) {
                        return;
                    }
                    foreach ($skipped as $other) {
                        DB::table('policy_expiry_notification_logs')->insertOrIgnore($log + ['rule_id' => $other->id, 'status' => 'skipped']);
                    }
                    $notification = new PolicyExpiryNotification($id, strtr($rule->title, $replace), strtr($rule->message, $replace));
                    $recipients->each->notify($notification);
                });
                $sent++;
            }
        }
        $this->info($this->option('dry-run') ? 'Dry run: nothing sent.' : "Sent notices for {$sent} policies.");

        return self::SUCCESS;
    }

    private function usersWithRole(string $role)
    {
        return User::query()->whereHas('roles', fn ($q) => $q->where('name', $role))
            ->where(fn ($q) => $q->where('disabled', false)->orWhereNull('disabled'));
    }
}
