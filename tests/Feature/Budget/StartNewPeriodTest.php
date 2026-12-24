<?php

declare(strict_types=1);

use App\Actions\Budget\SeedDefaultTemplatesForUser;
use App\Enums\AllocationType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

test('user can view payday creation page and start a period from default templates', function () {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    app(SeedDefaultTemplatesForUser::class)->handle($user);

    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-24 18:00:00', 'UTC'));

    $this->actingAs($user)
        ->get(route('periods.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('periods/Create', shouldExist: false)
            ->has('templates', 8)
            ->where('defaultStartDate', '2026-12-25')
            ->where('activePeriod', null),
        );

    $this->actingAs($user)
        ->post(route('periods.store'), [
            'salary' => 10_000_000,
            'opening_balance' => 250_000,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard'));

    CarbonImmutable::setTestNow();

    $period = $user->activePeriod()->firstOrFail();

    expect($period->start_date->toDateString())->toBe('2026-12-25')
        ->and($period->salary)->toBe(10_000_000)
        ->and($period->opening_balance)->toBe(250_000)
        ->and($period->allocations()->count())->toBe(8)
        ->and((int) $period->allocations()->sum('planned_amount'))->toBe(10_000_000);
});

test('starting a new period closes the previous active period and supports same-day restart', function () {
    $user = User::factory()->create();
    app(SeedDefaultTemplatesForUser::class)->handle($user);

    $this->actingAs($user)
        ->post(route('periods.store'), [
            'salary' => 10_000_000,
            'opening_balance' => 0,
            'start_date' => '2026-11-25',
        ])
        ->assertSessionHasNoErrors();

    $first = $user->activePeriod()->firstOrFail();

    $this->actingAs($user)
        ->from(route('periods.create'))
        ->post(route('periods.store'), [
            'salary' => 10_000_000,
            'opening_balance' => 0,
            'start_date' => '2026-11-24',
        ])
        ->assertSessionHasErrors('start_date');

    $this->actingAs($user)
        ->post(route('periods.store'), [
            'salary' => 11_000_000,
            'opening_balance' => 100_000,
            'start_date' => '2026-12-25',
        ])
        ->assertSessionHasNoErrors();

    $second = $user->activePeriod()->firstOrFail();

    expect($first->refresh()->end_date?->toDateString())->toBe('2026-12-24')
        ->and($second->isActive())->toBeTrue();

    $this->actingAs($user)
        ->post(route('periods.store'), [
            'salary' => 12_000_000,
            'opening_balance' => 0,
            'start_date' => '2026-12-25',
        ])
        ->assertSessionHasNoErrors();

    expect($second->refresh()->end_date?->toDateString())->toBe('2026-12-25');
});

test('rejects starting a period when salary is insufficient and keeps old period active', function () {
    $user = User::factory()->create();
    app(SeedDefaultTemplatesForUser::class)->handle($user);

    $this->actingAs($user)
        ->post(route('periods.store'), [
            'salary' => 10_000_000,
            'opening_balance' => 0,
            'start_date' => '2026-11-25',
        ])
        ->assertSessionHasNoErrors();

    $active = $user->activePeriod()->firstOrFail();

    $response = $this->actingAs($user)
        ->from(route('periods.create'))
        ->post(route('periods.store'), [
            'salary' => 6_000_000,
            'opening_balance' => 0,
            'start_date' => '2026-12-25',
        ]);

    $response
        ->assertRedirect(route('periods.create'))
        ->assertSessionHasErrors('salary');

    expect(session('errors')->first('salary'))->toContain('Rp100.000')
        ->and($active->refresh()->isActive())->toBeTrue()
        ->and($user->periods()->count())->toBe(1);
});

test('rejects starting a period when user has no active remainder template', function () {
    $user = User::factory()->create();
    $user->allocationTemplates()->create([
        'name' => 'Sewa Kost',
        'type' => AllocationType::Fixed,
        'value' => 1_500_000,
        'is_bill' => true,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $this->actingAs($user)
        ->from(route('periods.create'))
        ->post(route('periods.store'), [
            'salary' => 5_000_000,
            'opening_balance' => 0,
            'start_date' => '2026-12-25',
        ])
        ->assertSessionHasErrors('templates');
});

test('modifying templates after period creation does not mutate existing snapshot allocations', function () {
    $user = User::factory()->create();
    app(SeedDefaultTemplatesForUser::class)->handle($user);

    $this->actingAs($user)
        ->post(route('periods.store'), [
            'salary' => 10_000_000,
            'opening_balance' => 0,
            'start_date' => '2026-12-01',
        ])
        ->assertSessionHasNoErrors();

    $period = $user->activePeriod()->firstOrFail();
    $kostTemplate = $user->allocationTemplates()->where('name', 'Sewa Kost')->firstOrFail();

    $kostTemplate->update([
        'name' => 'Sewa Kost Baru',
        'value' => 2_500_000,
        'is_active' => false,
    ]);

    $snapshot = $period->allocations()->where('template_id', $kostTemplate->id)->firstOrFail();

    expect($snapshot->name)->toBe('Sewa Kost')
        ->and($snapshot->value)->toBe(1_500_000)
        ->and($snapshot->planned_amount)->toBe(1_500_000);
});
