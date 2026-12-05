<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settle_customers', function (Blueprint $table) {
            $table->id();
            $table->morphs('billable');
            $table->string('customer_code')->unique();
            $table->string('email');
            $table->string('authorization_code')->nullable();
            $table->string('card_brand')->nullable();
            $table->string('card_last_four', 4)->nullable();
            $table->string('card_expiry', 7)->nullable();
            $table->timestamps();
        });

        Schema::create('settle_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->morphs('billable');
            $table->string('type');
            $table->string('subscription_code')->nullable()->unique();
            $table->string('email_token')->nullable();
            $table->string('plan_code');
            $table->string('status');
            $table->unsignedBigInteger('amount')->nullable();
            $table->string('currency', 3)->nullable();
            $table->timestamp('next_payment_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();

            $table->index(['billable_type', 'billable_id', 'type']);
        });

        Schema::create('settle_payments', function (Blueprint $table) {
            $table->id();
            $table->nullableMorphs('billable');
            $table->foreignId('subscription_id')->nullable()->constrained('settle_subscriptions')->nullOnDelete();
            $table->string('reference')->unique();
            $table->unsignedBigInteger('paystack_id')->nullable();
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3);
            $table->string('status');
            $table->string('description')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('settle_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('event');
            $table->string('fingerprint')->unique();
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settle_webhook_events');
        Schema::dropIfExists('settle_payments');
        Schema::dropIfExists('settle_subscriptions');
        Schema::dropIfExists('settle_customers');
    }
};
