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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('period_id');
            $table->unsignedBigInteger('allocation_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('type', 20);
            $table->bigInteger('amount');
            $table->string('payment_method', 20)->nullable();
            $table->date('occurred_on');
            $table->string('note', 255)->nullable();
            $table->boolean('is_bill_payment')->default(false);
            $table->timestamps();

            $table->foreign(['user_id', 'period_id'])
                ->references(['user_id', 'id'])
                ->on('periods')
                ->cascadeOnDelete();
            $table->foreign(['user_id', 'allocation_id'])
                ->references(['user_id', 'id'])
                ->on('allocations')
                ->cascadeOnDelete();
            $table->foreign(['user_id', 'category_id'])
                ->references(['user_id', 'id'])
                ->on('categories')
                ->cascadeOnDelete();

            $table->index(['user_id', 'period_id', 'occurred_on']);
            $table->index(['period_id', 'allocation_id']);
            $table->index(['period_id', 'category_id']);
        });

        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_type_check CHECK (type IN ('expense', 'income', 'adjustment'))");
        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_payment_method_check CHECK ((type IN ('expense', 'income') AND payment_method IS NOT NULL AND payment_method IN ('qris', 'ewallet', 'transfer', 'cash')) OR (type = 'adjustment' AND (payment_method IS NULL OR payment_method IN ('qris', 'ewallet', 'transfer', 'cash'))))");
        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_amount_check CHECK ((type IN ('expense', 'income') AND amount > 0) OR (type = 'adjustment' AND amount <> 0))");
        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_allocation_check CHECK ((type = 'expense' AND allocation_id IS NOT NULL) OR (type IN ('income', 'adjustment') AND allocation_id IS NULL))");
        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_bill_payment_check CHECK ((NOT is_bill_payment) OR (type = 'expense' AND allocation_id IS NOT NULL))");
        DB::statement('CREATE UNIQUE INDEX transactions_unique_bill_payment ON transactions (allocation_id) WHERE is_bill_payment = true');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
