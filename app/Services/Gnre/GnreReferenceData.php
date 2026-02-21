<?php

namespace App\Services\Gnre;

class GnreReferenceData
{
    /**
     * Tipos de Documento de Origem (Manual GNRE v2.11 / Portal consultarTabelas)
     *
     * @return array<int, array{code: string, name: string}>
     */
    public static function documentOriginTypes(): array
    {
        return [
            ['code' => '10', 'name' => 'Nota Fiscal'],
            ['code' => '11', 'name' => 'Nota Fiscal Avulsa'],
            ['code' => '12', 'name' => 'Declaração de Importação'],
            ['code' => '13', 'name' => 'Documento de Arrecadação'],
            ['code' => '14', 'name' => 'Auto de Infração'],
            ['code' => '15', 'name' => 'Contrato/Nota de Empenho'],
            ['code' => '16', 'name' => 'Declaração'],
            ['code' => '17', 'name' => 'Outros'],
            ['code' => '18', 'name' => 'Guia Nacional de Recolhimento'],
            ['code' => '20', 'name' => 'Termo de Acordo/Regime Especial'],
            ['code' => '22', 'name' => 'NFe (Nota Fiscal Eletrônica)'],
            ['code' => '23', 'name' => 'CTe (Conhecimento Transporte Eletrônico)'],
            ['code' => '24', 'name' => 'CTe (Múltiplos Documentos de Origem)'],
            ['code' => '25', 'name' => 'MDFe (Manifesto Eletrônico)'],
            ['code' => '27', 'name' => 'NFCe (Nota Fiscal Consumidor Eletrônica)'],
        ];
    }

    /**
     * Tipos de Valor (Manual GNRE v2.11)
     *
     * @return array<int, array{code: string, name: string, description: string}>
     */
    public static function valorTypes(): array
    {
        return [
            ['code' => '11', 'name' => 'Valor Principal', 'description' => 'Valor principal do tributo'],
            ['code' => '12', 'name' => 'Valor Principal FECP', 'description' => 'Valor principal do Fundo de Combate à Pobreza'],
            ['code' => '21', 'name' => 'Valor Total', 'description' => 'Valor total do tributo (principal + juros + multa)'],
            ['code' => '22', 'name' => 'Valor Total FECP', 'description' => 'Valor total do FECP (principal + juros + multa)'],
            ['code' => '31', 'name' => 'Valor Juros', 'description' => 'Valor dos juros'],
            ['code' => '32', 'name' => 'Valor Juros FECP', 'description' => 'Valor dos juros do FECP'],
            ['code' => '41', 'name' => 'Valor Multa', 'description' => 'Valor da multa'],
            ['code' => '42', 'name' => 'Valor Multa FECP', 'description' => 'Valor da multa do FECP'],
            ['code' => '51', 'name' => 'Valor Atualização Monetária', 'description' => 'Valor de atualização monetária'],
            ['code' => '52', 'name' => 'Valor Atualização Monetária FECP', 'description' => 'Valor de atualização monetária do FECP'],
        ];
    }

    /**
     * Campos conhecidos do motor de regras com labels amigáveis.
     *
     * @return array<string, string>
     */
    public static function knownFieldLabels(): array
    {
        return [
            'document_origin_key' => 'Chave do Documento de Origem (44 dígitos)',
            'value' => 'Valor do Tributo',
            'reference_period' => 'Período de Referência (AAAA-MM)',
            'tipo_valor' => 'Tipo de Valor',
            'due_date' => 'Data de Vencimento',
            'payment_date' => 'Data de Pagamento',
            'extras.chaveDocumento' => 'Chave do CT-e no campo extra',
            'extras.chaveNFe' => 'Chave da NFe no campo extra',
            'extras.inscricaoTomador' => 'Inscrição Estadual do Tomador',
            'extras.periodoApuracao' => 'Período de Apuração',
            'extras.ieDestinatario' => 'IE do Destinatário',
        ];
    }

