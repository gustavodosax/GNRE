<?php

namespace Database\Seeders;

use App\Models\GnreRevenue;
use Illuminate\Database\Seeder;

class GnreRevenueSeeder extends Seeder
{
    public function run(): void
    {
        $revenues = [
            ['code' => '100099', 'name' => 'ICMS Transporte/ST', 'description' => 'Receita generica para transporte e ST'],
            ['code' => '100102', 'name' => 'ICMS Consumidor Final Nao Contribuinte Outra UF por Operacao', 'description' => 'Regra principal BA para NFe/CTe'],
            ['code' => '100110', 'name' => 'Antecipacao', 'description' => 'Receita generica de antecipacao'],
            ['code' => '100120', 'name' => 'ICMS Operacoes Gerais', 'description' => 'Receita generica de operacoes'],
        ];

        foreach ($revenues as $revenue) {
            GnreRevenue::query()->updateOrCreate(
                ['code' => $revenue['code']],
                $revenue + [
                    'default_tipo_valor' => '11',
                    'is_active' => true,
                    'metadata' => [],
                ]
            );
        }
    }
}
