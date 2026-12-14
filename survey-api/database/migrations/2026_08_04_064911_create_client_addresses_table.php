<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('client_addresses', function (Blueprint $table) {
            $table->id();
            $table->morphs('addressable'); // addressable_id, addressable_type
            $table->string('context')->nullable(); // father, grandfather, spouse, permanent, etc.
            $table->foreignId('province_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->foreignId('district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->foreignId('local_level_id')->nullable()->constrained('municipalities')->nullOnDelete();
            $table->string('ward_no')->nullable();
            $table->string('tole')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_addresses');
    }
};
