<?php

namespace App\Services\Plugins\Contracts;

interface ScenarioPluginInterface
{
    public function scenarioSlug(): string;

    /**
     * @param  array<string, mixed>  $documentData
     * @return array<string, mixed>
     */
    public function suggest(array $documentData): array;
}
