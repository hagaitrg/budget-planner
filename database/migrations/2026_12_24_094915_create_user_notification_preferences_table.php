<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('user_notification_preferences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('weekly_balance_check_enabled')->default(false);
            $table->unsignedSmallInteger('weekly_balance_check_day')->default(0);
            $table->unsignedSmallInteger('weekly_balance_check_hour')->default(19);
            $table->boolean('unpaid_bills_enabled')->default(false);
            $table->boolean('budget_threshold_enabled')->default(false);
            $table->boolean('period_summary_enabled')->default(false);
            $table->boolean('payday_reminder_enabled')->default(false);
            $table->unsignedSmallInteger('payday_day')->nullable();
            $table->boolean('include_amounts_in_email')->default(false);
            $table->timestamps();
        });

        DB::statement('ALTER TABLE user_notification_preferences ADD CONSTRAINT user_notification_preferences_weekly_day_check CHECK (weekly_balance_check_day BETWEEN 0 AND 6)');
        DB::statement('ALTER TABLE user_notification_preferences ADD CONSTRAINT user_notification_preferences_weekly_hour_check CHECK (weekly_balance_check_hour BETWEEN 0 AND 23)');
        DB::statement('ALTER TABLE user_notification_preferences ADD CONSTRAINT user_notification_preferences_payday_day_check CHECK (payday_day IS NULL OR (payday_day BETWEEN 1 AND 31))');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_notification_preferences');
    }
};
