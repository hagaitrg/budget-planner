<?php

declare(strict_types=1);

namespace App\Support\Budget;

use App\Enums\AllocationType;

/**
 * @phpstan-type CalculatedAllocationItem array{
 *     template_id: int|null,
 *     name: string,
 *     type: AllocationType,
 *     value: int,
 *     planned_amount: int,
 *     is_bill: bool,
 *     sort_order: int,
 * }
 */
final readonly class SalarySplitResult
{
    /**
     * @param  list<CalculatedAllocationItem>  $items
     */
    public function __construct(
        public int $salary,
        public int $totalNonRemainder,
        public int $remainderAmount,
        public int $shortfall,
        public array $items,
    ) {}

    public function isSufficient(): bool
    {
        return $this->remainderAmount >= 0;
    }

    public function hasShortfall(): bool
    {
        return $this->shortfall > 0;
    }
}
