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
        Schema::create('allocation_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('type', 20);
            $table->bigInteger('value')->default(0);
            $table->boolean('is_bill')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'id']);
            $table->index(['user_id', 'is_active', 'sort_order']);
        });

        DB::statement("ALTER TABLE allocation_templates ADD CONSTRAINT allocation_templates_type_check CHECK (type IN ('fixed', 'percent', 'remainder'))");
        DB::statement("ALTER TABLE allocation_templates ADD CONSTRAINT allocation_templates_value_check CHECK ((type = 'fixed' AND value >= 0) OR (type = 'percent' AND value >= 0 AND value <= 10000) OR (type = 'remainder' AND value = 0))");
        DB::statement("CREATE UNIQUE INDEX allocation_templates_one_active_remainder_per_user ON allocation_templates (user_id) WHERE type = 'remainder' AND is_active = true");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('allocation_templates');
    }
};
