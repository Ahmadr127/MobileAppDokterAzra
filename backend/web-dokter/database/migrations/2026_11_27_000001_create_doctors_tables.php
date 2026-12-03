<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('doctor_code', 30)->unique();
            $table->string('full_name', 150);
            $table->string('specialty', 100);
            $table->unsignedInteger('annual_leave_quota')->default(12);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('doctor_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->unique()->constrained('doctors')->cascadeOnDelete();
            $table->boolean('notifications_enabled')->default(true);
            $table->string('font_scale', 20)->default('normal');
            $table->unsignedInteger('reminder_lead_minutes')->default(30);
            $table->boolean('hide_jasmed_amount')->default(false);
            $table->boolean('reminder_sound_enabled')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_settings');
        Schema::dropIfExists('doctors');
    }
};

