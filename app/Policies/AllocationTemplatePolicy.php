<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AllocationTemplate;
use App\Models\User;

class AllocationTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, AllocationTemplate $allocationTemplate): bool
    {
        return $allocationTemplate->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, AllocationTemplate $allocationTemplate): bool
    {
        return $allocationTemplate->user_id === $user->id;
    }

    public function deactivate(User $user, AllocationTemplate $allocationTemplate): bool
    {
        return $allocationTemplate->user_id === $user->id;
    }

    public function delete(User $user, AllocationTemplate $allocationTemplate): bool
    {
        return false;
    }
}
