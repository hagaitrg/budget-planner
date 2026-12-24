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
        Schema::create('periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->bigInteger('salary');
            $table->bigInteger('opening_balance')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'id']);
            $table->index(['user_id', 'start_date']);
        });

        DB::statement('ALTER TABLE periods ADD CONSTRAINT periods_salary_check CHECK (salary > 0)');
        DB::statement('ALTER TABLE periods ADD CONSTRAINT periods_date_range_check CHECK (end_date IS NULL OR end_date >= start_date)');
        DB::statement('CREATE UNIQUE INDEX periods_one_active_per_user ON periods (user_id) WHERE end_date IS NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('periods');
    }
};
