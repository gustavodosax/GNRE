<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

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

        $company = Company::query()->firstOrCreate(
            ['document' => '12345678000199'],
            [
                'legal_name' => 'Empresa Demo GNRE',
                'trade_name' => 'Demo GNRE',
                'default_uf' => 'SP',
                'is_active' => true,
            ]
        );

        $user = User::query()->firstOrCreate(
            ['email' => 'admin@gnre.local'],
            [
                'name' => 'Admin GNRE',
                'password' => Hash::make('password'),
                'timezone' => 'America/Sao_Paulo',
                'locale' => 'pt_BR',
            ]
        );

        $user->companies()->syncWithoutDetaching([
            $company->id => ['role' => 'admin', 'is_default' => true],
        ]);

        $user->forceFill(['current_company_id' => $company->id])->save();
    }
}
