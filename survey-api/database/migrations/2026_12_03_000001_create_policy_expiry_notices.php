<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('policy_expiry_notices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('policy_id')->unique();
            $table->string('subject');
            $table->text('body');
            $table->string('language', 2)->default('en');
            $table->unsignedBigInteger('generated_by')->nullable();
            $table->timestamps();
        });
        Schema::table('policy_expiry_email_logs', function (Blueprint $table) {
            $table->string('attachment_language', 2)->nullable()->after('body');
        });
    }

    public function down(): void
    {
        Schema::table('policy_expiry_email_logs', fn (Blueprint $table) => $table->dropColumn('attachment_language'));
        Schema::dropIfExists('policy_expiry_notices');
    }
};
