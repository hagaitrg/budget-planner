<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Actions\Notifications\GetOrCreateNotificationPreference;
use App\Actions\Notifications\UpdateNotificationPreference;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\NotificationPreferenceUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class NotificationPreferenceController extends Controller
{
    public function edit(Request $request, GetOrCreateNotificationPreference $getPreference): Response
    {
        $user = $request->user();
        $preference = $getPreference->handle($user);

        Gate::authorize('view', $preference);

        return Inertia::render('settings/Notifications', [
            'preference' => [
                'weekly_balance_check_enabled' => $preference->weekly_balance_check_enabled,
                'weekly_balance_check_day' => $preference->weekly_balance_check_day,
                'weekly_balance_check_hour' => $preference->weekly_balance_check_hour,
                'unpaid_bills_enabled' => $preference->unpaid_bills_enabled,
                'budget_threshold_enabled' => $preference->budget_threshold_enabled,
                'period_summary_enabled' => $preference->period_summary_enabled,
                'payday_reminder_enabled' => $preference->payday_reminder_enabled,
                'payday_day' => $preference->payday_day,
                'include_amounts_in_email' => $preference->include_amounts_in_email,
            ],
            'timezone' => $user->timezone,
        ]);
    }

    public function update(
        NotificationPreferenceUpdateRequest $request,
        GetOrCreateNotificationPreference $getPreference,
        UpdateNotificationPreference $updatePreference,
    ): RedirectResponse {
        $user = $request->user();
        $preference = $getPreference->handle($user);

        Gate::authorize('update', $preference);

        /**
         * @var array{
         *     weekly_balance_check_enabled: bool,
         *     weekly_balance_check_day: int,
         *     weekly_balance_check_hour: int,
         *     unpaid_bills_enabled: bool,
         *     budget_threshold_enabled: bool,
         *     period_summary_enabled: bool,
         *     payday_reminder_enabled: bool,
         *     payday_day: int|null,
         *     include_amounts_in_email: bool,
         * } $validated
         */
        $validated = [
            'weekly_balance_check_enabled' => $request->boolean('weekly_balance_check_enabled'),
            'weekly_balance_check_day' => $request->integer('weekly_balance_check_day'),
            'weekly_balance_check_hour' => $request->integer('weekly_balance_check_hour'),
            'unpaid_bills_enabled' => $request->boolean('unpaid_bills_enabled'),
            'budget_threshold_enabled' => $request->boolean('budget_threshold_enabled'),
            'period_summary_enabled' => $request->boolean('period_summary_enabled'),
            'payday_reminder_enabled' => $request->boolean('payday_reminder_enabled'),
            'payday_day' => $request->filled('payday_day') ? $request->integer('payday_day') : null,
            'include_amounts_in_email' => $request->boolean('include_amounts_in_email'),
        ];

        $updatePreference->handle($user, $validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengaturan notifikasi email disimpan.']);

        return to_route('notifications.edit');
    }
}
