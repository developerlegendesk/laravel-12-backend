<?php

namespace Database\Seeders;

use App\Models\Office;
use Illuminate\Database\Seeder;

class OfficeSeeder extends Seeder
{
    public function run(): void
    {
        Office::firstOrCreate(
            ['name' => 'Head Office'],
            [
                'address' => 'Main Business District',
                'latitude' => 24.8607,
                'longitude' => 67.0011,
                'radius_meters' => 200,
                'is_active' => true,
            ]
        );
    }
}
