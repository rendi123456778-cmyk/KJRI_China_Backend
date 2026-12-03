<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VisaTypeSeeder extends Seeder
{
    public function run(): void
    {
        $visaTypes = [
            ['name' => 'Visa Pelajar'],
            ['name' => 'Visa Kerja'],
            ['name' => 'Visa Keluarga'],
            ['name' => 'Visa Kunjungan'],
        ];

        foreach ($visaTypes as $visa) {
            DB::table('visa_types')->updateOrInsert(
                ['name' => $visa['name']],
                $visa
            );
        }
    }
}
