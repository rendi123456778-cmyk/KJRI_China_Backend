<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email'=> 'admin@kjri.test'],
            [
                'name'=>'Admin KJRI',
                'password'=>'password123',
            ]
        );
        $admin->role="admin";
        $admin->save();
    }
}
