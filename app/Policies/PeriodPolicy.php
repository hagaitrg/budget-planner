<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Period;
use App\Models\User;

class PeriodPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Period $period): bool
    {
        return $period->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Period $period): bool
    {
        return $period->user_id === $user->id && $period->isActive();
    }

    public function delete(User $user, Period $period): bool
    {
        return false;
    }
}
