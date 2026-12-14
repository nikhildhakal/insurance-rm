<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('user')->after('email');
            $table->string('company_name')->nullable()->after('role');
            $table->string('phone_number')->nullable()->after('company_name');
            $table->string('surveyor_class')->nullable()->after('phone_number');
            $table->string('logo')->nullable()->after('surveyor_class');
            $table->unsignedBigInteger('created_by')->nullable()->after('logo');
            $table->string('phone')->nullable()->after('created_by');
            $table->string('license')->nullable()->after('phone');
            $table->string('vat')->nullable()->after('license');
            $table->string('expertise')->nullable()->after('vat');
            $table->string('class')->nullable()->after('expertise');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role',
                'company_name',
                'phone_number',
                'surveyor_class',
                'logo',
                'created_by',
                'phone',
                'license',
                'vat',
                'expertise',
                'class'
            ]);
        });
    }
};
