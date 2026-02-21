<?php

namespace Database\Seeders;

use App\Models\BrazilState;
use App\Models\GnreRevenue;
use App\Models\GnreRule;
use App\Models\GnreRulePackage;
use App\Models\GnreScenario;
use Illuminate\Database\Seeder;

class GnreRuleSeeder extends Seeder
{
    public function run(): void
    {
        $package = GnreRulePackage::query()
            ->where('name', 'mvp-brasil-inicial')
            ->where('version', '2026.01')
            ->first();

        if (! $package) {
            return;
        }

        $states = BrazilState::query()
            ->whereIn('code', ['SP', 'RJ', 'MG', 'PR', 'RS'])
            ->get()
            ->keyBy('code');

        $scenarios = GnreScenario::query()->get()->keyBy('slug');
        $revenues = GnreRevenue::query()->get()->keyBy('code');

        $rules = [
            [
                'scenario_slug' => 'transporte',
                'revenue_code' => '100099',
                'source_doc_type' => 'CTe',
                'rule_code' => 'TRP_BASE',
                'required_fields' => ['document_origin_key', 'tipo_valor', 'value', 'extras.chaveDocumento'],
                'extra_fields_schema' => [
                    ['name' => 'chaveDocumento', 'label' => 'Chave CT-e', 'type' => 'string', 'required' => true],
                    ['name' => 'inscricaoTomador', 'label' => 'IE Tomador', 'type' => 'string', 'required' => false],
                ],
                'validation_rules' => [
                    'fields' => [
                        'document_origin_key' => ['regex' => '/^\d{44}$/', 'length' => 44],
                        'tipo_valor' => ['regex' => '/^11$/'],
                        'value' => ['type' => 'numeric', 'min' => 0.01],
                        'extras.chaveDocumento' => ['regex' => '/^\d{44}$/', 'length' => 44],
                    ],
                ],
                'prefill_map' => [
                    'chaveDocumento' => 'document_key',
                    'inscricaoTomador' => 'tomador_cnpj_cpf',
                ],
            ],
            [
                'scenario_slug' => 'difal_fcp',
                'revenue_code' => '100102',
                'source_doc_type' => 'NFe',
                'rule_code' => 'DIFAL_BASE',
                'required_fields' => ['document_origin_key', 'reference_period', 'value', 'extras.chaveNFe'],
                'extra_fields_schema' => [
                    ['name' => 'chaveNFe', 'label' => 'Chave NFe', 'type' => 'string', 'required' => true],
                    ['name' => 'periodoApuracao', 'label' => 'Periodo apuracao', 'type' => 'string', 'required' => true],
                ],
                'validation_rules' => [
                    'fields' => [
                        'document_origin_key' => ['regex' => '/^\d{44}$/', 'length' => 44],
                        'reference_period' => ['regex' => '/^\d{4}-(0[1-9]|1[0-2])$/'],
                        'value' => ['type' => 'numeric', 'min' => 0.01],
                        'extras.chaveNFe' => ['regex' => '/^\d{44}$/', 'length' => 44],
                    ],
                ],
                'prefill_map' => [
                    'chaveNFe' => 'document_key',
                    'periodoApuracao' => 'issued_at',
                ],
            ],
            [
                'scenario_slug' => 'icms_st',
                'revenue_code' => '100099',
                'source_doc_type' => 'NFe',
                'rule_code' => 'ST_BASE',
                'required_fields' => ['document_origin_key', 'value', 'extras.chaveDocumento'],
                'extra_fields_schema' => [
                    ['name' => 'chaveDocumento', 'label' => 'Chave documento', 'type' => 'string', 'required' => true],
                    ['name' => 'ieDestinatario', 'label' => 'IE Destinatario', 'type' => 'string', 'required' => false],
                ],
                'validation_rules' => [
                    'fields' => [
                        'document_origin_key' => ['regex' => '/^\d{44}$/', 'length' => 44],
                        'value' => ['type' => 'numeric', 'min' => 0.01],
                        'extras.chaveDocumento' => ['regex' => '/^\d{44}$/', 'length' => 44],
                    ],
                ],
                'prefill_map' => [
                    'chaveDocumento' => 'document_key',
                    'ieDestinatario' => 'destinatario_ie',
                ],
            ],
        ];

        foreach ($states as $state) {
            foreach ($rules as $rule) {
                $scenario = $scenarios->get($rule['scenario_slug']);
                $revenue = $revenues->get($rule['revenue_code']);

                if (! $scenario || ! $revenue) {
                    continue;
                }

                GnreRule::query()->updateOrCreate(
                    [
                        'company_id' => null,
                        'state_id' => $state->id,
                        'scenario_id' => $scenario->id,
                        'revenue_id' => $revenue->id,
                        'rule_code' => "{$rule['rule_code']}_{$state->code}",
                        'version' => '1.0.0',
                        'valid_from' => '2026-01-01',
                    ],
                    [
                        'rule_package_id' => $package->id,
                        'source_doc_type' => $rule['source_doc_type'],
                        'priority' => 50,
                        'valid_to' => null,
                        'is_active' => true,
                        'required_fields' => $rule['required_fields'],
                        'extra_fields_schema' => $rule['extra_fields_schema'],
                        'validation_rules' => $rule['validation_rules'],
                        'dependencies' => [],
                        'prefill_map' => $rule['prefill_map'],
                        'allowed_tipo_valor' => ['11'],
                        'flags' => [
                            'requires_recipient' => $scenario->requires_recipient,
                            'mvp_seed' => true,
                        ],
                    ]
                );
            }
        }

        $bahia = BrazilState::query()->where('code', 'BA')->first();
        $scenarioCte = GnreScenario::query()->where('slug', 'cte')->first();
        $revenue100102 = GnreRevenue::query()->where('code', '100102')->first();

        if ($bahia && $scenarioCte && $revenue100102) {
            GnreRule::query()->updateOrCreate(
                [
                    'company_id' => null,
                    'state_id' => $bahia->id,
                    'scenario_id' => $scenarioCte->id,
                    'revenue_id' => $revenue100102->id,
                    'rule_code' => 'BA_100102_CTE_DOC23',
                    'version' => '2.00.0',
                    'valid_from' => '2025-12-01',
                ],
                [
                    'rule_package_id' => $package->id,
                    'source_doc_type' => 'CTe',
                    'priority' => 10,
                    'valid_to' => null,
                    'is_active' => true,
                    'required_fields' => ['document_origin_key', 'value'],
                    'extra_fields_schema' => [],
                    'validation_rules' => [
                        'fields' => [
                            'document_origin_key' => ['regex' => '/^\d{44}$/', 'length' => 44],
                            'value' => ['type' => 'numeric', 'min' => 0.01],
                        ],
                    ],
                    'dependencies' => [],
                    'prefill_map' => [
                        'documentoOrigemTipo' => '23',
                    ],
                    'allowed_tipo_valor' => ['11'],
                    'flags' => [
                        'manual_rule' => 'BA_100102',
                        'documento_origem_tipo' => 23,
                        'receita' => '100102',
                    ],
                ]
            );
        }

        $pernambuco = BrazilState::query()->where('code', 'PE')->first();
        $scenarioIcmsSt = GnreScenario::query()->where('slug', 'icms_st')->first();
        $revenue100099 = GnreRevenue::query()->where('code', '100099')->first();

        if ($pernambuco && $scenarioCte && $revenue100102) {
            GnreRule::query()->updateOrCreate(
                [
                    'company_id' => null,
                    'state_id' => $pernambuco->id,
                    'scenario_id' => $scenarioCte->id,
                    'revenue_id' => $revenue100102->id,
                    'rule_code' => 'PE_100102_CTE_DOC24',
                    'version' => '2.00.0',
                    'valid_from' => '2025-12-01',
                ],
                [
                    'rule_package_id' => $package->id,
                    'source_doc_type' => 'CTe',
                    'priority' => 10,
                    'valid_to' => null,
                    'is_active' => true,
                    'required_fields' => ['document_origin_key', 'value'],
                    'extra_fields_schema' => [],
                    'validation_rules' => [
                        'fields' => [
                            'document_origin_key' => ['regex' => '/^\d{44}$/', 'length' => 44],
                            'value' => ['type' => 'numeric', 'min' => 0.01],
                        ],
                    ],
                    'dependencies' => [],
                    'prefill_map' => [
                        'documentoOrigemTipo' => '24',
                    ],
                    'allowed_tipo_valor' => ['11'],
                    'flags' => [
                        'manual_rule' => 'PE_100102',
                        'documento_origem_tipo' => 24,
                        'receita' => '100102',
                        'multiplos_doc_origem' => true,
                    ],
                ]
            );
        }

        if ($pernambuco && $scenarioIcmsSt && $revenue100099) {
            GnreRule::query()->updateOrCreate(
                [
                    'company_id' => null,
                    'state_id' => $pernambuco->id,
                    'scenario_id' => $scenarioIcmsSt->id,
                    'revenue_id' => $revenue100099->id,
                    'rule_code' => 'PE_100099_NFE_DOCS',
                    'version' => '2.00.0',
                    'valid_from' => '2025-12-01',
                ],
                [
                    'rule_package_id' => $package->id,
                    'source_doc_type' => 'NFe',
                    'priority' => 10,
                    'valid_to' => null,
                    'is_active' => true,
                    'required_fields' => ['document_origin_key', 'value'],
                    'extra_fields_schema' => [],
                    'validation_rules' => [
                        'fields' => [
                            'document_origin_key' => ['regex' => '/^\d{44}$/', 'length' => 44],
                            'value' => ['type' => 'numeric', 'min' => 0.01],
                        ],
                    ],
                    'dependencies' => [],
                    'prefill_map' => [
                        'documentoOrigemTipo' => '22',
                    ],
                    'allowed_tipo_valor' => ['11'],
                    'flags' => [
                        'manual_rule' => 'PE_100099',
                        'documento_origem_tipo_default' => 22,
                        'documento_origem_tipos_permitidos' => [4, 5, 6, 18, 22, 25],
                        'receita' => '100099',
                        'multiplos_doc_origem' => true,
                    ],
                ]
            );
        }
    }
}
