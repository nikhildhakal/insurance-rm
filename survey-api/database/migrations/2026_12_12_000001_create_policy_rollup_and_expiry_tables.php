<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('policy_rollup_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedInteger('version')->default(1);
            $table->string('status', 20)->default('draft'); // draft | published | archived
            $table->unsignedBigInteger('published_by')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['product_id', 'version']);
        });

        Schema::create('policy_rollup_field_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('setting_id');
            $table->string('table_key', 191)->default('');
            $table->string('field_key', 191);
            $table->string('rule', 20); // add_deduct | recalculate | latest | keep
            $table->boolean('show_on_expiry')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->unique(['setting_id', 'table_key', 'field_key'], 'rollup_rule_unique');
        });

        Schema::create('policy_rollup_traces', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('policy_id')->index();
            $table->unsignedInteger('setting_version');
            $table->string('field_key', 191);
            $table->unsignedBigInteger('source_policy_id');
            $table->string('operation', 10); // base | add | deduct
            $table->decimal('amount', 20, 4);
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('policy_expiry_notification_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('days_before')->unique();
            $table->string('title');
            $table->text('message');
            $table->boolean('enabled')->default(true);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('policy_expiry_notification_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('policy_id');
            $table->unsignedBigInteger('rule_id');
            $table->string('status', 10); // sent | skipped
            $table->unsignedInteger('recipients')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->unique(['policy_id', 'rule_id']);
        });

        foreach ([30, 15] as $days) {
            DB::table('policy_expiry_notification_rules')->insert([
                'days_before' => $days,
                'title' => "Policy expiring within {$days} days",
                'message' => '{client}: policy {policy_no} expires on {expiry_date} ({days} days left).',
                'enabled' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        foreach (['policy_expiry_notification_logs', 'policy_expiry_notification_rules', 'policy_rollup_traces',
            'policy_rollup_field_rules', 'policy_rollup_settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
