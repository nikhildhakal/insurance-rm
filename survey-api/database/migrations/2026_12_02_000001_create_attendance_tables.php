<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Attendance: clock-in/clock-out sessions and the office IPs allowed to clock in.
 *
 * An employee may have several sessions on one date (one row per clock-in).
 * Each side of a session records where it happened (IP plus browser GPS
 * latitude/longitude) and a selfie taken with the browser camera, stored as a
 * file path on the public disk. Location and photo are nullable here; whether
 * they are required is decided by the request validation (e.g. by the
 * employee's attendance_type).
 *
 * Duration columns hold "HH:MM" strings.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ip_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191);
            $table->string('ip_address', 45)->unique();
            $table->timestamps();
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('attendance_date');

            $table->time('clock_in');
            $table->string('clock_in_ip', 45)->nullable();
            $table->decimal('clock_in_latitude', 10, 7)->nullable();
            $table->decimal('clock_in_longitude', 10, 7)->nullable();
            $table->string('clock_in_photo')->nullable();

            $table->time('clock_out')->nullable();
            $table->string('clock_out_ip', 45)->nullable();
            $table->decimal('clock_out_latitude', 10, 7)->nullable();
            $table->decimal('clock_out_longitude', 10, 7)->nullable();
            $table->string('clock_out_photo')->nullable();

            // True while the session is open (clocked in, not yet clocked out).
            $table->boolean('clock_in_out')->default(true);
            $table->string('time_late', 10)->default('00:00');
            $table->string('early_leaving', 10)->default('00:00');
            $table->string('overtime', 10)->default('00:00');
            $table->string('total_work', 10)->default('00:00');
            $table->string('total_rest', 10)->default('00:00');
            $table->string('attendance_status', 20)->default('present');
            $table->timestamps();

            $table->index(['employee_id', 'attendance_date']);
            $table->index('attendance_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('ip_settings');
    }
};
