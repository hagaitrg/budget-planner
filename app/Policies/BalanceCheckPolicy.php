<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\BalanceCheck;
use App\Models\User;

class BalanceCheckPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, BalanceCheck $balanceCheck): bool
    {
        return $balanceCheck->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, BalanceCheck $balanceCheck): bool
    {
        return false;
    }

    public function delete(User $user, BalanceCheck $balanceCheck): bool
    {
        return false;
    }
}
