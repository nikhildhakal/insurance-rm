<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bank_accounts') && Schema::hasColumn('bank_accounts', 'bank_id')) {
            Schema::table('bank_accounts', function (Blueprint $table) {
                $table->dropForeign(['bank_id']);
            });
        }

        Schema::dropIfExists('banks');
    }

    public function down(): void
    {
        if (Schema::hasTable('banks')) {
            return;
        }

        Schema::create('banks', function (Blueprint $table) {
            $table->id();
            $table->string('bank_name');
            $table->string('code')->nullable();
            $table->string('bank_name_np')->nullable();
            $table->string('address')->nullable();
            $table->string('address_np')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('type');
            $table->timestamps();
            $table->softDeletes();
        });
    }
};
