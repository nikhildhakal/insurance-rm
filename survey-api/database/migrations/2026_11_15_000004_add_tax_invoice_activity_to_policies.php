<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            $table->timestamp('tax_invoice_generated_at')->nullable()->after('approved_at');
            $table->timestamp('tax_invoice_viewed_at')->nullable()->after('tax_invoice_generated_at');
            $table->timestamp('tax_invoice_downloaded_at')->nullable()->after('tax_invoice_viewed_at');
        });

        DB::table('policies')
            ->whereNotNull('verified_at')
            ->update(['tax_invoice_generated_at' => DB::raw('COALESCE(approved_at, verified_at)')]);
    }

    public function down(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            $table->dropColumn([
                'tax_invoice_generated_at',
                'tax_invoice_viewed_at',
                'tax_invoice_downloaded_at',
            ]);
        });
    }
};
