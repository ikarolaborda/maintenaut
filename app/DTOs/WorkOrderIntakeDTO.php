<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\SourceChannel;

final readonly class WorkOrderIntakeDTO
{
    public function __construct(
        public int $propertyId,
        public int $unitId,
        public int $tenantId,
        public string $title,
        public string $description,
        public SourceChannel $source,
        public ?bool $requiresAccess = null,
        public ?int $budgetCapCents = null,
        public ?array $metadata = null,
    ) {}

    public static function fromRequest(array $validated): self
    {
        return new self(
            propertyId: (int) $validated['property_id'],
            unitId: (int) $validated['unit_id'],
            tenantId: (int) $validated['tenant_id'],
            title: $validated['title'],
            description: $validated['description'],
            source: SourceChannel::from($validated['source'] ?? 'api'),
            requiresAccess: $validated['requires_access'] ?? null,
            budgetCapCents: isset($validated['budget_cap_cents']) ? (int) $validated['budget_cap_cents'] : null,
            metadata: $validated['metadata'] ?? null,
        );
    }
}
