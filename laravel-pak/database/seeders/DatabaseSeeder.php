<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            MasterDataSeeder::class,
            DevUserSeeder::class,
            BoundaryIndicatorSeeder::class,
            SpiRealDataSeeder::class,
            SkiMasterDummySeeder::class,
            SkiEvidenceDummySeeder::class,
            PenilaianSkiDummySeeder::class,
            SoftCompMasterSeeder::class,
            HardCompMasterSeeder::class,
        ]);
    }
}
