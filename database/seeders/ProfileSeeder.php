<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProfileSeeder extends Seeder
{
    public function run(): void
    {
        $cities = DB::table('cities')->pluck('id', 'name');
        $categories = DB::table('categories')->pluck('id', 'name');
        $visaTypes = DB::table('visa_types')->pluck('id', 'name');

        $profiles = [
            [
                'name' => 'Andi Pratama',
                'email' => 'andi@example.com',
                'city' => 'Beijing',
                'category' => 'Mahasiswa',
                'visa' => 'Visa Pelajar',
                'gender' => 'Laki-laki',
                'occupation' => 'Mahasiswa',
                'visa_start_date' => '2026-01-01',
                'visa_end_date' => '2027-01-01',
                'home_lat' => 39.9050000,
                'home_lng' => 116.4080000,
            ],
            [
                'name' => 'Siti Rahma',
                'email' => 'siti@example.com',
                'city' => 'Shanghai',
                'category' => 'Pekerja',
                'visa' => 'Visa Kerja',
                'gender' => 'Perempuan',
                'occupation' => 'Karyawan',
                'visa_start_date' => '2026-03-01',
                'visa_end_date' => '2027-03-01',
                'home_lat' => 31.2310000,
                'home_lng' => 121.4740000,
            ],
            [
                'name' => 'Budi Santoso',
                'email' => 'budi@example.com',
                'city' => 'Guangzhou',
                'category' => 'Keluarga',
                'visa' => 'Visa Keluarga',
                'gender' => 'Laki-laki',
                'occupation' => 'Wiraswasta',
                'visa_start_date' => '2026-02-01',
                'visa_end_date' => '2027-02-01',
                'home_lat' => 23.1300000,
                'home_lng' => 113.2650000,
            ],
        ];

        foreach ($profiles as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => 'password123',
                ]
            );

            $user->profile()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'city_id' => $cities[$data['city']],
                    'category_id' => $categories[$data['category']],
                    'visa_type_id' => $visaTypes[$data['visa']],
                    'gender' => $data['gender'],
                    'occupation' => $data['occupation'],
                    'visa_start_date' => $data['visa_start_date'],
                    'visa_end_date' => $data['visa_end_date'],
                    'home_lat' => $data['home_lat'],
                    'home_lng' => $data['home_lng'],
                ]
            );
        }
    }
}
