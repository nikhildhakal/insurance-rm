<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('policy_warranty_template_endorsement_numbers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('policy_warranty_template_id')
                ->constrained('policy_warranty_templates', 'id', 'pwten_template_fk')
                ->cascadeOnDelete();
            $table->foreignId('endorsement_number_id')
                ->constrained('endorsement_numbers', 'id', 'pwten_endorsement_fk')
                ->cascadeOnDelete();
            $table->unique(['policy_warranty_template_id', 'endorsement_number_id'], 'template_endorsement_number_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('policy_warranty_template_endorsement_numbers');
    }
};
