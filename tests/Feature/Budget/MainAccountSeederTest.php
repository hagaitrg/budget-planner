<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\MainAccountSeeder;
use Illuminate\Support\Facades\Hash;

test('seeds main account from config with verified email and 8 default templates', function () {
    config()->set('budget.main_account', [
        'name' => 'Owner Account',
        'email' => 'Owner@Example.com',
        'password' => 'SuperSecret#2026',
    ]);

    $this->seed(MainAccountSeeder::class);

    $user = User::query()->where('email', 'owner@example.com')->firstOrFail();

    expect($user->name)->toBe('Owner Account')
        ->and($user->timezone)->toBe('Asia/Jakarta')
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and(Hash::check('SuperSecret#2026', $user->password))->toBeTrue()
        ->and($user->allocationTemplates()->count())->toBe(8);

    $this->post(route('login.store'), [
        'email' => 'owner@example.com',
        'password' => 'SuperSecret#2026',
    ]);

    $this->assertAuthenticatedAs($user);

    $this->get(route('dashboard'))->assertOk();
});

test('main account seeder is idempotent and updates password when config changes', function () {
    config()->set('budget.main_account', [
        'name' => 'Owner Account',
        'email' => 'owner@example.com',
        'password' => 'FirstSecret#2026',
    ]);

    $this->seed(MainAccountSeeder::class);

    config()->set('budget.main_account', [
        'name' => 'Owner Account',
        'email' => 'owner@example.com',
        'password' => 'UpdatedSecret#2026',
    ]);

    $this->seed(MainAccountSeeder::class);

    $user = User::query()->where('email', 'owner@example.com')->firstOrFail();

    expect(User::query()->count())->toBe(1)
        ->and($user->allocationTemplates()->count())->toBe(8)
        ->and(Hash::check('UpdatedSecret#2026', $user->password))->toBeTrue();
});

test('main account seeder throws when email or password is missing', function (mixed $email, mixed $password) {
    config()->set('budget.main_account', [
        'name' => 'Owner Account',
        'email' => $email,
        'password' => $password,
    ]);

    expect(fn () => $this->seed(MainAccountSeeder::class))
        ->toThrow(RuntimeException::class);

    expect(User::query()->count())->toBe(0);
})->with([
    'missing email' => [null, 'Secret#2026'],
    'blank email' => ['   ', 'Secret#2026'],
    'missing password' => ['owner@example.com', null],
    'empty password' => ['owner@example.com', ''],
]);
