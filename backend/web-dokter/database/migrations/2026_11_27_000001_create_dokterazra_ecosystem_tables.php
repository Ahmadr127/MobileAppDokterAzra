<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Alter or re-create users table to match schema
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('email', 150)->unique();
                $table->string('username', 50)->unique();
                $table->string('password', 255);
                $table->string('role', 30);
                $table->rememberToken();
                $table->timestamps();
            });
        } else {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'username')) {
                    $table->string('username', 50)->nullable()->unique();
                }
                if (!Schema::hasColumn('users', 'role')) {
                    $table->string('role', 30)->default('doctor');
                }
            });
        }

        // 2. Doctors Table
        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('doctor_code', 30)->unique();
            $table->string('full_name', 150);
            $table->string('specialty', 100);
            $table->integer('annual_leave_quota')->default(12);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 3. Doctor Settings Table
        Schema::create('doctor_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->unique()->constrained('doctors')->cascadeOnDelete();
            $table->boolean('notifications_enabled')->default(true);
            $table->string('font_scale', 20)->default('normal');
            $table->integer('reminder_lead_minutes')->default(30);
            $table->boolean('hide_jasmed_amount')->default(false);
            $table->boolean('reminder_sound_enabled')->default(true);
            $table->timestamps();
        });

        // 4. Patients Table
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('medical_record_no', 50)->unique();
            $table->string('full_name', 150);
            $table->integer('age_years');
            $table->string('care_type', 50);
            $table->string('location_label', 100);
            $table->text('clinical_note')->nullable();
            $table->timestamps();
        });

        // 5. Patient Visits Table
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

        // 6. Jasmed Items Table
        Schema::create('jasmed_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->string('period_key', 7); // Format: YYYY-MM
            $table->date('service_date');
            $table->string('service_type', 100);
            $table->string('patient_label', 150);
            $table->decimal('amount', 14, 2)->default(0);
            $table->string('status', 30)->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('disbursed_at')->nullable();
            $table->timestamp('synced_at')->useCurrent();
            $table->timestamps();

            $table->index(['doctor_id', 'period_key', 'status'], 'idx_jasmed_doctor_period');
        });

        // 7. Leave Requests Table
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->string('leave_reason_category', 50);
            $table->text('custom_leave_reason')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->integer('duration_days');
            $table->foreignId('poli_replacement_doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->foreignId('igd_visite_replacement_doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->string('status', 30)->default('pending');
            $table->string('approval_stage', 30)->default('level_1_review');
            $table->foreignId('level_1_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('level_1_approved_at')->nullable();
            $table->foreignId('level_2_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('level_2_approved_at')->nullable();
            $table->text('reviewer_note')->nullable();
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['doctor_id', 'status', 'approval_stage'], 'idx_leaves_doctor_status_stage');
        });

        // 8. Leave Attachments Table
        Schema::create('leave_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leave_request_id')->constrained('leave_requests')->cascadeOnDelete();
            $table->string('file_name', 255);
            $table->string('storage_key', 255);
            $table->string('mime_type', 100);
            $table->bigInteger('file_size_bytes');
            $table->timestamp('uploaded_at')->useCurrent();
        });

        // 9. Notifications Table
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
            $table->string('category', 50);
            $table->string('title', 200);
            $table->text('body');
            $table->boolean('is_read')->default(false);
            $table->timestamps();

            $table->index(['doctor_id', 'is_read', 'created_at'], 'idx_notifications_doctor_read');
        });

        // 10. Hospital Announcements Table
        Schema::create('hospital_announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->text('summary');
            $table->string('category', 50);
            $table->timestamp('published_at')->useCurrent();
            $table->timestamps();
        });

        // 11. Audit Logs Table
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 100);
            $table->string('target_type', 100);
            $table->bigInteger('target_id');
            $table->jsonb('old_values')->nullable();
            $table->jsonb('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('hospital_announcements');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('leave_attachments');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('jasmed_items');
        Schema::dropIfExists('patient_visits');
        Schema::dropIfExists('patients');
        Schema::dropIfExists('doctor_settings');
        Schema::dropIfExists('doctors');
        Schema::dropIfExists('users');
    }
};
