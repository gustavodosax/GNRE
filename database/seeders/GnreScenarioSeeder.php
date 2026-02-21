<?php

namespace Database\Seeders;

use App\Models\GnreScenario;
use Illuminate\Database\Seeder;

class GnreScenarioSeeder extends Seeder
{
    public function run(): void
    {
        $scenarios = [
            [
                'slug' => 'difal_fcp',
                'name' => 'DIFAL/FCP',
                'description' => 'Diferencial de aliquota e FCP',
                'plugin_class' => \App\Services\Plugins\Scenarios\GnreScenarioDifalFcpPlugin::class,
                'requires_recipient' => true,
            ],
            [
                'slug' => 'icms_st',
                'name' => 'ICMS-ST',
                'description' => 'Substituicao tributaria',
                'plugin_class' => \App\Services\Plugins\Scenarios\GnreScenarioIcmsStPlugin::class,
                'requires_recipient' => true,
            ],
            [
                'slug' => 'transporte',
                'name' => 'Transporte',
                'description' => 'Recolhimento vinculado a CT-e',
                'plugin_class' => \App\Services\Plugins\Scenarios\GnreScenarioTransportPlugin::class,
                'requires_recipient' => false,
            ],
            [
                'slug' => 'cte',
                'name' => 'CT-e',
                'description' => 'Geracao de GNRE a partir de CT-e/CT-e OS',
                'plugin_class' => null,
                'requires_recipient' => false,
            ],
            [
                'slug' => 'antecipacao',
                'name' => 'Antecipacao',
                'description' => 'Antecipacao tributaria',
                'plugin_class' => null,
                'requires_recipient' => true,
            ],
            [
                'slug' => 'outros',
                'name' => 'Outros',
                'description' => 'Cenarios diversos',
                'plugin_class' => null,
                'requires_recipient' => true,
            ],
        ];

        foreach ($scenarios as $scenario) {
            GnreScenario::query()->updateOrCreate(
                ['slug' => $scenario['slug']],
                $scenario + ['is_active' => true, 'settings' => []]
            );
        }
    }
}
