<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** slug => [name, code]. Copied from TransactionType::TYPES so this migration never changes. */
    private const TYPES = [
        'premium-voucher' => ['Premium Voucher', 'PR'],
        'receipt-voucher' => ['Receipt Voucher', 'RV'],
        'claim-voucher' => ['Claim Voucher', 'CR'],
        'reinsurance-voucher' => ['Reinsurance Voucher', 'RI'],
        'journal-voucher' => ['Journal Voucher', 'JV'],
        'payment-voucher' => ['Payment Voucher', 'PV'],
        'bank-reconciliation-voucher' => ['Bank Reconciliation Voucher', 'BRV'],
    ];

    public function up(): void
    {
        Schema::table('transaction_types', function (Blueprint $table) {
            // System rows have no creator.
            $table->unsignedBigInteger('user_id')->nullable()->change();
            // Voucher number prefix, e.g. PR-20261129-0001.
            $table->string('code', 10)->nullable()->unique()->after('slug');
        });

        $now = now();

        foreach (self::TYPES as $slug => [$name, $code]) {
            $values = ['slug' => $slug, 'code' => $code, 'deleted_at' => null, 'updated_at' => $now];

            // Adopt an existing row with this slug or name (users may have created it by hand).
            $existing = DB::table('transaction_types')->where('slug', $slug)->value('id')
                ?? DB::table('transaction_types')->where('name', $name)->value('id');

            if ($existing) {
                DB::table('transaction_types')->where('id', $existing)->update($values);
                continue;
            }

            DB::table('transaction_types')->insert($values + [
                'user_id' => null,
                'name' => $name,
                'created_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        $slugs = array_keys(self::TYPES);
        $used = DB::table('transaction_entries')
            ->join('transaction_types', 'transaction_types.id', '=', 'transaction_entries.transaction_type_id')
            ->whereIn('transaction_types.slug', $slugs)
            ->exists();

        if (! $used) {
            DB::table('transaction_types')->whereIn('slug', $slugs)->whereNull('user_id')->delete();
        }

        Schema::table('transaction_types', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
        // user_id stays nullable: system rows may still be in use.
    }
};
