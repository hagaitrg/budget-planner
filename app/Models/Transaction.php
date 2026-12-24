<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\TransactionType;
use Carbon\CarbonImmutable;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int $period_id
 * @property int|null $allocation_id
 * @property int|null $category_id
 * @property TransactionType $type
 * @property int $amount
 * @property PaymentMethod|null $payment_method
 * @property CarbonImmutable $occurred_on
 * @property string|null $note
 * @property bool $is_bill_payment
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 * @property-read Period|null $period
 * @property-read Allocation|null $allocation
 * @property-read Category|null $category
 */
#[Fillable(['period_id', 'allocation_id', 'category_id', 'type', 'amount', 'payment_method', 'occurred_on', 'note', 'is_bill_payment'])]
class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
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
            'allocation_id' => 'integer',
            'category_id' => 'integer',
            'type' => TransactionType::class,
            'amount' => 'integer',
            'payment_method' => PaymentMethod::class,
            'occurred_on' => 'date',
            'is_bill_payment' => 'boolean',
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
     * @return BelongsTo<Allocation, $this>
     */
    public function allocation(): BelongsTo
    {
        return $this->belongsTo(Allocation::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
