<?php

use App\Models\Account\AccountType;
use App\Models\User;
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
        Schema::create('account_sub_types', function (Blueprint $table) {
            $table->id();
            
            $table->foreignIdFor(User::class)->constrained();
            $table->foreignIdFor(AccountType::class)->constrained();
            $table->string('code')->unique();
            $table->string('name')->unique();
            $table->softDeletes();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('account_sub_types');
    }
};
