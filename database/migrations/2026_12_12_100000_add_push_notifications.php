<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('store_notifications', 'category')) Schema::table('store_notifications', function (Blueprint $t) {
            $t->string('category')->default('account');
            $t->string('url')->nullable();
            $t->string('audience_role')->nullable();
            $t->string('event_key')->nullable()->unique();
            $t->index(['user_id', 'read_at']);
        });
        if (! Schema::hasTable('push_subscriptions')) Schema::create('push_subscriptions', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('endpoint_hash', 64)->unique(); $t->text('endpoint');
            $t->text('public_key'); $t->text('auth_token');
            $t->string('session_hash', 64); $t->string('role'); $t->timestamps();
        });
        if (! Schema::hasTable('notification_preferences')) Schema::create('notification_preferences', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('category'); $t->boolean('push')->default(true);
            $t->unique(['user_id', 'category']);
        });
        if (! Schema::hasTable('push_deliveries')) Schema::create('push_deliveries', function (Blueprint $t) {
            $t->id(); $t->foreignId('notification_id')->constrained('store_notifications')->cascadeOnDelete();
            $t->foreignId('subscription_id')->constrained('push_subscriptions')->cascadeOnDelete();
            $t->unsignedTinyInteger('attempts')->default(0); $t->string('status')->default('pending');
            $t->dateTime('available_at'); $t->dateTime('created_at');
            $t->unique(['notification_id', 'subscription_id']);
            $t->index(['status', 'available_at']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('push_deliveries');
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('push_subscriptions');
        Schema::table('store_notifications', function (Blueprint $t) {
            $t->dropIndex(['user_id', 'read_at']);
            $t->dropUnique(['event_key']);
            $t->dropColumn(['category', 'url', 'audience_role', 'event_key']);
        });
    }
};
