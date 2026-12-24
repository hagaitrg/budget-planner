<?php

declare(strict_types=1);

use App\Enums\AllocationType;
use App\Support\Budget\DefaultTemplateCatalog;
use App\Support\Budget\InsufficientSalaryException;
use App\Support\Budget\SalarySplitCalculator;

test('calculates default template catalog split accurately and preserves order', function () {
    $calculator = new SalarySplitCalculator;
    $result = $calculator->calculate(10_000_000, DefaultTemplateCatalog::all());

    expect($result->isSufficient())->toBeTrue()
        ->and($result->hasShortfall())->toBeFalse()
        ->and($result->salary)->toBe(10_000_000)
        ->and($result->totalNonRemainder)->toBe(6_500_000)
        ->and($result->remainderAmount)->toBe(3_500_000)
        ->and($result->shortfall)->toBe(0)
        ->and(array_column($result->items, 'name'))->toBe([
            'Tabungan & Invest',
            'Keinginan',
            'Sewa Kost',
            'Listrik',
            'AI Subscription',
            'Internet',
            'Bensin',
            'Kebutuhan Bulanan',
        ])
        ->and(array_column($result->items, 'planned_amount'))->toBe([
            3_000_000,
            1_000_000,
            1_500_000,
            200_000,
            350_000,
            200_000,
            250_000,
            3_500_000,
        ])
        ->and(array_sum(array_column($result->items, 'planned_amount')))->toBe(10_000_000);
});

test('rounds basis point percentages down and assigns leftover rupiah to remainder', function () {
    $calculator = new SalarySplitCalculator;

    $first = $calculator->calculate(1_000_001, [
        ['name' => 'Keinginan', 'type' => AllocationType::Percent, 'value' => 1_000],
        ['name' => 'Kebutuhan', 'type' => AllocationType::Remainder, 'value' => 0],
    ]);

    expect($first->items[0]['planned_amount'])->toBe(100_000)
        ->and($first->items[1]['planned_amount'])->toBe(900_001)
        ->and(array_sum(array_column($first->items, 'planned_amount')))->toBe(1_000_001);

    $second = $calculator->calculate(5_555_555, [
        ['name' => 'Kebutuhan', 'type' => AllocationType::Remainder, 'value' => 0],
        ['name' => 'Invest', 'type' => AllocationType::Percent, 'value' => 333],
    ]);

    expect($second->items[1]['planned_amount'])->toBe(184_999)
        ->and($second->items[0]['planned_amount'])->toBe(5_370_556)
        ->and(array_sum(array_column($second->items, 'planned_amount')))->toBe(5_555_555);
});

test('allows exact break-even salary with zero remainder', function () {
    $calculator = new SalarySplitCalculator;

    $result = $calculator->calculateOrFail(5_500_000, [
        ['name' => 'Sewa Kost', 'type' => AllocationType::Fixed, 'value' => 1_500_000],
        ['name' => 'Tabungan', 'type' => AllocationType::Fixed, 'value' => 4_000_000],
        ['name' => 'Kebutuhan', 'type' => AllocationType::Remainder, 'value' => 0],
    ]);

    expect($result->isSufficient())->toBeTrue()
        ->and($result->hasShortfall())->toBeFalse()
        ->and($result->remainderAmount)->toBe(0)
        ->and($result->shortfall)->toBe(0);
});

test('reports exact shortfall when salary is insufficient and throws without leaking amounts', function () {
    $calculator = new SalarySplitCalculator;
    $templates = DefaultTemplateCatalog::all();

    $result = $calculator->calculate(6_000_000, $templates);

    expect($result->isSufficient())->toBeFalse()
        ->and($result->hasShortfall())->toBeTrue()
        ->and($result->totalNonRemainder)->toBe(6_100_000)
        ->and($result->remainderAmount)->toBe(-100_000)
        ->and($result->shortfall)->toBe(100_000);

    try {
        $calculator->calculateOrFail(6_000_000, $templates);
        $this->fail('Expected InsufficientSalaryException to be thrown.');
    } catch (InsufficientSalaryException $exception) {
        expect($exception->shortfall)->toBe(100_000)
            ->and($exception->getMessage())->not->toContain('100000')
            ->and($exception->getMessage())->not->toContain('6000000');
    }
});

test('rejects invalid template sets and boundary violations', function () {
    $calculator = new SalarySplitCalculator;

    expect(fn () => $calculator->calculate(10_000_000, []))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => $calculator->calculate(10_000_000, [
        ['name' => 'Sewa Kost', 'type' => AllocationType::Fixed, 'value' => 1_500_000],
    ]))->toThrow(InvalidArgumentException::class);

    expect(fn () => $calculator->calculate(10_000_000, [
        ['name' => 'Sisa A', 'type' => AllocationType::Remainder, 'value' => 0],
        ['name' => 'Sisa B', 'type' => AllocationType::Remainder, 'value' => 0],
    ]))->toThrow(InvalidArgumentException::class);

    expect(fn () => $calculator->calculate(-1, [
        ['name' => 'Sisa', 'type' => AllocationType::Remainder, 'value' => 0],
    ]))->toThrow(InvalidArgumentException::class);

    expect(fn () => $calculator->calculate(SalarySplitCalculator::MAX_SALARY + 1, [
        ['name' => 'Sisa', 'type' => AllocationType::Remainder, 'value' => 0],
    ]))->toThrow(InvalidArgumentException::class);

    expect(fn () => $calculator->calculate(10_000_000, [
        ['name' => 'Negatif', 'type' => AllocationType::Fixed, 'value' => -1],
        ['name' => 'Sisa', 'type' => AllocationType::Remainder, 'value' => 0],
    ]))->toThrow(InvalidArgumentException::class);

    expect(fn () => $calculator->calculate(10_000_000, [
        ['name' => 'Terlalu besar', 'type' => AllocationType::Percent, 'value' => 10_001],
        ['name' => 'Sisa', 'type' => AllocationType::Remainder, 'value' => 0],
    ]))->toThrow(InvalidArgumentException::class);

    expect(fn () => $calculator->calculate(10_000_000, [
        ['name' => 'Sisa non-nol', 'type' => AllocationType::Remainder, 'value' => 500],
    ]))->toThrow(InvalidArgumentException::class);
});
