<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('lookup_values', function (Blueprint $table) {
            $table->string('code', 30)->nullable()->after('value_en');
        });
        foreach ([
            'policy_type_code' => [['Fresh Policy', '01'], ['Renewal Policy', '02'], ['Endorsement', '03']],
            'document_type_code' => [['Draft Policy', 'DRAFT'], ['Debit Note', 'DRNOTE'], ['Tax Invoice', 'TI'], ['Credit Note', 'CN'], ['Premium Collection', 'PPR'], ['Deposit Collection', 'DCR']],
        ] as $typeCode => $values) {
            $typeId = DB::table('lookup_types')->where('code', $typeCode)->value('id');
            if (!$typeId) {
                $typeId = DB::table('lookup_types')->insertGetId(['code' => $typeCode, 'label' => ucwords(str_replace('_', ' ', $typeCode)), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
            foreach ($values as $index => [$label, $valueCode]) {
                DB::table('lookup_values')->updateOrInsert(
                    ['lookup_type_id' => $typeId, 'value_en' => $label],
                    ['code' => $valueCode, 'sort_order' => $index + 1, 'is_active' => true, 'updated_at' => now(), 'created_at' => now()],
                );
            }
        }
        Schema::table('numbering_settings', function (Blueprint $table) {
            $table->json('codes')->nullable()->after('components');
        });
        Schema::table('policies', function (Blueprint $table) {
            $table->dropUnique('policies_policy_number_unique');
            $table->string('document_no')->nullable()->unique()->after('policy_number');
            $table->foreignId('parent_policy_id')->nullable()->after('client_id')->constrained('policies')->nullOnDelete();
        });
        foreach (DB::table('numbering_settings')->get() as $setting) {
            $components = json_decode($setting->components, true) ?: [];
            if ($setting->type === 'policy') {
                if (!in_array('client_id', $components, true)) array_unshift($components, 'client_id');
                if (!in_array('policy_type_code', $components, true)) {
                    $index = array_search('sequence', $components, true);
                    array_splice($components, $index === false ? count($components) : $index, 0, ['policy_type_code']);
                }
            } else {
                if (!in_array('document_type_code', $components, true)) array_unshift($components, 'document_type_code');
                if (!in_array('client_id', $components, true)) array_splice($components, 1, 0, ['client_id']);
            }
            DB::table('numbering_settings')->where('id', $setting->id)->update(['components' => json_encode(array_values(array_unique($components))), 'codes' => json_encode([])]);
        }
        Schema::create('policy_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('policy_id')->nullable()->constrained('policies')->nullOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('policy_number')->nullable()->index();
            $table->string('document_no')->unique();
            $table->string('document_type')->default('draft');
            $table->string('policy_type')->default('fresh_policy');
            $table->string('endorsement_type')->nullable();
            $table->json('document_data')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        foreach (DB::table('policies')->whereNull('document_no')->get() as $policy) {
            $documentNo = 'DRAFT/' . $policy->id;
            DB::table('policies')->where('id', $policy->id)->update(['document_no' => $documentNo]);
            DB::table('policy_documents')->insert([
                'policy_id' => $policy->id,
                'client_id' => $policy->client_id,
                'policy_number' => $policy->policy_number,
                'document_no' => $documentNo,
                'document_type' => $policy->document_type ?: 'draft',
                'policy_type' => $policy->policy_type ?: 'fresh_policy',
                'endorsement_type' => $policy->endorsement_type,
                'document_data' => $policy->policy_data,
                'created_by' => $policy->created_by,
                'created_at' => $policy->created_at ?: now(),
                'updated_at' => $policy->updated_at ?: now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('policy_documents');
        Schema::table('policies', function (Blueprint $table) {
            $table->dropForeign(['parent_policy_id']);
            $table->dropColumn(['document_no', 'parent_policy_id']);
        });
        Schema::table('numbering_settings', fn (Blueprint $table) => $table->dropColumn('codes'));
        Schema::table('lookup_values', fn (Blueprint $table) => $table->dropColumn('code'));
    }
};
