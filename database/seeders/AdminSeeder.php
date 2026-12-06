<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = config('wni.admin.email');
        $password = config('wni.admin.password');

        if (! $email || ! $password) {
            if (app()->environment('production')) {
                throw new RuntimeException('KJRI_ADMIN_EMAIL dan KJRI_ADMIN_PASSWORD wajib diatur di produksi.');
            }

            $email = 'admin@kjri.test';
            $password = 'password123';
        }

        $admin = User::firstOrNew(['email' => $email]);
        $admin->name = $admin->name ?: 'Admin KJRI';
        if (! $admin->exists) {
            $admin->password = $password;
        }
        $admin->role = 'admin';
        $admin->save();
    }
}
