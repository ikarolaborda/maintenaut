<?php

declare(strict_types=1);

namespace App\Services\Vendor;

use App\Contracts\VendorRankingService;
use App\DTOs\VendorRankingDTO;
use App\Models\Vendor;
use App\Models\WorkOrder;
use Illuminate\Support\Collection;

class VendorRankingServiceImpl implements VendorRankingService
{
    private const WEIGHT_TRADE_MATCH = 0.25;

    private const WEIGHT_PERFORMANCE = 0.25;

    private const WEIGHT_COST = 0.20;

    private const WEIGHT_AVAILABILITY = 0.15;

    private const WEIGHT_SLA = 0.15;

    public function rankVendors(WorkOrder $workOrder, int $limit = 5): Collection
    {
        $candidates = $this->findCandidates($workOrder);

        if ($candidates->isEmpty()) {
            return collect();
        }

        return $candidates
            ->map(fn (Vendor $vendor) => $this->scoreVendor($vendor, $workOrder))
            ->sortByDesc('score')
            ->take($limit)
            ->values();
    }

    private function findCandidates(WorkOrder $workOrder): Collection
    {
        $query = Vendor::query()
            ->where('is_active', true)
            ->with(['trades', 'serviceAreas']);

        if ($workOrder->trade) {
            $query->whereHas('trades', function ($q) use ($workOrder) {
                $q->where('trade', $workOrder->trade->value);
            });
        }

        if ($workOrder->property) {
            $zipCode = $this->extractZipCode($workOrder->property->zip_code);
            if ($zipCode) {
                $query->where(function ($q) use ($zipCode) {
                    $q->whereHas('serviceAreas', function ($sq) use ($zipCode) {
                        $sq->where('zip_code', $zipCode);
                    })->orWhereDoesntHave('serviceAreas');
                });
            }
        }

        if ($workOrder->urgency->value === 'emergency') {
            $query->where('emergency_available', true);
        }

        return $query->get();
    }

    private function scoreVendor(Vendor $vendor, WorkOrder $workOrder): VendorRankingDTO
    {
        $tradeScore = $this->calculateTradeMatchScore($vendor, $workOrder);
        $performanceScore = $this->calculatePerformanceScore($vendor);
        $costScore = $this->calculateCostScore($vendor, $workOrder);
        $availabilityScore = $this->calculateAvailabilityScore($vendor, $workOrder);
        $slaScore = $this->calculateSlaAdherenceScore($vendor);

        $totalScore = ($tradeScore * self::WEIGHT_TRADE_MATCH)
            + ($performanceScore * self::WEIGHT_PERFORMANCE)
            + ($costScore * self::WEIGHT_COST)
            + ($availabilityScore * self::WEIGHT_AVAILABILITY)
            + ($slaScore * self::WEIGHT_SLA);

        return new VendorRankingDTO(
            vendorId: $vendor->id,
            companyName: $vendor->company_name,
            score: $totalScore,
            tradeMatchScore: $tradeScore,
            performanceScore: $performanceScore,
            costScore: $costScore,
            availabilityScore: $availabilityScore,
            slaAdherenceScore: $slaScore,
        );
    }

    private function calculateTradeMatchScore(Vendor $vendor, WorkOrder $workOrder): float
    {
        if (! $workOrder->trade) {
            return 0.5;
        }

        $matchingTrade = $vendor->trades
            ->first(fn ($t) => $t->trade === $workOrder->trade);

        if (! $matchingTrade) {
            return 0.0;
        }

        return $matchingTrade->is_primary ? 1.0 : 0.7;
    }

    private function calculatePerformanceScore(Vendor $vendor): float
    {
        $ratingScore = $vendor->average_rating / 5.0;

        $noShowPenalty = 0.0;
        if ($vendor->total_jobs_completed > 0) {
            $noShowRate = $vendor->no_show_count / max($vendor->total_jobs_completed, 1);
            $noShowPenalty = min($noShowRate * 2, 0.5);
        }

        return max(0, $ratingScore - $noShowPenalty);
    }

    private function calculateCostScore(Vendor $vendor, WorkOrder $workOrder): float
    {
        if (! $vendor->hourly_rate_cents) {
            return 0.5;
        }

        if ($workOrder->budget_cap_cents) {
            $estimatedCost = $vendor->hourly_rate_cents * 2;
            if ($estimatedCost > $workOrder->budget_cap_cents) {
                return 0.1;
            }
        }

        // Lower rate = higher score (normalize against $200/hr max)
        $maxRate = 20000;
        $normalizedRate = min($vendor->hourly_rate_cents / $maxRate, 1.0);

        return 1.0 - $normalizedRate;
    }

    private function calculateAvailabilityScore(Vendor $vendor, WorkOrder $workOrder): float
    {
        $score = $vendor->is_active ? 0.5 : 0.0;

        if ($workOrder->urgency->value === 'emergency' && $vendor->emergency_available) {
            $score += 0.5;
        } elseif ($workOrder->urgency->value !== 'emergency') {
            $score += 0.3;
        }

        return min($score, 1.0);
    }

    private function calculateSlaAdherenceScore(Vendor $vendor): float
    {
        return $vendor->sla_adherence_rate / 100.0;
    }

    private function extractZipCode(?string $zipCode): ?string
    {
        if (! $zipCode) {
            return null;
        }

        // Handle ZIP+4 format
        return substr(trim($zipCode), 0, 5);
    }
}
