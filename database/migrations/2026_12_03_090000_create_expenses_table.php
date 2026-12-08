<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            // Stored as a plain string so categories can be added later
            // without a new migration (see Expense::CATEGORIES).
            $table->string('category', 30);
            $table->string('description', 150)->nullable();
            // UGX has no cents, but decimal(12,2) matches payments and
            // allowance_entries so sums/reports stay consistent.
            $table->decimal('amount', 12, 2);
            $table->string('payment_method', 20)->default('cash');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('date');
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
