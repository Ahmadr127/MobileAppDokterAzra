<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->foreignId('poli_replacement_doctor_id')->nullable()->change();
            $table->foreignId('igd_visite_replacement_doctor_id')->nullable()->change();
            $table->foreignId('igd_replacement_doctor_id')
                ->nullable()
                ->after('poli_replacement_doctor_id')
                ->constrained('doctors')
                ->nullOnDelete();
            $table->foreignId('visite_replacement_doctor_id')
                ->nullable()
                ->after('igd_replacement_doctor_id')
                ->constrained('doctors')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('visite_replacement_doctor_id');
            $table->dropConstrainedForeignId('igd_replacement_doctor_id');
        });
    }
};
