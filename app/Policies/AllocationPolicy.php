<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Allocation;
use App\Models\User;

class AllocationPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Allocation $allocation): bool
    {
        return $allocation->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function payBill(User $user, Allocation $allocation): bool
    {
        return $allocation->user_id === $user->id
            && $allocation->is_bill
            && $allocation->period !== null
            && $allocation->period->isActive();
    }

    public function delete(User $user, Allocation $allocation): bool
    {
        return false;
    }
}
