<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('registration_status')->default('approved')->after('role');
            $table->string('branch_code')->nullable()->after('company_name');
            $table->string('location')->nullable()->after('branch_code');
            $table->string('address')->nullable()->after('location');
            $table->string('designation')->nullable()->after('address');
            $table->timestamp('approved_at')->nullable()->after('email_verified_at');
            $table->foreignId('approved_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
        });

        DB::table('users')->whereNull('registration_status')->update(['registration_status' => 'approved']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn([
                'approved_at',
                'designation',
                'address',
                'location',
                'branch_code',
                'registration_status',
            ]);
        });
    }
};
