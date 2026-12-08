<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_workflows', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->unsignedInteger('min_duration_days')->nullable();
            $table->unsignedInteger('max_duration_days')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['is_active', 'is_default'], 'idx_workflows_active_default');
        });

        Schema::create('approval_workflow_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')->constrained('approval_workflows')->cascadeOnDelete();
            $table->unsignedSmallInteger('step_order');
            $table->string('name', 100);
            $table->foreignId('role_id')->constrained('roles')->restrictOnDelete();
            $table->boolean('is_required')->default(true);
            $table->timestamps();

            $table->unique(['workflow_id', 'step_order'], 'uq_workflow_steps_order');
        });

        Schema::table('leave_requests', function (Blueprint $table) {
            $table->dropIndex('idx_leaves_doctor_status_stage');
            $table->dropIndex('idx_leaves_status_stage');
            $table->dropForeign(['level_1_approved_by']);
            $table->dropForeign(['level_2_approved_by']);
            $table->dropColumn([
                'approval_stage',
                'level_1_approved_by',
                'level_1_approved_at',
                'level_2_approved_by',
                'level_2_approved_at',
            ]);

            $table->foreignId('workflow_id')
                ->nullable()
                ->after('igd_visite_replacement_doctor_id')
                ->constrained('approval_workflows')
                ->nullOnDelete();
            $table->unsignedSmallInteger('current_step_order')
                ->nullable()
                ->after('status');

            $table->index(['doctor_id', 'status'], 'idx_leaves_doctor_status');
            $table->index(['status', 'current_step_order'], 'idx_leaves_status_step');
        });

        Schema::create('leave_request_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leave_request_id')->constrained('leave_requests')->cascadeOnDelete();
            $table->foreignId('workflow_step_id')->nullable()->constrained('approval_workflow_steps')->nullOnDelete();
            $table->unsignedSmallInteger('step_order');
            $table->string('step_name', 100);
            $table->foreignId('role_id')->constrained('roles')->restrictOnDelete();
            $table->string('status', 20)->default('pending'); // pending, approved, rejected, skipped
            $table->foreignId('acted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('acted_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['leave_request_id', 'step_order'], 'uq_leave_approvals_step');
            $table->index(['role_id', 'status'], 'idx_leave_approvals_role_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_request_approvals');

        Schema::table('leave_requests', function (Blueprint $table) {
            $table->dropIndex('idx_leaves_doctor_status');
            $table->dropIndex('idx_leaves_status_step');
            $table->dropForeign(['workflow_id']);
            $table->dropColumn(['workflow_id', 'current_step_order']);

            $table->string('approval_stage', 30)->default('level_1_review')->after('status');
            $table->foreignId('level_1_approved_by')->nullable()->after('approval_stage')->constrained('users')->nullOnDelete();
            $table->timestamp('level_1_approved_at')->nullable()->after('level_1_approved_by');
            $table->foreignId('level_2_approved_by')->nullable()->after('level_1_approved_at')->constrained('users')->nullOnDelete();
            $table->timestamp('level_2_approved_at')->nullable()->after('level_2_approved_by');

            $table->index(['doctor_id', 'status', 'approval_stage'], 'idx_leaves_doctor_status_stage');
            $table->index(['status', 'approval_stage'], 'idx_leaves_status_stage');
        });

        Schema::dropIfExists('approval_workflow_steps');
        Schema::dropIfExists('approval_workflows');
    }
};
