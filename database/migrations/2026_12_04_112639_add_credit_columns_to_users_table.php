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
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('plan_credits')->default(0)->after('trial_ends_at');
            $table->integer('purchased_credits')->default(0)->after('plan_credits');
            $table->timestamp('trial_credits_granted_at')->nullable()->after('purchased_credits');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['plan_credits', 'purchased_credits', 'trial_credits_granted_at']);
        });
    }
};
