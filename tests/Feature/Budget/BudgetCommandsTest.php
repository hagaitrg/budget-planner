<?php

declare(strict_types=1);

use App\Models\Allocation;
use App\Models\Period;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

test('budget:seed-defaults seeds 8 default templates idempotently for an existing user', function () {
    $user = User::factory()->create(['email' => 'owner@example.com']);

    $this->artisan('budget:seed-defaults', ['email' => 'OWNER@Example.com'])
        ->expectsOutputToContain('Berhasil menambahkan 8 pos template default.')
        ->assertSuccessful();

    expect($user->allocationTemplates()->count())->toBe(8);

    $this->artisan('budget:seed-defaults', ['email' => 'owner@example.com'])
        ->expectsOutputToContain('Tidak ada perubahan.')
        ->assertSuccessful();

    expect($user->allocationTemplates()->count())->toBe(8);
});

test('budget:seed-defaults fails cleanly when user email does not exist', function () {
    $this->artisan('budget:seed-defaults', ['email' => 'missing@example.com'])
        ->expectsOutputToContain('User tidak ditemukan.')
        ->assertFailed();
});

test('budget:check-integrity passes on valid data without leaking amounts or notes', function () {
    $user = User::factory()->create();
    $period = Period::factory()->for($user)->active()->create(['salary' => 9_876_543]);
    $bill = Allocation::factory()->forPeriod($period)->bill()->create(['planned_amount' => 1_234_567]);

    Transaction::factory()->forAllocation($bill)->billPayment()->create([
        'amount' => 1_234_567,
        'note' => 'RAHASIA_CATATAN_999',
    ]);
    Transaction::factory()->forPeriod($period)->income(765_432)->create([
        'note' => 'BONUS_RAHASIA',
    ]);

    $exitCode = Artisan::call('budget:check-integrity');
    $output = Artisan::output();

    expect($exitCode)->toBe(0)
        ->and($output)->toContain('0 pelanggaran')
        ->and($output)->not->toContain('1234567')
        ->and($output)->not->toContain('9876543')
        ->and($output)->not->toContain('RAHASIA_CATATAN_999')
        ->and($output)->not->toContain('BONUS_RAHASIA');
});

test('budget:check-integrity detects cross-period allocation references without leaking data', function () {
    $user = User::factory()->create();
    $closedPeriod = Period::factory()->for($user)->closed('2026-11-30')->create([
        'start_date' => '2026-11-01',
        'salary' => 5_555_555,
    ]);
    $activePeriod = Period::factory()->for($user)->active()->create([
        'start_date' => '2026-12-01',
        'salary' => 6_666_666,
    ]);

    $closedAllocation = Allocation::factory()->forPeriod($closedPeriod)->create();

    Transaction::factory()->create([
        'user_id' => $user->id,
        'period_id' => $activePeriod->id,
        'allocation_id' => $closedAllocation->id,
        'amount' => 444_444,
        'note' => 'SENSITIVE_CROSS_PERIOD',
    ]);

    $exitCode = Artisan::call('budget:check-integrity');
    $output = Artisan::output();

    expect($exitCode)->toBe(1)
        ->and($output)->toContain('Ditemukan pelanggaran integritas data.')
        ->and($output)->not->toContain('444444')
        ->and($output)->not->toContain('SENSITIVE_CROSS_PERIOD');
});
