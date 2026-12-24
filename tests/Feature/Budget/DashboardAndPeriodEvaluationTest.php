<?php

declare(strict_types=1);

use App\Enums\PaymentMethod;
use App\Models\Allocation;
use App\Models\AllocationTemplate;
use App\Models\Category;
use App\Models\Period;
use App\Models\Transaction;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('new user without templates or active period receives empty onboarding props on dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('hasTemplates', false)
            ->where('activePeriod', null)
            ->where('summary', null)
            ->where('expectedBalance', null)
            ->has('bills', 0)
            ->where('quickAdd', null),
        );
});

test('dashboard exposes active period summary, bill checklist, top 5 expenses, comparison, and quick add data', function () {
    $user = User::factory()->create();

    $previousPeriod = Period::factory()->for($user)->closed('2026-11-30')->create([
        'start_date' => '2026-11-01',
        'salary' => 5_000_000,
    ]);
    $previousAllocation = Allocation::factory()->forPeriod($previousPeriod)->create();
    Transaction::factory()->forAllocation($previousAllocation)->create([
        'amount' => 400_000,
        'occurred_on' => '2026-11-10',
    ]);

    $activePeriod = Period::factory()->for($user)->active()->create([
        'start_date' => '2026-12-01',
        'salary' => 5_000_000,
        'opening_balance' => 100_000,
    ]);
    $billPaid = Allocation::factory()->forPeriod($activePeriod)->bill()->create([
        'name' => 'Internet',
        'planned_amount' => 200_000,
        'sort_order' => 1,
    ]);
    $billUnpaid = Allocation::factory()->forPeriod($activePeriod)->bill()->create([
        'name' => 'Listrik',
        'planned_amount' => 250_000,
        'sort_order' => 2,
    ]);
    $daily = Allocation::factory()->forPeriod($activePeriod)->create([
        'name' => 'Kebutuhan Bulanan',
        'planned_amount' => 2_000_000,
        'sort_order' => 3,
    ]);

    $activeCategory = Category::factory()->create([
        'user_id' => $user->id,
        'template_id' => $daily->template_id,
        'name' => 'Makan',
    ]);
    $newTemplate = AllocationTemplate::factory()->for($user)->create();
    Category::factory()->forTemplate($newTemplate)->create(['name' => 'Tidak Aktif di Periode']);

    Transaction::factory()->forAllocation($billPaid)->billPayment()->create([
        'amount' => 200_000,
        'payment_method' => PaymentMethod::Transfer,
        'occurred_on' => '2026-12-02',
    ]);
    Transaction::factory()
        ->count(5)
        ->forAllocation($daily)
        ->forCategory($activeCategory)
        ->sequence(
            ['amount' => 100_000, 'occurred_on' => '2026-12-03', 'payment_method' => PaymentMethod::Qris],
            ['amount' => 120_000, 'occurred_on' => '2026-12-04', 'payment_method' => PaymentMethod::Qris],
            ['amount' => 140_000, 'occurred_on' => '2026-12-05', 'payment_method' => PaymentMethod::Qris],
            ['amount' => 160_000, 'occurred_on' => '2026-12-06', 'payment_method' => PaymentMethod::Qris],
            ['amount' => 180_000, 'occurred_on' => '2026-12-07', 'payment_method' => PaymentMethod::Ewallet],
        )
        ->create();
    Transaction::factory()->forPeriod($activePeriod)->adjustment(-50_000)->create([
        'occurred_on' => '2026-12-08',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('hasTemplates', true)
            ->where('activePeriod.id', $activePeriod->id)
            ->where('summary.totals.total_expense', 900_000)
            ->where('summary.totals.total_adjustment', -50_000)
            ->where('summary.comparison.has_previous', true)
            ->where('summary.comparison.previous_total_expense', 400_000)
            ->where('summary.comparison.expense_delta', 500_000)
            ->where('expectedBalance', 4_150_000)
            ->has('summary.top_expenses', 5)
            ->has('bills', 2)
            ->where('bills.0.id', $billPaid->id)
            ->where('bills.0.is_bill_paid', true)
            ->where('bills.1.id', $billUnpaid->id)
            ->where('bills.1.is_bill_paid', false)
            ->has('quickAdd.categories', 1)
            ->where('quickAdd.categories.0.name', 'Makan')
            ->where('quickAdd.lastPaymentMethod', PaymentMethod::Ewallet->value),
        );
});

test('user can view own period history and evaluation while blocked from viewing another users period', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();

    $ownerPeriod = Period::factory()->for($owner)->active()->create(['salary' => 5_000_000]);
    $ownerAllocation = Allocation::factory()->forPeriod($ownerPeriod)->create(['planned_amount' => 1_000_000]);
    Transaction::factory()->forAllocation($ownerAllocation)->create(['amount' => 250_000]);

    Period::factory()->for($otherUser)->active()->create();

    $this->actingAs($owner)
        ->get(route('periods.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('periods/Index', shouldExist: false)
            ->has('periods', 1)
            ->where('periods.0.id', $ownerPeriod->id)
            ->where('periods.0.total_expense', 250_000),
        );

    $this->actingAs($owner)
        ->get(route('periods.show', $ownerPeriod))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('periods/Show', shouldExist: false)
            ->where('period.id', $ownerPeriod->id)
            ->where('summary.totals.total_expense', 250_000)
            ->where('expectedBalance', 4_750_000),
        );

    $this->actingAs($otherUser)
        ->get(route('periods.show', $ownerPeriod))
        ->assertForbidden();
});
