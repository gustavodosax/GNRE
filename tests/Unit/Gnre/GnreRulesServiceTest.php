<?php

namespace Tests\Unit\Gnre;

use App\Services\Gnre\GnreRulesService;
use Tests\TestCase;

class GnreRulesServiceTest extends TestCase
{
    public function test_ba_100102_cte_rule_is_available_and_validates_key_and_value(): void
    {
        $service = app(GnreRulesService::class);
        $rule = $service->findRule('BA', '100102', 'cte');

        $this->assertNotNull($rule);

        $valid = $service->validate((array) $rule, [
            'document_origin_key' => '35260212345678000199570010000012341000012345',
            'value' => '150.00',
        ]);

        $this->assertTrue($valid['valid']);

        $invalidKey = $service->validate((array) $rule, [
            'document_origin_key' => '3526021234567800019957001000001234100001234',
            'value' => '150.00',
        ]);

        $this->assertFalse($invalidKey['valid']);

        $invalidValue = $service->validate((array) $rule, [
            'document_origin_key' => '35260212345678000199570010000012341000012345',
            'value' => '0',
        ]);

        $this->assertFalse($invalidValue['valid']);
    }

    public function test_pe_100102_cte_rule_is_available_with_document_type_24(): void
    {
        $service = app(GnreRulesService::class);
        $rule = $service->findRule('PE', '100102', 'cte');

        $this->assertNotNull($rule);
        $this->assertSame(24, (int) data_get($rule, 'document_origin_type'));
    }
}
