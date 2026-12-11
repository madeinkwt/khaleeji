<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_admin_pages_load(): void
    {
        $admin = User::where('is_admin', true)->first();
        $customer = User::create(['phone' => '96555551234', 'name' => 'Test']);
        $address = $customer->addresses()->create(['area_id' => 1, 'block' => '1', 'street' => '2', 'building' => '3']);
        $order = Order::create(['number' => 'KHTEST', 'user_id' => $customer->id, 'address_id' => $address->id, 'payment_method' => 'knet', 'subtotal' => 1, 'total' => 1, 'status' => 'confirmed']);
        $order->items()->create(['name' => 'x', 'quantity' => 1, 'unit_price' => 1, 'total' => 1]);

        $this->actingAs($admin);
        $paths = ['/admin', '/admin/orders', "/admin/orders/{$order->id}/edit"];
        foreach (['products', 'categories', 'areas', 'mosques', 'mosque-requests', 'packages', 'subscriptions', 'coupon-books', 'paper-coupons', 'banners', 'faqs', 'users', 'wallet-transactions', 'promo-notifications', 'offers', 'certifications'] as $r) {
            $paths[] = "/admin/$r";
        }
        foreach (['products', 'categories', 'areas', 'mosques', 'packages', 'coupon-books', 'paper-coupons', 'banners', 'faqs', 'users', 'promo-notifications', 'offers', 'certifications'] as $r) {
            $paths[] = "/admin/$r/create";
        }
        $paths[] = '/admin/settings';
        $paths[] = '/admin/products/1/edit';
        $paths[] = "/admin/users/{$customer->id}/edit";
        foreach ($paths as $path) {
            $this->get($path)->assertOk();
        }

        $this->actingAs($customer)->get('/admin')->assertForbidden();
    }

    public function test_customer_pages_load_for_guest(): void
    {
        foreach (['/', '/home', '/shop', '/shop?for=mosque', '/cart', '/packages', '/coupons', '/offers', '/notifications', '/terms', '/faq', '/login'] as $path) {
            $this->get($path)->assertOk();
        }
        $this->get('/checkout')->assertRedirect('/login');
    }
}
