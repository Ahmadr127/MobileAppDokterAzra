<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jasmed_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->string('period_key', 7);
            $table->date('service_date');
            $table->string('service_type', 100);
            $table->string('patient_label', 150);
            $table->decimal('amount', 14, 2)->default(0);
            $table->string('status', 30)->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('disbursed_at')->nullable();
            $table->timestamp('synced_at')->useCurrent();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['doctor_id', 'period_key', 'status'], 'idx_jasmed_doctor_period');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jasmed_items');
    }
};

