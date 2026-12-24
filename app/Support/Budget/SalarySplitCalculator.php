<?php

declare(strict_types=1);

namespace App\Support\Budget;

use App\Enums\AllocationType;
use InvalidArgumentException;

/**
 * @phpstan-import-type CalculatedAllocationItem from SalarySplitResult
 *
 * @phpstan-type AllocationTemplateInput array{
 *     template_id?: int|null,
 *     name: string,
 *     type: AllocationType,
 *     value: int,
 *     is_bill?: bool,
 *     sort_order?: int,
 * }
 */
final class SalarySplitCalculator
{
    public const int BASIS_POINTS_SCALE = 10_000;

    /**
     * Upper bound prevents 64-bit integer overflow when multiplying salary by basis points.
     */
    public const int MAX_SALARY = 1_000_000_000_000;

    /**
     * Calculate planned rupiah amounts for every allocation template without using floats.
     *
     * @param  list<AllocationTemplateInput>  $templates
     */
    public function calculate(int $salary, array $templates): SalarySplitResult
    {
        if ($salary < 0 || $salary > self::MAX_SALARY) {
            throw new InvalidArgumentException('Salary must be between 0 and the supported maximum rupiah amount.');
        }

        if ($templates === []) {
            throw new InvalidArgumentException('At least one allocation template is required.');
        }

        $remainderIndex = null;
        $totalNonRemainder = 0;

        /** @var list<CalculatedAllocationItem> $items */
        $items = [];

        foreach ($templates as $index => $template) {
            $type = $template['type'];
            $value = $template['value'];
            $plannedAmount = 0;

            if ($type === AllocationType::Fixed) {
                if ($value < 0) {
                    throw new InvalidArgumentException('Fixed allocation value cannot be negative.');
                }

                $plannedAmount = $value;
                $totalNonRemainder += $plannedAmount;
            } elseif ($type === AllocationType::Percent) {
                if ($value < 0 || $value > self::BASIS_POINTS_SCALE) {
                    throw new InvalidArgumentException('Percentage allocation value must be between 0 and 10000 basis points.');
                }

                $plannedAmount = intdiv($salary * $value, self::BASIS_POINTS_SCALE);
                $totalNonRemainder += $plannedAmount;
            } else {
                if ($remainderIndex !== null) {
                    throw new InvalidArgumentException('Exactly one remainder allocation template is allowed.');
                }

                if ($value !== 0) {
                    throw new InvalidArgumentException('Remainder allocation template value must be zero.');
                }

                $remainderIndex = $index;
            }

            $items[] = [
                'template_id' => $template['template_id'] ?? null,
                'name' => $template['name'],
                'type' => $type,
                'value' => $value,
                'planned_amount' => $plannedAmount,
                'is_bill' => $template['is_bill'] ?? false,
                'sort_order' => $template['sort_order'] ?? ($index + 1),
            ];
        }

        if ($remainderIndex === null) {
            throw new InvalidArgumentException('Exactly one remainder allocation template is required.');
        }

        $remainderAmount = $salary - $totalNonRemainder;
        $shortfall = $remainderAmount < 0 ? abs($remainderAmount) : 0;

        $resolvedItems = array_map(
            static fn (array $item, int $index): array => $index === $remainderIndex
                ? [...$item, 'planned_amount' => $remainderAmount]
                : $item,
            $items,
            array_keys($items),
        );

        return new SalarySplitResult(
            salary: $salary,
            totalNonRemainder: $totalNonRemainder,
            remainderAmount: $remainderAmount,
            shortfall: $shortfall,
            items: $resolvedItems,
        );
    }

    /**
     * Calculate planned amounts and throw when the remainder allocation becomes negative.
     *
     * @param  list<AllocationTemplateInput>  $templates
     */
    public function calculateOrFail(int $salary, array $templates): SalarySplitResult
    {
        $result = $this->calculate($salary, $templates);

        if (! $result->isSufficient()) {
            throw new InsufficientSalaryException($result->shortfall);
        }

        return $result;
    }
}
