<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('balance_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('period_id');
            $table->bigInteger('actual_balance');
            $table->bigInteger('expected_balance');
            $table->timestamp('checked_at');
            $table->timestamps();

            $table->foreign(['user_id', 'period_id'])
                ->references(['user_id', 'id'])
                ->on('periods')
                ->cascadeOnDelete();
            $table->index(['period_id', 'checked_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('balance_checks');
    }
};
