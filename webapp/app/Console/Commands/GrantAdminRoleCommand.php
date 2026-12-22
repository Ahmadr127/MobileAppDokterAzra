<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;

class GrantAdminRoleCommand extends Command
{
    protected $signature = 'sso:grant-admin {username : Username akun SSO lokal yang akan diberi role Admin}';

    protected $description = 'Tetapkan role Admin lokal pada akun user asli hasil sinkronisasi SSO.';

    public function handle(): int
    {
        if (!Role::where('name', UserRole::Admin->value)->exists()) {
            $this->error('Role "admin" belum ada di database. Jalankan `php artisan db:seed --class=RolePermissionSeeder` terlebih dahulu.');

            return self::FAILURE;
        }

        $username = trim((string) $this->argument('username'));
        $user = User::where('username', $username)->first();

        if (!$user) {
            $this->error("User dengan username \"{$username}\" tidak ditemukan. Jalankan sso:sync atau login SSO terlebih dahulu.");

            return self::FAILURE;
        }

        $user->assignRole(UserRole::Admin);
        $this->info("Role Admin berhasil diberikan kepada \"{$user->name}\" ({$user->username}).");

        return self::SUCCESS;
    }
}
