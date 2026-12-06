<?php

namespace Database\Seeders;

use App\Models\ServiceType;
use Illuminate\Database\Seeder;

class ServiceTypeSeeder extends Seeder
{
    public function run(): void
    {
        ServiceType::firstOrCreate(
            ['name' => 'Wash'],
            ['price_per_kg' => 50.00],
        );

        ServiceType::firstOrCreate(
            ['name' => 'Dry Clean'],
            ['price_per_kg' => 120.00],
        );
    }
}
