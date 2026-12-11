<?php

namespace Tests\Feature;

use App\Filament\Pages\SiteSettings;
use App\Models\Banner;
use App\Models\Certification;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Package;
use App\Models\Product;
use App\Models\PromoNotification;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class HomeFeedTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_home_shows_the_carousel_offers_packages_and_contact(): void
    {
        Banner::create([
            'tag_en' => 'Second', 'tag_ar' => 'ثاني',
            'title_en' => 'Second banner title', 'title_ar' => 'عنوان البانر الثاني',
            'sort' => 2,
        ]);

        $home = $this->withSession(['locale' => 'en'])->get('/home');
        $home->assertOk();
        $home->assertSee('Stock up on water');
        $home->assertSee('Second banner title');
        $home->assertSee('carousel-dots');
        $home->assertSee('Family offer');
        $home->assertSee('Save 11%');
        $home->assertSee('Promotions');
        $home->assertSee('Coupons');
        $home->assertSee('Terms & Conditions');
        $home->assertSee('Contact details are not set yet');
        $home->assertDontSee('Order again');

        $this->withSession(['locale' => 'ar'])->get('/home')->assertOk()->assertSee('عرض العائلة')->assertSee('وفّر 11٪')->assertSee('عروض مميزة');
    }

    public function test_logged_in_home_can_reorder_a_recent_order(): void
    {
        $user = User::create(['phone' => '96550001111', 'name' => 'Noura']);
        $product = Product::where('name_en', '200 ml')->first();
        $order = Order::create([
            'number' => 'KH-AGAIN', 'user_id' => $user->id, 'payment_method' => 'knet',
            'subtotal' => 2.5, 'total' => 2.5, 'status' => 'delivered',
        ]);
        $order->items()->create([
            'product_id' => $product->id, 'name' => $product->name_en,
            'quantity' => 2, 'unit_price' => $product->price, 'total' => 2.5,
        ]);

        $this->actingAs($user)->withSession(['locale' => 'en'])->get('/home')
            ->assertOk()->assertSee('Order again')->assertSee('KH-AGAIN')->assertSee('Reorder');

        $this->actingAs($user)->post('/orders/KH-AGAIN/reorder')->assertRedirect('/cart');
        $this->assertSame(2, session('cart')[$product->id]);
    }

    public function test_notifications_badge_clears_after_the_list_is_opened(): void
    {
        $this->withSession(['locale' => 'en'])->get('/home')->assertSee('>1<', false);
        $this->get('/notifications')->assertOk()->assertSee('Welcome to Khaleeji');
        $this->get('/home')->assertDontSee('>1<', false);
    }

    public function test_terms_follow_the_locale_and_store_badges_stay_hidden(): void
    {
        Setting::put('terms_en', 'English terms body');
        Setting::put('terms_ar', 'نص الشروط');
        Setting::put('support_phone', '96522221111');
        Setting::put('support_email', 'hello@khaleeji.test');

        $this->withSession(['locale' => 'en'])->get('/terms')->assertOk()->assertSee('English terms body');
        $this->withSession(['locale' => 'ar'])->get('/terms')->assertOk()->assertSee('نص الشروط');

        $landing = $this->withSession(['locale' => 'en'])->get('/');
        $landing->assertOk()->assertSee('coming soon')->assertDontSee('App Store')->assertDontSee('Certifications');
        $landing->assertSee('96522221111')->assertSee('hello@khaleeji.test')->assertSee('Terms & Conditions');

        Setting::put('app_store_url', 'https://apps.apple.com/app/khaleeji');
        Certification::create(['name_en' => 'Sample certificate', 'name_ar' => 'شهادة تجريبية']);
        $this->withSession(['locale' => 'en'])->get('/')
            ->assertSee('https://apps.apple.com/app/khaleeji')
            ->assertSee('App Store')
            ->assertSee('Sample certificate')
            ->assertDontSee('coming soon');
    }

    public function test_api_home_offers_packages_and_reorder(): void
    {
        $user = User::create(['phone' => '96550002222', 'name' => 'Hadi']);
        $user->forceFill(['wallet_balance' => 4.5, 'points' => 30])->save();
        $product = Product::where('name_en', '200 ml')->first();
        $order = Order::create([
            'number' => 'KH-API', 'user_id' => $user->id, 'payment_method' => 'knet',
            'subtotal' => 1.25, 'total' => 1.25, 'status' => 'confirmed',
        ]);
        $order->items()->create([
            'product_id' => $product->id, 'name' => '200 ml', 'quantity' => 3,
            'unit_price' => $product->price, 'total' => 3.75,
        ]);

        $guest = $this->getJson('/api/v1/home', ['Accept-Language' => 'en']);
        $guest->assertOk()
            ->assertJsonPath('offers.0.name', 'Family offer')
            ->assertJsonPath('wallet', null)
            ->assertJsonPath('unread_notifications', 0)
            ->assertJsonPath('contact.phone', '');
        $gallon = collect($guest->json('packages'))->firstWhere('name', 'Yearly gallon package');
        $this->assertSame(11, $gallon['save_percent']);
        $this->assertEquals(36, $gallon['compare_total']);

        Sanctum::actingAs($user);
        $this->getJson('/api/v1/home', ['Accept-Language' => 'en'])
            ->assertOk()
            ->assertJsonPath('wallet.balance', 4.5)
            ->assertJsonPath('wallet.points', 30)
            ->assertJsonPath('recent_orders.0.number', 'KH-API')
            ->assertJsonPath('recent_orders.0.can_reorder', true)
            ->assertJsonPath('unread_notifications', 1);

        $this->postJson('/api/v1/orders/KH-API/reorder')
            ->assertOk()
            ->assertJsonPath('added', 3)
            ->assertJsonPath('items.0.product_id', $product->id)
            ->assertJsonPath('items.0.qty', 3);

        $this->getJson('/api/v1/notifications')->assertOk()->assertJsonPath('data.0.title', 'Welcome to Khaleeji')->assertJsonPath('unread', 1);
        $this->postJson('/api/v1/notifications/read-all')->assertOk()->assertJsonPath('unread', 0);
        $this->getJson('/api/v1/notifications')->assertJsonPath('unread', 0)->assertJsonPath('data.0.read', true);

        Setting::put('terms_en', 'Be kind to the bottles.');
        $this->getJson('/api/v1/terms', ['Accept-Language' => 'en'])->assertOk()->assertJsonPath('body', 'Be kind to the bottles.');
    }

    public function test_admin_can_save_contact_terms_and_store_links(): void
    {
        $admin = User::where('is_admin', true)->first();
        $this->actingAs($admin);

        Livewire::test(SiteSettings::class)
            ->set('data.support_phone', '9651800111')
            ->set('data.whatsapp', '9651800111')
            ->set('data.support_email', 'care@khaleeji.test')
            ->set('data.app_store_url', 'https://apps.apple.com/app/id1')
            ->set('data.play_store_url', '')
            ->set('data.terms_en', 'These are the terms.')
            ->set('data.terms_ar', 'هذه الشروط.')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('care@khaleeji.test', Setting::get('support_email'));
        $this->assertSame('These are the terms.', Setting::get('terms_en'));
        $this->assertSame('', Setting::get('play_store_url'));
    }

    public function test_package_save_percent_is_null_when_there_is_no_saving(): void
    {
        $product = Product::first();
        $package = Package::create([
            'product_id' => $product->id, 'name_ar' => 'بدون خصم', 'name_en' => 'No saving',
            'period' => 'monthly', 'deliveries' => 1, 'quantity_per_delivery' => 1, 'price' => $product->price,
        ]);

        $this->assertNull($package->fresh('product')->savePercent());
    }

    public function test_expired_notification_is_hidden_and_an_inactive_offer_is_not_added(): void
    {
        PromoNotification::create([
            'title_ar' => 'قديم', 'title_en' => 'Expired promo', 'body_ar' => 'انتهى', 'body_en' => 'Ended',
            'ends_at' => now()->subDay(),
        ]);
        $this->getJson('/api/v1/notifications', ['Accept-Language' => 'en'])->assertOk()->assertDontSee('Expired promo');

        $offer = Offer::create(['name_ar' => 'متوقف', 'name_en' => 'Paused offer', 'is_active' => false]);
        $offer->items()->create(['product_id' => Product::first()->id, 'quantity' => 1]);
        $this->post('/offers/'.$offer->id.'/add')->assertNotFound();
    }
}
