<?php

declare(strict_types=1);

namespace App\Actions\Notifications;

use App\Models\User;
use App\Models\UserNotificationPreference;

final class UpdateNotificationPreference
{
    public function __construct(
        private GetOrCreateNotificationPreference $getOrCreatePreference,
    ) {}

    /**
     * @param  array{
     *     weekly_balance_check_enabled: bool,
     *     weekly_balance_check_day: int,
     *     weekly_balance_check_hour: int,
     *     unpaid_bills_enabled: bool,
     *     budget_threshold_enabled: bool,
     *     period_summary_enabled: bool,
     *     payday_reminder_enabled: bool,
     *     payday_day: int|null,
     *     include_amounts_in_email: bool,
     * }  $data
     */
    public function handle(User $user, array $data): UserNotificationPreference
    {
        $preference = $this->getOrCreatePreference->handle($user);

        $preference->update([
            'weekly_balance_check_enabled' => $data['weekly_balance_check_enabled'],
            'weekly_balance_check_day' => $data['weekly_balance_check_day'],
            'weekly_balance_check_hour' => $data['weekly_balance_check_hour'],
            'unpaid_bills_enabled' => $data['unpaid_bills_enabled'],
            'budget_threshold_enabled' => $data['budget_threshold_enabled'],
            'period_summary_enabled' => $data['period_summary_enabled'],
            'payday_reminder_enabled' => $data['payday_reminder_enabled'],
            'payday_day' => $data['payday_day'],
            'include_amounts_in_email' => $data['include_amounts_in_email'],
        ]);

        return $preference->refresh();
    }
}
