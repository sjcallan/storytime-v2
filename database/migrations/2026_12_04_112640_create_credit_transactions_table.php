<?php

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
        Schema::create('credit_transactions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('profile_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30);
            $table->integer('plan_amount')->default(0);
            $table->integer('purchased_amount')->default(0);
            $table->unsignedInteger('plan_balance_after');
            $table->integer('purchased_balance_after');
            $table->string('reference')->nullable()->unique();
            $table->nullableUlidMorphs('subject');
            $table->string('description')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('credit_transactions');
    }
};
