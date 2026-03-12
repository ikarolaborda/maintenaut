<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class VendorRankingDTO
{
    public function __construct(
        public int $vendorId,
        public string $companyName,
        public float $score,
        public float $tradeMatchScore,
        public float $performanceScore,
        public float $costScore,
        public float $availabilityScore,
        public float $slaAdherenceScore,
        public ?string $reason = null,
    ) {}

    public function toArray(): array
    {
        return [
            'vendor_id' => $this->vendorId,
            'company_name' => $this->companyName,
            'score' => round($this->score, 2),
            'trade_match_score' => round($this->tradeMatchScore, 2),
            'performance_score' => round($this->performanceScore, 2),
            'cost_score' => round($this->costScore, 2),
            'availability_score' => round($this->availabilityScore, 2),
            'sla_adherence_score' => round($this->slaAdherenceScore, 2),
            'reason' => $this->reason,
        ];
    }
}
