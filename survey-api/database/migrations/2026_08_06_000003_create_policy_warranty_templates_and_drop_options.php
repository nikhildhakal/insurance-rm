<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('policy_warranty_templates')) {
            Schema::create('policy_warranty_templates', function (Blueprint $table) {
                $table->id();
                $table->string('field_key')->index();
                $table->string('label');
                $table->text('text');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('policy_mcy_options')) {
            DB::table('policy_mcy_options')
                ->whereIn('field_key', ['general_template', 'warranty_template', 'risk_and_situation'])
                ->orderBy('id')
                ->get()
                ->each(function ($row) {
                    $meta = $row->meta ? json_decode($row->meta, true) : [];
                    DB::table('policy_warranty_templates')->updateOrInsert(
                        ['field_key' => $row->field_key, 'label' => $row->label],
                        [
                            'text' => $meta['text'] ?? $row->label,
                            'created_by' => $row->created_by,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );
                });

            Schema::drop('policy_mcy_options');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('policy_warranty_templates');
    }
};
