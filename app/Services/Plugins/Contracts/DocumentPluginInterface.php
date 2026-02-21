<?php

namespace App\Services\Plugins\Contracts;

interface DocumentPluginInterface
{
    public function type(): string;

    /**
     * @return array<string, mixed>
     */
    public function extract(string $xml): array;

    /**
     * @param  array<string, mixed>  $documentData
     * @return array<int, array<string, mixed>>
     */
    public function suggestGnres(array $documentData): array;
}
