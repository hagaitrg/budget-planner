<?php

declare(strict_types=1);

namespace App\Support\Budget;

use DomainException;

final class InsufficientSalaryException extends DomainException
{
    public function __construct(
        public readonly int $shortfall,
    ) {
        parent::__construct('Salary is insufficient to cover all fixed and percentage allocations.');
    }
}
