<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\VendorRankingDTO;
use App\Models\WorkOrder;
use Illuminate\Support\Collection;

interface VendorRankingService
{
    /**
     * Rank available vendors for a work order.
     *
     * @return Collection<int, VendorRankingDTO>
     */
    public function rankVendors(WorkOrder $workOrder, int $limit = 5): Collection;
}
