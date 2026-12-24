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
        Schema::create('notification_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('period_id')->nullable();
            $table->string('notification_type', 40);
            $table->string('dedupe_key', 120);
            $table->timestamp('sent_at');
            $table->timestamps();

            $table->foreign(['user_id', 'period_id'])
                ->references(['user_id', 'id'])
                ->on('periods')
                ->cascadeOnDelete();
            $table->index(['user_id', 'notification_type', 'sent_at']);
        });

        DB::statement("ALTER TABLE notification_deliveries ADD CONSTRAINT notification_deliveries_type_check CHECK (notification_type IN ('weekly_balance_check', 'unpaid_bills', 'budget_threshold', 'period_summary', 'payday_reminder'))");
        DB::statement('ALTER TABLE notification_deliveries ADD CONSTRAINT notification_deliveries_dedupe_key_check CHECK (char_length(trim(dedupe_key)) > 0)');
        DB::statement('CREATE UNIQUE INDEX notification_deliveries_unique_with_period ON notification_deliveries (user_id, period_id, notification_type, dedupe_key) WHERE period_id IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX notification_deliveries_unique_without_period ON notification_deliveries (user_id, notification_type, dedupe_key) WHERE period_id IS NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_deliveries');
    }
};
