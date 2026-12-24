<?php

declare(strict_types=1);

namespace App\Actions\Budget;

use App\Enums\AllocationType;
use App\Models\AllocationTemplate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveAllocationTemplate
{
    /**
     * @param  array{
     *     name: string,
     *     type: AllocationType|string,
     *     value?: int|null,
     *     is_bill?: bool,
     *     sort_order?: int,
     * }  $data
     */
    public function handle(User $user, array $data, ?AllocationTemplate $template = null): AllocationTemplate
    {
        return DB::transaction(static function () use ($user, $data, $template): AllocationTemplate {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $type = $data['type'] instanceof AllocationType
                ? $data['type']
                : AllocationType::from($data['type']);

            $value = $type === AllocationType::Remainder
                ? 0
                : (int) ($data['value'] ?? 0);

            $willBeActive = $template === null ? true : $template->is_active;

            if ($type === AllocationType::Remainder && $willBeActive) {
                $hasAnotherActiveRemainder = $user->allocationTemplates()
                    ->active()
                    ->where('type', AllocationType::Remainder)
                    ->when($template !== null, static fn ($query) => $query->whereKeyNot($template->id))
                    ->exists();

                if ($hasAnotherActiveRemainder) {
                    throw ValidationException::withMessages([
                        'type' => 'Hanya boleh ada satu pos bertipe sisa (remainder) yang aktif.',
                    ]);
                }
            }

            if (
                $template !== null
                && $template->type === AllocationType::Remainder
                && $template->is_active
                && $type !== AllocationType::Remainder
            ) {
                throw ValidationException::withMessages([
                    'type' => 'Pos bertipe sisa (remainder) aktif harus tetap ada.',
                ]);
            }

            $attributes = [
                'name' => $data['name'],
                'type' => $type,
                'value' => $value,
                'is_bill' => (bool) ($data['is_bill'] ?? ($template !== null ? $template->is_bill : false)),
                'sort_order' => isset($data['sort_order'])
                    ? (int) $data['sort_order']
                    : ($template !== null
                        ? $template->sort_order
                        : ((int) $user->allocationTemplates()->max('sort_order')) + 1),
            ];

            if ($template !== null) {
                $template->update($attributes);

                return $template->refresh();
            }

            return $user->allocationTemplates()->create([
                ...$attributes,
                'is_active' => true,
            ]);
        });
    }
}
