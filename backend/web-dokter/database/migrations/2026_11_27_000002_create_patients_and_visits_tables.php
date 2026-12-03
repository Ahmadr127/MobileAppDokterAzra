<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('medical_record_no', 50)->unique();
            $table->string('full_name', 150);
            $table->unsignedInteger('age_years');
            $table->string('care_type', 50);
            $table->string('location_label', 100);
            $table->text('clinical_note')->nullable();
            $table->timestamps();
        });

        Schema::create('patient_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->date('visit_date');
            $table->timestamp('scheduled_at');
            $table->string('visit_status', 30)->default('belum_visit');
            $table->timestamp('visited_at')->nullable();
            $table->timestamps();

            $table->index(['doctor_id', 'visit_date', 'visit_status'], 'idx_visits_doctor_date_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_visits');
        Schema::dropIfExists('patients');
    }
};

