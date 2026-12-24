<?php

declare(strict_types=1);

namespace App\Support\Budget;

use App\Enums\AllocationType;

/**
 * @phpstan-type DefaultTemplateItem array{
 *     name: string,
 *     type: AllocationType,
 *     value: int,
 *     is_bill: bool,
 *     sort_order: int,
 * }
 */
final class DefaultTemplateCatalog
{
    /**
     * Get the default allocation templates defined for Payday Budget Planner.
     *
     * @return list<DefaultTemplateItem>
     */
    public static function all(): array
    {
        return [
            [
                'name' => 'Tabungan & Invest',
                'type' => AllocationType::Fixed,
                'value' => 3_000_000,
                'is_bill' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Keinginan',
                'type' => AllocationType::Percent,
                'value' => 1_000,
                'is_bill' => false,
                'sort_order' => 2,
            ],
            [
                'name' => 'Sewa Kost',
                'type' => AllocationType::Fixed,
                'value' => 1_500_000,
                'is_bill' => true,
                'sort_order' => 3,
            ],
            [
                'name' => 'Listrik',
                'type' => AllocationType::Fixed,
                'value' => 200_000,
                'is_bill' => true,
                'sort_order' => 4,
            ],
            [
                'name' => 'AI Subscription',
                'type' => AllocationType::Fixed,
                'value' => 350_000,
                'is_bill' => true,
                'sort_order' => 5,
            ],
            [
                'name' => 'Internet',
                'type' => AllocationType::Fixed,
                'value' => 200_000,
                'is_bill' => true,
                'sort_order' => 6,
            ],
            [
                'name' => 'Bensin',
                'type' => AllocationType::Fixed,
                'value' => 250_000,
                'is_bill' => false,
                'sort_order' => 7,
            ],
            [
                'name' => 'Kebutuhan Bulanan',
                'type' => AllocationType::Remainder,
                'value' => 0,
                'is_bill' => false,
                'sort_order' => 8,
            ],
        ];
    }
}
