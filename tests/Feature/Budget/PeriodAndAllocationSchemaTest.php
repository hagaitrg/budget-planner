<?php

declare(strict_types=1);

use App\Enums\AllocationType;
use App\Models\Allocation;
use App\Models\AllocationTemplate;
use App\Models\Period;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

test('enforces at most one active period per user while allowing closed periods', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $closed = Period::factory()->for($user)->closed('2026-11-30')->create([
        'start_date' => '2026-11-01',
    ]);
    $active = Period::factory()->for($user)->active()->create([
        'start_date' => '2026-12-01',
    ]);
    $otherActive = Period::factory()->for($otherUser)->active()->create();

    expect($closed->isActive())->toBeFalse()
        ->and($active->isActive())->toBeTrue()
        ->and($user->activePeriod?->is($active))->toBeTrue()
        ->and($otherUser->activePeriod?->is($otherActive))->toBeTrue();

    expect(fn () => DB::transaction(
        fn () => Period::factory()->for($user)->active()->create(['start_date' => '2026-12-15']),
    ))->toThrow(UniqueConstraintViolationException::class);
});

test('enforces period salary and date range check constraints in postgresql', function () {
    $user = User::factory()->create();

    expect(fn () => DB::transaction(
        fn () => Period::factory()->for($user)->create(['salary' => 0]),
    ))->toThrow(QueryException::class);

    expect(fn () => DB::transaction(
        fn () => Period::factory()->for($user)->closed('2026-11-30')->create(['start_date' => '2026-12-01']),
    ))->toThrow(QueryException::class);
});

test('enforces unique period template pair and non-negative planned amount on allocations', function () {
    $user = User::factory()->create();
    $period = Period::factory()->for($user)->create();
    $template = AllocationTemplate::factory()->for($user)->create();

    Allocation::factory()->forPeriod($period)->fromTemplate($template)->create([
        'planned_amount' => 500_000,
    ]);

    expect(fn () => DB::transaction(
        fn () => Allocation::factory()->forPeriod($period)->fromTemplate($template)->create([
            'planned_amount' => 500_000,
        ]),
    ))->toThrow(UniqueConstraintViolationException::class);

    $otherTemplate = AllocationTemplate::factory()->for($user)->create();

    expect(fn () => DB::transaction(
        fn () => Allocation::factory()->forPeriod($period)->fromTemplate($otherTemplate)->create([
            'planned_amount' => -1,
        ]),
    ))->toThrow(QueryException::class);
});

test('rejects cross-user period or template references on allocations via composite foreign keys', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();

    $ownerPeriod = Period::factory()->for($owner)->create();
    $ownerTemplate = AllocationTemplate::factory()->for($owner)->create();
    $intruderPeriod = Period::factory()->for($intruder)->create();
    $intruderTemplate = AllocationTemplate::factory()->for($intruder)->create();

    expect(fn () => DB::transaction(
        fn () => DB::table('allocations')->insert([
            'user_id' => $intruder->id,
            'period_id' => $ownerPeriod->id,
            'template_id' => $intruderTemplate->id,
            'name' => 'Cross Period',
            'type' => AllocationType::Fixed->value,
            'value' => 100_000,
            'planned_amount' => 100_000,
            'is_bill' => false,
            'sort_order' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]),
    ))->toThrow(QueryException::class);

    expect(fn () => DB::transaction(
        fn () => DB::table('allocations')->insert([
            'user_id' => $intruder->id,
            'period_id' => $intruderPeriod->id,
            'template_id' => $ownerTemplate->id,
            'name' => 'Cross Template',
            'type' => AllocationType::Fixed->value,
            'value' => 100_000,
            'planned_amount' => 100_000,
            'is_bill' => false,
            'sort_order' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]),
    ))->toThrow(QueryException::class);
});

test('prevents mass assignment of user_id on period and allocation', function () {
    $otherUser = User::factory()->create();

    $period = new Period;
    $period->fill([
        'user_id' => $otherUser->id,
        'start_date' => '2026-12-01',
        'salary' => 5_000_000,
    ]);

    $allocation = new Allocation;
    $allocation->fill([
        'user_id' => $otherUser->id,
        'name' => 'Listrik',
        'type' => AllocationType::Fixed,
        'value' => 200_000,
        'planned_amount' => 200_000,
    ]);

    expect(isset($period->getAttributes()['user_id']))->toBeFalse()
        ->and(isset($allocation->getAttributes()['user_id']))->toBeFalse();
});

test('policies isolate periods and allocations per user and enforce active bill rules', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();

    $activePeriod = Period::factory()->for($owner)->active()->create(['start_date' => '2026-12-01']);
    $closedPeriod = Period::factory()->for($owner)->closed('2026-11-30')->create(['start_date' => '2026-11-01']);

    $activeBill = Allocation::factory()->forPeriod($activePeriod)->bill()->create();
    $activeRegular = Allocation::factory()->forPeriod($activePeriod)->create();
    $closedBill = Allocation::factory()->forPeriod($closedPeriod)->bill()->create();

    expect($owner->can('view', $activePeriod))->toBeTrue()
        ->and($owner->can('update', $activePeriod))->toBeTrue()
        ->and($owner->can('delete', $activePeriod))->toBeFalse()
        ->and($owner->can('update', $closedPeriod))->toBeFalse()
        ->and($otherUser->can('view', $activePeriod))->toBeFalse()
        ->and($otherUser->can('update', $activePeriod))->toBeFalse();

    expect($owner->can('view', $activeBill))->toBeTrue()
        ->and($owner->can('payBill', $activeBill))->toBeTrue()
        ->and($owner->can('payBill', $activeRegular))->toBeFalse()
        ->and($owner->can('payBill', $closedBill))->toBeFalse()
        ->and($owner->can('delete', $activeBill))->toBeFalse()
        ->and($otherUser->can('view', $activeBill))->toBeFalse()
        ->and($otherUser->can('payBill', $activeBill))->toBeFalse();
});
