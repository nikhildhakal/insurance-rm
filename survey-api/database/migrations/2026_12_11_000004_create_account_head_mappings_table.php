<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_head_mappings', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_type', 30);   // premium (PR), collection (RV); claim/reinsurance later
            $table->string('component', 50);      // premium, third_party, vat, agency_commission, party, agent, ...
            $table->foreignId('department_id')->nullable()   // null = applies to every class
                ->constrained('departments')->cascadeOnDelete();
            $table->foreignId('chart_of_account_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->string('side', 6);            // debit | credit
            $table->string('party_role', 20)->nullable(); // client | agent: tag the posted line with this party
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // NULL department rows are not covered by this key on MariaDB; enforced in app.
            $table->unique(['voucher_type', 'component', 'department_id'], 'account_head_mapping_scope_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_head_mappings');
    }
};
