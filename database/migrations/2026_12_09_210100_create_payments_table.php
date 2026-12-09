<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('purpose', 20); // order, topup, subscription, coupon_book
            $t->json('payload')->nullable(); // what to fulfil once paid
            $t->decimal('amount', 10, 3);
            $t->string('method', 20); // knet, card, apple_pay
            $t->string('gateway', 30)->default('demo');
            $t->string('status', 20)->default('pending'); // pending, paid, failed
            $t->string('gateway_reference')->nullable();
            $t->string('result_type')->nullable();
            $t->unsignedBigInteger('result_id')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
