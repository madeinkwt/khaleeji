<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('otp_codes', function (Blueprint $t) {
            $t->id();
            $t->string('phone', 20)->index();
            $t->string('code_hash');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('expires_at');
            $t->timestamp('used_at')->nullable();
            $t->timestamps();
        });

        Schema::create('areas', function (Blueprint $t) {
            $t->id();
            $t->string('governorate_ar');
            $t->string('governorate_en');
            $t->string('name_ar');
            $t->string('name_en');
            $t->decimal('delivery_fee', 8, 3)->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('addresses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('area_id')->constrained();
            $t->string('label')->nullable();
            $t->string('type', 20)->default('house'); // house, apartment, office
            $t->string('block', 20);
            $t->string('street', 100);
            $t->string('avenue', 50)->nullable();
            $t->string('building', 50);
            $t->string('floor', 20)->nullable();
            $t->string('apartment', 20)->nullable();
            $t->text('notes')->nullable();
            $t->boolean('is_default')->default(false);
            $t->timestamps();
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('name_ar');
            $t->string('name_en');
            $t->string('icon', 30)->default('bottle');
            $t->unsignedInteger('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained();
            $t->string('name_ar');
            $t->string('name_en');
            $t->string('pack_ar')->nullable();
            $t->string('pack_en')->nullable();
            $t->text('description_ar')->nullable();
            $t->text('description_en')->nullable();
            $t->decimal('price', 8, 3);
            $t->decimal('old_price', 8, 3)->nullable();
            $t->string('image')->nullable();
            $t->string('shape', 20)->default('carton'); // carton, gallon, bottle, cup
            $t->boolean('mosque_eligible')->default(false);
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('mosques', function (Blueprint $t) {
            $t->id();
            $t->foreignId('area_id')->constrained();
            $t->string('name_ar');
            $t->string('name_en');
            $t->string('address')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('mosque_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('area_id')->nullable()->constrained()->nullOnDelete();
            $t->string('mosque_name');
            $t->string('block')->nullable();
            $t->string('street')->nullable();
            $t->text('notes')->nullable();
            $t->string('status', 20)->default('pending'); // pending, approved, rejected
            $t->timestamps();
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('number')->unique();
            $t->foreignId('user_id')->constrained();
            $t->string('destination', 20)->default('home'); // home, mosque
            $t->foreignId('address_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('mosque_id')->nullable()->constrained()->nullOnDelete();
            $t->text('address_snapshot')->nullable();
            $t->string('status', 20)->default('pending'); // pending, confirmed, out_for_delivery, delivered, cancelled
            $t->string('payment_method', 20); // wallet, knet, card, apple_pay
            $t->string('payment_status', 20)->default('unpaid'); // unpaid, paid, failed, refunded
            $t->decimal('subtotal', 10, 3);
            $t->decimal('delivery_fee', 8, 3)->default(0);
            $t->decimal('discount', 8, 3)->default(0);
            $t->unsignedInteger('points_redeemed')->default(0);
            $t->unsignedInteger('points_earned')->default(0);
            $t->decimal('total', 10, 3);
            $t->date('delivery_date')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->unsignedInteger('quantity');
            $t->decimal('unit_price', 8, 3);
            $t->decimal('total', 10, 3);
            $t->timestamps();
        });

        Schema::create('wallet_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('type', 20); // topup, payment, refund, adjustment
            $t->decimal('amount', 10, 3); // signed
            $t->decimal('balance_after', 10, 3);
            $t->string('payment_method', 20)->nullable();
            $t->string('reference')->nullable();
            $t->string('description')->nullable();
            $t->timestamps();
        });

        Schema::create('point_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->integer('points'); // signed
            $t->unsignedInteger('balance_after');
            $t->string('reason', 30); // order, redeem, adjustment
            $t->string('reference')->nullable();
            $t->timestamps();
        });

        Schema::create('packages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained();
            $t->string('name_ar');
            $t->string('name_en');
            $t->text('description_ar')->nullable();
            $t->text('description_en')->nullable();
            $t->string('period', 20)->default('yearly'); // monthly, yearly
            $t->unsignedInteger('deliveries'); // deliveries per period
            $t->unsignedInteger('quantity_per_delivery');
            $t->decimal('price', 10, 3);
            $t->decimal('old_price', 10, 3)->nullable();
            $t->boolean('mosque_eligible')->default(false);
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('package_id')->constrained();
            $t->string('destination', 20)->default('home');
            $t->foreignId('address_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('mosque_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status', 20)->default('active'); // active, paused, cancelled, expired
            $t->boolean('auto_renew')->default(true);
            $t->unsignedInteger('deliveries_left');
            $t->date('starts_at');
            $t->date('ends_at');
            $t->date('next_delivery_at')->nullable();
            $t->decimal('price_paid', 10, 3);
            $t->string('payment_method', 20);
            $t->timestamps();
        });

        Schema::create('coupon_books', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained();
            $t->string('name_ar');
            $t->string('name_en');
            $t->unsignedInteger('coupons'); // number of coupons in the book
            $t->unsignedInteger('bonus_coupons')->default(0);
            $t->decimal('price', 10, 3);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('user_coupons', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('coupon_book_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->unsignedInteger('total');
            $t->unsignedInteger('remaining');
            $t->string('source', 20)->default('ecoupon'); // ecoupon, paper
            $t->string('payment_method', 20)->nullable();
            $t->decimal('price_paid', 10, 3)->default(0);
            $t->timestamps();
        });

        Schema::create('paper_coupons', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->foreignId('product_id')->constrained();
            $t->unsignedInteger('coupons')->default(1);
            $t->foreignId('redeemed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('redeemed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('banners', function (Blueprint $t) {
            $t->id();
            $t->string('tag_ar')->nullable();
            $t->string('tag_en')->nullable();
            $t->string('title_ar');
            $t->string('title_en');
            $t->string('button_ar')->nullable();
            $t->string('button_en')->nullable();
            $t->string('link')->nullable();
            $t->string('image')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('faqs', function (Blueprint $t) {
            $t->id();
            $t->string('question_ar');
            $t->string('question_en');
            $t->text('answer_ar');
            $t->text('answer_en');
            $t->unsignedInteger('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['settings','faqs','banners','paper_coupons','user_coupons','coupon_books','subscriptions','packages',
            'point_transactions','wallet_transactions','order_items','orders','mosque_requests','mosques','products',
            'categories','addresses','areas','otp_codes'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
