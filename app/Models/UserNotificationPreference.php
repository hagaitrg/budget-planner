<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\UserNotificationPreferenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property bool $weekly_balance_check_enabled
 * @property int $weekly_balance_check_day
 * @property int $weekly_balance_check_hour
 * @property bool $unpaid_bills_enabled
 * @property bool $budget_threshold_enabled
 * @property bool $period_summary_enabled
 * @property bool $payday_reminder_enabled
 * @property int|null $payday_day
 * @property bool $include_amounts_in_email
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 */
#[Fillable([
    'weekly_balance_check_enabled',
    'weekly_balance_check_day',
    'weekly_balance_check_hour',
    'unpaid_bills_enabled',
    'budget_threshold_enabled',
    'period_summary_enabled',
    'payday_reminder_enabled',
    'payday_day',
    'include_amounts_in_email',
])]
class UserNotificationPreference extends Model
{
    /** @use HasFactory<UserNotificationPreferenceFactory> */
    use HasFactory;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'weekly_balance_check_enabled' => false,
        'weekly_balance_check_day' => 0,
        'weekly_balance_check_hour' => 19,
        'unpaid_bills_enabled' => false,
        'budget_threshold_enabled' => false,
        'period_summary_enabled' => false,
        'payday_reminder_enabled' => false,
        'payday_day' => null,
        'include_amounts_in_email' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weekly_balance_check_enabled' => 'boolean',
            'weekly_balance_check_day' => 'integer',
            'weekly_balance_check_hour' => 'integer',
            'unpaid_bills_enabled' => 'boolean',
            'budget_threshold_enabled' => 'boolean',
            'period_summary_enabled' => 'boolean',
            'payday_reminder_enabled' => 'boolean',
            'payday_day' => 'integer',
            'include_amounts_in_email' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
