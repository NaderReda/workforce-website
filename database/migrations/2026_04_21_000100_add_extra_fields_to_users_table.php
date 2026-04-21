<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone')->nullable()->after('email');
            $table->string('avatar')->nullable()->after('phone');
            $table->string('google_id')->nullable()->unique()->after('avatar');
            $table->string('facebook_id')->nullable()->unique()->after('google_id');
            $table->enum('role', ['admin', 'client', 'worker'])->default('client')->after('facebook_id');
            $table->boolean('is_verified')->default(false)->after('role');
            $table->string('stripe_id')->nullable()->index()->after('is_verified');
            $table->string('pm_type')->nullable()->after('stripe_id');
            $table->string('pm_last_four', 4)->nullable()->after('pm_type');
            $table->timestamp('trial_ends_at')->nullable()->after('pm_last_four');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'phone',
                'avatar',
                'google_id',
                'facebook_id',
                'role',
                'is_verified',
                'stripe_id',
                'pm_type',
                'pm_last_four',
                'trial_ends_at',
            ]);
        });
    }
};
