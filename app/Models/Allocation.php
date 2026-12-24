<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AllocationType;
use Carbon\CarbonImmutable;
use Database\Factories\AllocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property int $period_id
 * @property int $template_id
 * @property string $name
 * @property AllocationType $type
 * @property int $value
 * @property int $planned_amount
 * @property bool $is_bill
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 * @property-read Period|null $period
 * @property-read AllocationTemplate $template
 * @property-read Collection<int, Transaction> $transactions
 */
#[Fillable(['period_id', 'template_id', 'name', 'type', 'value', 'planned_amount', 'is_bill', 'sort_order'])]
class Allocation extends Model
{
    /** @use HasFactory<AllocationFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_id' => 'integer',
            'template_id' => 'integer',
            'type' => AllocationType::class,
            'value' => 'integer',
            'planned_amount' => 'integer',
            'is_bill' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Period, $this>
     */
    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    /**
     * @return BelongsTo<AllocationTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(AllocationTemplate::class, 'template_id');
    }

    /**
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
