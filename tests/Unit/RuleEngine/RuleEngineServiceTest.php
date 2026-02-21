<?php

namespace Tests\Unit\RuleEngine;

use App\Models\GnreRule;
use App\Services\RuleEngine\RuleEngineService;
use PHPUnit\Framework\TestCase;

class RuleEngineServiceTest extends TestCase
{
    public function test_validate_payload_with_dependencies_and_regex(): void
    {
        $rule = new GnreRule([
            'required_fields' => ['document_origin_key', 'value', 'extras.chaveDocumento'],
            'validation_rules' => [
                'fields' => [
                    'document_origin_key' => ['regex' => '/^\d{44}$/'],
                    'value' => ['type' => 'numeric', 'min' => 1],
                ],
            ],
            'dependencies' => [
                [
                    'if' => ['field' => 'document_origin_type', 'value' => 'CTe'],
                    'then_required' => ['extras.inscricaoTomador'],
                ],
            ],
        ]);

        $service = new RuleEngineService;

        $result = $service->validatePayload($rule, [
            'document_origin_key' => '123',
            'document_origin_type' => 'CTe',
            'value' => 0,
            'extras' => [
                'chaveDocumento' => '12345678901234567890123456789012345678901234',
            ],
        ]);

        $this->assertFalse($result['valid']);
        $this->assertGreaterThanOrEqual(3, count($result['errors']));
    }

    public function test_build_ui_schema(): void
    {
        $rule = new GnreRule([
            'id' => 99,
            'rule_code' => 'TEST_RULE',
            'version' => '1.0.0',
            'required_fields' => ['value'],
            'extra_fields_schema' => [['name' => 'chaveDocumento', 'type' => 'string']],
            'validation_rules' => ['fields' => ['value' => ['type' => 'numeric']]],
            'dependencies' => [],
            'prefill_map' => ['chaveDocumento' => 'document_key'],
            'allowed_tipo_valor' => ['11'],
            'flags' => ['requires_recipient' => true],
        ]);

        $service = new RuleEngineService;
        $schema = $service->buildUiSchema($rule);

        $this->assertSame('TEST_RULE', $schema['rule_code']);
        $this->assertSame(['11'], $schema['allowed_tipo_valor']);
    }
}
