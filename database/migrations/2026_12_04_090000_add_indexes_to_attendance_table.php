<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Speeds up the monthly overview and per-client daily/weekly/monthly pages.
    public function up(): void
    {
        Schema::table('attendance', function (Blueprint $table) {
            $table->index('attended_at', 'attendance_attended_at_index');
            $table->index(['user_id', 'attended_at'], 'attendance_user_attended_index');
        });
    }

    public function down(): void
    {
        Schema::table('attendance', function (Blueprint $table) {
            $table->dropIndex('attendance_attended_at_index');
            $table->dropIndex('attendance_user_attended_index');
        });
    }
};
