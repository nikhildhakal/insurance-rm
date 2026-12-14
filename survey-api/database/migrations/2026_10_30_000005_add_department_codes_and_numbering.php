<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) { $table->string('code', 30)->nullable()->unique()->after('name'); });
        foreach (DB::table('departments')->whereNull('code')->get() as $department) {
            $base = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $department->name), 0, 6)) ?: 'DEP';
            $code = $base; $i = 1;
            while (DB::table('departments')->where('code', $code)->exists()) $code = $base . $i++;
            DB::table('departments')->where('id', $department->id)->update(['code' => $code]);
        }
        Schema::create('numbering_settings', function (Blueprint $table) { $table->id(); $table->string('type')->unique(); $table->json('components'); $table->string('separator', 3)->default('/'); $table->unsignedInteger('sequence_length')->default(6); $table->timestamps(); });
        Schema::create('numbering_sequences', function (Blueprint $table) { $table->id(); $table->string('key')->unique(); $table->unsignedBigInteger('current_value')->default(0); $table->timestamps(); });
    }
    public function down(): void
    {
        Schema::dropIfExists('numbering_sequences'); Schema::dropIfExists('numbering_settings');
        Schema::table('departments', fn (Blueprint $table) => $table->dropUnique(['code'])->dropColumn('code'));
    }
};