    /**
     * Templates de regras pré-configuradas para facilitar o cadastro.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function ruleTemplates(): array
    {
        return [
            'difal_cte' => [
                'label' => 'DIFAL - CT-e (Padrão)',
                'description' => 'Recolhimento de DIFAL a partir de CT-e. Receita 100102, documento de origem tipo 23.',
                'icon' => '🚛',
                'data' => [
                    'scenario' => 'cte',
                    'revenue' => '100102',
                    'source_doc_type' => 'CTe',
                    'rule_code_suffix' => '_100102_CTE_DOC23',
                    'required_fields' => ['document_origin_key', 'value'],
                    'validation_rows' => [
                        ['field' => 'document_origin_key', 'required' => true, 'type' => '', 'regex' => '^\\d{44}$', 'length' => '44', 'min' => '', 'max' => ''],
                        ['field' => 'value', 'required' => true, 'type' => 'numeric', 'regex' => '', 'length' => '', 'min' => '0.01', 'max' => ''],
                    ],
                    'prefill_rows' => [
                        ['field' => 'documentoOrigemTipo', 'path' => '23'],
                    ],
                    'allowed_tipo_valor' => '11',
                    'flags' => ['documento_origem_tipo' => 23, 'receita' => '100102'],
                ],
            ],
            'difal_cte_multiplos' => [
                'label' => 'DIFAL - CT-e Múltiplos Doc.',
                'description' => 'Para estados que aceitam múltiplos documentos de origem (PE, RJ, SC, etc). Documento tipo 24.',
                'icon' => '📦',
                'data' => [
                    'scenario' => 'cte',
                    'revenue' => '100102',
                    'source_doc_type' => 'CTe',
                    'rule_code_suffix' => '_100102_CTE_DOC24',
                    'required_fields' => ['document_origin_key', 'value'],
                    'validation_rows' => [
                        ['field' => 'document_origin_key', 'required' => true, 'type' => '', 'regex' => '^\\d{44}$', 'length' => '44', 'min' => '', 'max' => ''],
                        ['field' => 'value', 'required' => true, 'type' => 'numeric', 'regex' => '', 'length' => '', 'min' => '0.01', 'max' => ''],
                    ],
                    'prefill_rows' => [
                        ['field' => 'documentoOrigemTipo', 'path' => '24'],
                    ],
                    'allowed_tipo_valor' => '11',
                    'flags' => ['documento_origem_tipo' => 24, 'multiplos_doc_origem' => true, 'receita' => '100102'],
                ],
            ],
            'icms_st_nfe' => [
                'label' => 'ICMS-ST - NFe',
                'description' => 'Substituição tributária a partir de NFe. Receita 100099.',
                'icon' => '📄',
                'data' => [
                    'scenario' => 'icms_st',
                    'revenue' => '100099',
                    'source_doc_type' => 'NFe',
                    'rule_code_suffix' => '_100099_NFE_DOCS',
                    'required_fields' => ['document_origin_key', 'value'],
                    'validation_rows' => [
                        ['field' => 'document_origin_key', 'required' => true, 'type' => '', 'regex' => '^\\d{44}$', 'length' => '44', 'min' => '', 'max' => ''],
                        ['field' => 'value', 'required' => true, 'type' => 'numeric', 'regex' => '', 'length' => '', 'min' => '0.01', 'max' => ''],
                    ],
                    'prefill_rows' => [
                        ['field' => 'documentoOrigemTipo', 'path' => '22'],
                    ],
                    'allowed_tipo_valor' => '11',
                    'flags' => ['receita' => '100099'],
                ],
            ],
            'transporte_cte' => [
                'label' => 'Transporte - CT-e',
                'description' => 'Recolhimento de ICMS vinculado a CT-e para transporte interestadual. Receita 100099.',
                'icon' => '🚚',
                'data' => [
                    'scenario' => 'transporte',
                    'revenue' => '100099',
                    'source_doc_type' => 'CTe',
                    'rule_code_suffix' => '_100099_CTE_TRANS',
                    'required_fields' => ['document_origin_key', 'value', 'extras.chaveDocumento'],
                    'validation_rows' => [
                        ['field' => 'document_origin_key', 'required' => true, 'type' => '', 'regex' => '^\\d{44}$', 'length' => '44', 'min' => '', 'max' => ''],
                        ['field' => 'value', 'required' => true, 'type' => 'numeric', 'regex' => '', 'length' => '', 'min' => '0.01', 'max' => ''],
                        ['field' => 'extras.chaveDocumento', 'required' => true, 'type' => '', 'regex' => '^\\d{44}$', 'length' => '44', 'min' => '', 'max' => ''],
                    ],
                    'prefill_rows' => [
                        ['field' => 'chaveDocumento', 'path' => 'document_key'],
                        ['field' => 'inscricaoTomador', 'path' => 'tomador_cnpj_cpf'],
                    ],
                    'allowed_tipo_valor' => '11',
                    'flags' => ['receita' => '100099'],
                ],
            ],
        ];
    }
}
