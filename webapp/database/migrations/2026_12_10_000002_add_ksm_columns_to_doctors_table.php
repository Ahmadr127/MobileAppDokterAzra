<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctors', function (Blueprint $table) {
            $table->string('ksm_name', 120)->nullable()->after('specialty')->index();
            $table->boolean('is_ksm_chair')->default(false)->after('ksm_name');
        });
    }

    public function down(): void
    {
        Schema::table('doctors', function (Blueprint $table) {
            $table->dropIndex(['ksm_name']);
            $table->dropColumn(['ksm_name', 'is_ksm_chair']);
        });
    }
};
