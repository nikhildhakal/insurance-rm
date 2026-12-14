<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('department_lookup_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->string('label', 100);
            $table->string('key', 100);
            $table->decimal('value', 20, 6);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['department_id', 'key'], 'department_lookup_scope_key_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('department_lookup_settings');
    }
};
