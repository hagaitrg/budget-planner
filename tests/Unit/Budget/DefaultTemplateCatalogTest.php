<?php

declare(strict_types=1);

use App\Enums\AllocationType;
use App\Enums\PaymentMethod;
use App\Enums\TransactionType;
use App\Support\Budget\DefaultTemplateCatalog;

test('default template catalog contains the 8 expected items in order', function () {
    $items = DefaultTemplateCatalog::all();

    expect($items)->toHaveCount(8)
        ->and(array_column($items, 'sort_order'))->toBe([1, 2, 3, 4, 5, 6, 7, 8])
        ->and($items)->toBe([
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
        ]);
});

test('default template catalog has exactly one remainder item with zero value', function () {
    $remainders = array_values(array_filter(
        DefaultTemplateCatalog::all(),
        static fn (array $item): bool => $item['type'] === AllocationType::Remainder,
    ));

    expect($remainders)->toHaveCount(1)
        ->and($remainders[0]['name'])->toBe('Kebutuhan Bulanan')
        ->and($remainders[0]['value'])->toBe(0);
});

test('budget enums expose expected backed values and indonesian labels', function () {
    expect(array_map(static fn (AllocationType $type): string => $type->value, AllocationType::cases()))
        ->toBe(['fixed', 'percent', 'remainder'])
        ->and(array_map(static fn (AllocationType $type): string => $type->label(), AllocationType::cases()))
        ->toBe(['Tetap', 'Persen', 'Sisa']);

    expect(array_map(static fn (TransactionType $type): string => $type->value, TransactionType::cases()))
        ->toBe(['expense', 'income', 'adjustment'])
        ->and(array_map(static fn (TransactionType $type): string => $type->label(), TransactionType::cases()))
        ->toBe(['Pengeluaran', 'Pemasukan', 'Penyesuaian']);

    expect(array_map(static fn (PaymentMethod $method): string => $method->value, PaymentMethod::cases()))
        ->toBe(['qris', 'ewallet', 'transfer', 'cash'])
        ->and(array_map(static fn (PaymentMethod $method): string => $method->label(), PaymentMethod::cases()))
        ->toBe(['QRIS', 'E-Wallet', 'Transfer', 'Tunai']);
});
