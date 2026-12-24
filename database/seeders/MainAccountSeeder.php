<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Budget\SeedDefaultTemplatesForUser;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class MainAccountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(SeedDefaultTemplatesForUser $seedDefaultTemplates): void
    {
        $email = config('budget.main_account.email');
        $password = config('budget.main_account.password');
        $name = config('budget.main_account.name', 'Main Account');

        if (! is_string($email) || trim($email) === '' || ! is_string($password) || $password === '') {
            throw new RuntimeException('MAIN_EMAIL and MAIN_PWD must be configured before running MainAccountSeeder.');
        }

        $normalizedEmail = Str::lower(trim($email));
        $resolvedName = is_string($name) && trim($name) !== '' ? trim($name) : 'Main Account';

        $user = User::query()->updateOrCreate(
            ['email' => $normalizedEmail],
            [
                'name' => $resolvedName,
                'password' => $password,
                'timezone' => 'Asia/Jakarta',
            ],
        );

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        $seedDefaultTemplates->handle($user);
    }
}
