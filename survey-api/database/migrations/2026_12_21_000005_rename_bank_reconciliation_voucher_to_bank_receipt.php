<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The manual BRV type is now the Bank Receipt Voucher. The row keeps its id and code (BRV),
 * so existing vouchers and their numbers are unchanged.
 */
return new class extends Migration
{
    /** The BRV row is found by its code, which is unique and never changes. */
    private const CODE = 'BRV';

    private const OLD = ['slug' => 'bank-reconciliation-voucher', 'name' => 'Bank Reconciliation Voucher'];

    private const NEW = ['slug' => 'bank-receipt-voucher', 'name' => 'Bank Receipt Voucher'];

    /** Suffix for an older hand-made type that already uses the new name or slug. */
    private const MOVED_ASIDE = ' (old)';

    public function up(): void
    {
        $id = DB::table('transaction_types')->where('code', self::CODE)->value('id');
        if (! $id) {
            return;
        }

        // An older hand-made "Bank Receipt Voucher" type would clash on name and slug; rename it.
        $clashes = DB::table('transaction_types')->where('id', '!=', $id)
            ->where(fn ($q) => $q->where('slug', self::NEW['slug'])->orWhere('name', self::NEW['name']))
            ->get(['id', 'name', 'slug']);
        foreach ($clashes as $clash) {
            DB::table('transaction_types')->where('id', $clash->id)->update([
                'name' => $clash->name.self::MOVED_ASIDE,
                'slug' => $clash->slug.'-old',
                'updated_at' => now(),
            ]);
        }

        $this->rename($id, self::NEW);
    }

    /** Only the BRV row is reverted; a type moved aside keeps its "(old)" name. */
    public function down(): void
    {
        $id = DB::table('transaction_types')->where('code', self::CODE)->value('id');
        if ($id) {
            $this->rename($id, self::OLD);
        }
    }

    private function rename(int $id, array $to): void
    {
        $values = ['slug' => $to['slug'], 'updated_at' => now()];
        // Names are unique; keep the current name if another row already uses the target one.
        if (! DB::table('transaction_types')->where('name', $to['name'])->where('id', '!=', $id)->exists()) {
            $values['name'] = $to['name'];
        }

        DB::table('transaction_types')->where('id', $id)->update($values);
    }
};
