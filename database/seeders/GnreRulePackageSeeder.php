<?php

namespace Database\Seeders;

use App\Models\GnreRulePackage;
use Illuminate\Database\Seeder;

class GnreRulePackageSeeder extends Seeder
{
    public function run(): void
    {
        GnreRulePackage::query()->updateOrCreate(
            [
                'company_id' => null,
                'name' => 'mvp-brasil-inicial',
                'version' => '2026.01',
            ],
            [
                'source' => 'seed',
                'checksum' => hash('sha256', 'mvp-brasil-inicial-2026.01'),
                'metadata' => [
                    'description' => 'Pacote inicial de regras para expansao por JSON',
                    'coverage' => ['SP', 'RJ', 'MG', 'PR', 'RS', 'BA', 'PE'],
                ],
                'imported_at' => now(),
            ]
        );
    }
}
