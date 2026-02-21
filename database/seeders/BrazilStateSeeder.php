<?php

namespace Database\Seeders;

use App\Models\BrazilState;
use Illuminate\Database\Seeder;

class BrazilStateSeeder extends Seeder
{
    public function run(): void
    {
        $states = [
            ['code' => 'AC', 'name' => 'Acre', 'ibge_code' => '12', 'region' => 'Norte'],
            ['code' => 'AL', 'name' => 'Alagoas', 'ibge_code' => '27', 'region' => 'Nordeste'],
            ['code' => 'AP', 'name' => 'Amapa', 'ibge_code' => '16', 'region' => 'Norte'],
            ['code' => 'AM', 'name' => 'Amazonas', 'ibge_code' => '13', 'region' => 'Norte'],
            ['code' => 'BA', 'name' => 'Bahia', 'ibge_code' => '29', 'region' => 'Nordeste'],
            ['code' => 'CE', 'name' => 'Ceara', 'ibge_code' => '23', 'region' => 'Nordeste'],
            ['code' => 'DF', 'name' => 'Distrito Federal', 'ibge_code' => '53', 'region' => 'Centro-Oeste'],
            ['code' => 'ES', 'name' => 'Espirito Santo', 'ibge_code' => '32', 'region' => 'Sudeste'],
            ['code' => 'GO', 'name' => 'Goias', 'ibge_code' => '52', 'region' => 'Centro-Oeste'],
            ['code' => 'MA', 'name' => 'Maranhao', 'ibge_code' => '21', 'region' => 'Nordeste'],
            ['code' => 'MT', 'name' => 'Mato Grosso', 'ibge_code' => '51', 'region' => 'Centro-Oeste'],
            ['code' => 'MS', 'name' => 'Mato Grosso do Sul', 'ibge_code' => '50', 'region' => 'Centro-Oeste'],
            ['code' => 'MG', 'name' => 'Minas Gerais', 'ibge_code' => '31', 'region' => 'Sudeste'],
            ['code' => 'PA', 'name' => 'Para', 'ibge_code' => '15', 'region' => 'Norte'],
            ['code' => 'PB', 'name' => 'Paraiba', 'ibge_code' => '25', 'region' => 'Nordeste'],
            ['code' => 'PR', 'name' => 'Parana', 'ibge_code' => '41', 'region' => 'Sul'],
            ['code' => 'PE', 'name' => 'Pernambuco', 'ibge_code' => '26', 'region' => 'Nordeste'],
            ['code' => 'PI', 'name' => 'Piaui', 'ibge_code' => '22', 'region' => 'Nordeste'],
            ['code' => 'RJ', 'name' => 'Rio de Janeiro', 'ibge_code' => '33', 'region' => 'Sudeste'],
            ['code' => 'RN', 'name' => 'Rio Grande do Norte', 'ibge_code' => '24', 'region' => 'Nordeste'],
            ['code' => 'RS', 'name' => 'Rio Grande do Sul', 'ibge_code' => '43', 'region' => 'Sul'],
            ['code' => 'RO', 'name' => 'Rondonia', 'ibge_code' => '11', 'region' => 'Norte'],
            ['code' => 'RR', 'name' => 'Roraima', 'ibge_code' => '14', 'region' => 'Norte'],
            ['code' => 'SC', 'name' => 'Santa Catarina', 'ibge_code' => '42', 'region' => 'Sul'],
            ['code' => 'SP', 'name' => 'Sao Paulo', 'ibge_code' => '35', 'region' => 'Sudeste'],
            ['code' => 'SE', 'name' => 'Sergipe', 'ibge_code' => '28', 'region' => 'Nordeste'],
            ['code' => 'TO', 'name' => 'Tocantins', 'ibge_code' => '17', 'region' => 'Norte'],
        ];

        foreach ($states as $state) {
            BrazilState::query()->updateOrCreate(
                ['code' => $state['code']],
                $state
            );
        }
    }
}
