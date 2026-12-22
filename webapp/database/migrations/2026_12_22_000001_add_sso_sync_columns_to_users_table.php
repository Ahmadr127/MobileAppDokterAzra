<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'sso_id')) {
                $table->unsignedBigInteger('sso_id')->nullable()->unique()->after('id');
            }
            if (!Schema::hasColumn('users', 'sso_sync_version')) {
                $table->unsignedBigInteger('sso_sync_version')->nullable()->after('sso_id');
            }
            if (!Schema::hasColumn('users', 'sso_synced_at')) {
                $table->timestamp('sso_synced_at')->nullable()->after('sso_sync_version');
            }
            if (!Schema::hasColumn('users', 'organization_unit_code')) {
                $table->string('organization_unit_code', 50)->nullable()->after('sso_synced_at');
            }
            if (!Schema::hasColumn('users', 'nik')) {
                $table->string('nik', 32)->nullable()->unique()->after('name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['sso_id', 'nik'] as $uniqueCol) {
                if (Schema::hasColumn('users', $uniqueCol)) {
                    $table->dropUnique([$uniqueCol]);
                }
            }

            $dropCols = array_values(array_filter(
                ['sso_id', 'sso_sync_version', 'sso_synced_at', 'organization_unit_code', 'nik'],
                fn (string $col) => Schema::hasColumn('users', $col)
            ));

            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
