<?php

namespace App\DTOs\Gnre;

class GnreBatchDTO
{
    /**
     * @param  array<int, GnreGuideDTO>  $guides
     */
    public function __construct(
        public readonly array $guides,
        public readonly int $environment = 1,
        public readonly ?string $batchReference = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'environment' => $this->environment,
            'batch_reference' => $this->batchReference,
            'guides' => array_map(
                static fn (GnreGuideDTO $guide): array => $guide->toArray(),
                $this->guides
            ),
        ];
    }
}
