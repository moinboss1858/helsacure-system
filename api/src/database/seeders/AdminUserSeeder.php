<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\Admin;

/**
 * AdminUserSeeder creates or updates a default admin account based
 * on environment variables.  The password is hashed and stored in
 * the database.  The email address can be configured via
 * `ADMIN_EMAIL` and the password via `ADMIN_PASSWORD`.  These
 * environment variables are defined in the `.env.api` file.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        Admin::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@helsacure.com')],
            [
                'name' => 'Admin',
                'password' => Hash::make(env('ADMIN_PASSWORD', 'password')),
            ]
        );
    }
}