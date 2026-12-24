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
        Schema::create('allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('period_id');
            $table->unsignedBigInteger('template_id');
            $table->string('name', 100);
            $table->string('type', 20);
            $table->bigInteger('value')->default(0);
            $table->bigInteger('planned_amount');
            $table->boolean('is_bill')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'id']);
            $table->unique(['period_id', 'template_id']);
            $table->foreign(['user_id', 'period_id'])
                ->references(['user_id', 'id'])
                ->on('periods')
                ->cascadeOnDelete();
            $table->foreign(['user_id', 'template_id'])
                ->references(['user_id', 'id'])
                ->on('allocation_templates')
                ->cascadeOnDelete();
            $table->index(['period_id', 'sort_order']);
        });

        DB::statement("ALTER TABLE allocations ADD CONSTRAINT allocations_type_check CHECK (type IN ('fixed', 'percent', 'remainder'))");
        DB::statement('ALTER TABLE allocations ADD CONSTRAINT allocations_planned_amount_check CHECK (planned_amount >= 0)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('allocations');
    }
};
