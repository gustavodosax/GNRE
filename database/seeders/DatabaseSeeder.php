<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            BrazilStateSeeder::class,
            GnreScenarioSeeder::class,
            GnreRevenueSeeder::class,
            GnreRulePackageSeeder::class,
            GnreRuleSeeder::class,
        ]);
    }
}
