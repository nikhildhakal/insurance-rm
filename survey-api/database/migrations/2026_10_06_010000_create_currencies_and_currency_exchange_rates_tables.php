<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('currencies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->timestamps();
        });

        Schema::create('currency_exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('currency_id')->unique()->constrained('currencies')->restrictOnDelete();
            $table->decimal('exchange_rate', 18, 6);
            $table->boolean('is_default')->default(false)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $now = now();
        DB::table('currencies')->insert([
            ['code' => 'NPR', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'INR', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'USD', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $currencyIds = DB::table('currencies')->pluck('id', 'code');
        DB::table('currency_exchange_rates')->insert([
            [
                'currency_id' => $currencyIds['NPR'],
                'exchange_rate' => 1.000,
                'is_default' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'currency_id' => $currencyIds['INR'],
                'exchange_rate' => 1.602,
                'is_default' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'currency_id' => $currencyIds['USD'],
                'exchange_rate' => 154.380,
                'is_default' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('currency_exchange_rates');
        Schema::dropIfExists('currencies');
    }
};
