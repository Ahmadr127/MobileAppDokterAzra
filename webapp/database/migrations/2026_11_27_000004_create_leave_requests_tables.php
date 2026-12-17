<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->string('leave_reason_category', 50);
            $table->text('custom_leave_reason')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('duration_days');
            $table->foreignId('poli_replacement_doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->foreignId('igd_visite_replacement_doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->string('status', 30)->default('pending');
            $table->string('approval_stage', 30)->default('level_1_review');
            $table->foreignId('level_1_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('level_1_approved_at')->nullable();
            $table->foreignId('level_2_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('level_2_approved_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reviewer_note')->nullable();
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamp('reviewed_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['doctor_id', 'status', 'approval_stage'], 'idx_leaves_doctor_status_stage');
            $table->index(['status', 'approval_stage'], 'idx_leaves_status_stage');
        });

        Schema::create('leave_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leave_request_id')->constrained('leave_requests')->cascadeOnDelete();
            $table->string('file_name', 255);
            $table->string('storage_key', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size_bytes');
            $table->timestamp('uploaded_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_attachments');
        Schema::dropIfExists('leave_requests');
    }
};

