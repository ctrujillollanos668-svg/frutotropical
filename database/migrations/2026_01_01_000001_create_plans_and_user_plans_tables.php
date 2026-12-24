<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 15, 2);
            $table->decimal('daily_percentage', 8, 2);
            $table->unsignedInteger('duration_days');
            $table->decimal('max_return', 15, 2);
            $table->string('badge', 60)->nullable();
            $table->unsignedInteger('stock')->nullable();
            $table->boolean('status')->default(true)->index();
            $table->boolean('show_on_home')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('user_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->decimal('invested_amount', 15, 2);
            $table->decimal('daily_earning', 15, 2);
            $table->decimal('earned_so_far', 15, 2)->default(0);
            $table->decimal('max_earning', 15, 2);
            $table->timestamp('last_claimed_at')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_plans');
        Schema::dropIfExists('plans');
    }
};
