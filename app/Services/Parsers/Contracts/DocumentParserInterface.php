<?php

namespace App\Services\Parsers\Contracts;

interface DocumentParserInterface
{
    public function supports(string $xml): bool;

    /**
     * @return array<string, mixed>
     */
    public function parse(string $xml): array;
}
