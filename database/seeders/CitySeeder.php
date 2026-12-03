<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CitySeeder extends Seeder
{
    public function run(): void
    {
        $cities = [
            [
                'name' => 'Beijing',
                'province' => 'Beijing',
                'center_lat' => 39.9042000,
                'center_lng' => 116.4074000,
            ],
            [
                'name' => 'Shanghai',
                'province' => 'Shanghai',
                'center_lat' => 31.2304000,
                'center_lng' => 121.4737000,
            ],
            [
                'name' => 'Guangzhou',
                'province' => 'Guangdong',
                'center_lat' => 23.1291000,
                'center_lng' => 113.2644000,
            ],
            [
                'name' => 'Shenzhen',
                'province' => 'Guangdong',
                'center_lat' => 22.5431000,
                'center_lng' => 114.0579000,
            ],
            [
                'name' => 'Chengdu',
                'province' => 'Sichuan',
                'center_lat' => 30.5728000,
                'center_lng' => 104.0668000,
            ],
        ];

        foreach ($cities as $city) {
            DB::table('cities')->updateOrInsert(
                ['name' => $city['name']],
                $city
            );
        }
    }
}
