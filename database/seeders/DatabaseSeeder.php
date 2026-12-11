<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Banner;
use App\Models\Category;
use App\Models\CouponBook;
use App\Models\Faq;
use App\Models\Mosque;
use App\Models\Offer;
use App\Models\Package;
use App\Models\Product;
use App\Models\PromoNotification;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Starter data so the app is usable on day one. Prices are placeholders
 * to be replaced from the admin panel.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! User::where('is_admin', true)->exists()) {
            $password = env('ADMIN_PASSWORD') ?: Str::password(16);
            User::create([
                'name' => 'Admin',
                'email' => env('ADMIN_EMAIL', 'admin@nrunited.com'),
                'password' => $password,
                'is_admin' => true,
            ]);
            $line = 'Admin login: '.env('ADMIN_EMAIL', 'admin@nrunited.com')." / {$password}";
            if (env('ADMIN_PASSWORD')) {
                $this->command?->info('Admin user created: '.env('ADMIN_EMAIL', 'admin@nrunited.com'));
            } else {
                // Read this once in cPanel File Manager, then delete the file. Never printed to logs.
                file_put_contents(storage_path('admin-password.txt'), $line.PHP_EOL);
                $this->command?->info('Admin login written to storage/admin-password.txt');
            }
        }

        $areas = [
            ['العاصمة', 'Capital', [['الشرق', 'Sharq'], ['الدسمة', 'Dasma'], ['الدعية', 'Daiya'], ['كيفان', 'Kaifan'], ['الشامية', 'Shamiya'], ['الروضة', 'Rawda'], ['العديلية', 'Adailiya'], ['الخالدية', 'Khaldiya'], ['القادسية', 'Qadsiya'], ['اليرموك', 'Yarmouk'], ['المنصورية', 'Mansouriya'], ['الفيحاء', 'Faiha'], ['النزهة', 'Nuzha'], ['قرطبة', 'Qurtuba'], ['السرة', 'Surra'], ['الشويخ', 'Shuwaikh']]],
            ['حولي', 'Hawalli', [['حولي', 'Hawalli'], ['السالمية', 'Salmiya'], ['الجابرية', 'Jabriya'], ['الرميثية', 'Rumaithiya'], ['بيان', 'Bayan'], ['مشرف', 'Mishref'], ['سلوى', 'Salwa'], ['الشعب', 'Shaab'], ['الزهراء', 'Zahra'], ['الصديق', 'Siddiq'], ['حطين', 'Hittin'], ['السلام', 'Salam']]],
            ['الفروانية', 'Farwaniya', [['الفروانية', 'Farwaniya'], ['خيطان', 'Khaitan'], ['العارضية', 'Ardiya'], ['الرابية', 'Rabiya'], ['الأندلس', 'Andalus'], ['الرحاب', 'Rehab'], ['العمرية', 'Omariya'], ['إشبيلية', 'Ishbiliya'], ['جليب الشيوخ', 'Jleeb Al-Shuyoukh']]],
            ['مبارك الكبير', 'Mubarak Al-Kabeer', [['مبارك الكبير', 'Mubarak Al-Kabeer'], ['العدان', 'Adan'], ['القرين', 'Qurain'], ['القصور', 'Qusour'], ['صباح السالم', 'Sabah Al-Salem'], ['المسيلة', 'Messila'], ['أبو فطيرة', 'Abu Fatira'], ['الفنيطيس', 'Fnaitees']]],
            ['الأحمدي', 'Ahmadi', [['الأحمدي', 'Ahmadi'], ['الفحيحيل', 'Fahaheel'], ['المنقف', 'Mangaf'], ['أبو حليفة', 'Abu Halifa'], ['الفنطاس', 'Fintas'], ['المهبولة', 'Mahboula'], ['الرقة', 'Riqqa'], ['هدية', 'Hadiya'], ['الصباحية', 'Sabahiya'], ['صباح الأحمد', 'Sabah Al-Ahmad']]],
            ['الجهراء', 'Jahra', [['الجهراء', 'Jahra'], ['سعد العبدالله', 'Saad Al-Abdullah'], ['العيون', 'Oyoun'], ['النسيم', 'Naseem'], ['القصر', 'Qasr'], ['الواحة', 'Waha'], ['تيماء', 'Taima']]],
        ];
        if (! Area::exists()) {
            foreach ($areas as [$govAr, $govEn, $list]) {
                foreach ($list as [$ar, $en]) {
                    Area::create(['governorate_ar' => $govAr, 'governorate_en' => $govEn, 'name_ar' => $ar, 'name_en' => $en, 'delivery_fee' => 0]);
                }
            }
        }

        if (! Category::exists()) {
            $cartons = Category::create(['slug' => 'cartons', 'name_ar' => 'كراتين', 'name_en' => 'Cartons', 'icon' => 'bottle', 'sort' => 1]);
            $gallons = Category::create(['slug' => 'gallons', 'name_ar' => 'جالونات', 'name_en' => 'Gallons', 'icon' => 'gallon', 'sort' => 2]);
            $offers = Category::create(['slug' => 'offers', 'name_ar' => 'العروض', 'name_en' => 'Offers', 'icon' => 'tag', 'sort' => 3]);

            $p = fn ($cat, $ar, $en, $packAr, $packEn, $price, $old, $shape, $mosque, $featured, $sort) => Product::create([
                'category_id' => $cat->id, 'name_ar' => $ar, 'name_en' => $en, 'pack_ar' => $packAr, 'pack_en' => $packEn,
                'price' => $price, 'old_price' => $old, 'shape' => $shape, 'mosque_eligible' => $mosque, 'is_featured' => $featured, 'sort' => $sort,
            ]);
            $p($cartons, '٢٠٠ مل', '200 ml', 'كرتون × ٤٨', 'Carton × 48', 1.250, null, 'carton', true, true, 1);
            $p($cartons, '٣٣٠ مل', '330 ml', 'كرتون × ٢٤', 'Carton × 24', 1.000, null, 'carton', true, true, 2);
            $p($cartons, '٥٠٠ مل', '500 ml', 'كرتون × ٢٤', 'Carton × 24', 1.150, null, 'carton', true, false, 3);
            $p($cartons, '١.٥ لتر', '1.5 L', 'كرتون × ١٢', 'Carton × 12', 1.200, null, 'bottle', false, false, 4);
            $gallon = $p($gallons, 'جالون ٥ جالون', '5-gallon bottle', 'تعبئة', 'Refill', 0.750, null, 'gallon', false, true, 5);
            $p($gallons, 'جالون جديد مع الماء', 'New 5-gallon with water', 'قارورة + تعبئة', 'Bottle + refill', 2.500, null, 'gallon', false, false, 6);
            $p($offers, '٢٥ كرتون ٢٠٠ مل', '25 cartons 200 ml', 'كرتون × ٤٨', 'Carton × 48', 28.000, 31.250, 'carton', true, true, 7);
            $p($offers, '١٠ كراتين ٣٣٠ مل', '10 cartons 330 ml', 'كرتون × ٢٤', 'Carton × 24', 9.000, 10.000, 'carton', true, false, 8);

            $small = Product::where('name_en', '200 ml')->first();
            Package::create(['product_id' => $gallon->id, 'name_ar' => 'باقة الجالونات السنوية', 'name_en' => 'Yearly gallon package', 'period' => 'yearly', 'deliveries' => 12, 'quantity_per_delivery' => 4, 'price' => 32.000, 'old_price' => 36.000, 'sort' => 1,
                'description_ar' => '٤ جالونات تصلك كل شهر لمدة سنة', 'description_en' => '4 gallons delivered every month for a year']);
            Package::create(['product_id' => $small->id, 'name_ar' => 'باقة المسجد السنوية', 'name_en' => 'Yearly mosque package', 'period' => 'yearly', 'deliveries' => 12, 'quantity_per_delivery' => 5, 'price' => 70.000, 'mosque_eligible' => true, 'sort' => 2,
                'description_ar' => '٥ كراتين ٢٠٠ مل تصل المسجد كل شهر', 'description_en' => '5 cartons of 200 ml delivered to the mosque every month']);
            Package::create(['product_id' => $small->id, 'name_ar' => 'باقة شهرية', 'name_en' => 'Monthly package', 'period' => 'monthly', 'deliveries' => 4, 'quantity_per_delivery' => 2, 'price' => 9.500, 'mosque_eligible' => true, 'sort' => 3,
                'description_ar' => 'كرتونين كل أسبوع', 'description_en' => 'Two cartons every week']);

            CouponBook::create(['product_id' => $gallon->id, 'name_ar' => 'دفتر ٢٠ جالون', 'name_en' => '20-gallon book', 'coupons' => 20, 'bonus_coupons' => 2, 'price' => 15.000]);
            CouponBook::create(['product_id' => $gallon->id, 'name_ar' => 'دفتر ٥٠ جالون', 'name_en' => '50-gallon book', 'coupons' => 50, 'bonus_coupons' => 8, 'price' => 37.500]);
        }

        if (! Mosque::exists()) {
            $mosques = [['Salmiya', 'مسجد السالمية الكبير', 'Salmiya Grand Mosque'], ['Jabriya', 'مسجد الجابرية', 'Jabriya Mosque'], ['Rumaithiya', 'مسجد الرميثية', 'Rumaithiya Mosque'],
                ['Kaifan', 'مسجد كيفان', 'Kaifan Mosque'], ['Fahaheel', 'مسجد الفحيحيل', 'Fahaheel Mosque'], ['Jahra', 'مسجد الجهراء', 'Jahra Mosque']];
            foreach ($mosques as [$area, $ar, $en]) {
                Mosque::create(['area_id' => Area::where('name_en', $area)->value('id'), 'name_ar' => $ar.' (مثال)', 'name_en' => $en.' (sample)']);
            }
        }

        if (! Banner::exists()) {
            Banner::create(['tag_ar' => 'عرض الشتاء', 'tag_en' => 'Winter offer', 'title_ar' => "خزّن مياهك\nواستلمها لبيتك", 'title_en' => "Stock up on water,\ndelivered home", 'link' => '/shop?category=offers']);
        }

        if (! Faq::exists()) {
            $faqs = [
                ['كم يستغرق التوصيل؟', 'How long does delivery take?', 'نوصل الطلبات خلال ٢٤ ساعة في أغلب مناطق الكويت.', 'Most orders arrive within 24 hours across Kuwait.'],
                ['كيف أوصل ماء لمسجد؟', 'How do I send water to a mosque?', 'اختر منتجات المساجد ثم اختر المسجد عند إتمام الطلب. إذا لم تجد المسجد يمكنك طلب إضافته.', 'Pick mosque products, then choose the mosque at checkout. If it is not listed, ask us to add it.'],
                ['كيف تعمل النقاط؟', 'How do points work?', 'تكسب ١٠ نقاط عن كل دينار، وكل ٢٠٠ نقطة تساوي دينار خصم على طلبك.', 'You earn 10 points per KWD, and every 200 points is KWD 1 off your order.'],
                ['هل رصيد المحفظة قابل للاسترداد؟', 'Can I get my wallet balance back?', 'رصيد المحفظة غير قابل للاسترداد، ويُستخدم للطلبات وتجديد الاشتراكات.', 'Wallet balance is non-refundable and is used for orders and subscription renewals.'],
            ];
            foreach ($faqs as $i => [$qa, $qe, $aa, $ae]) {
                Faq::create(['question_ar' => $qa, 'question_en' => $qe, 'answer_ar' => $aa, 'answer_en' => $ae, 'sort' => $i]);
            }
        }

        if (! PromoNotification::exists()) {
            PromoNotification::create([
                'title_ar' => 'أهلاً بك في خليجي',
                'title_en' => 'Welcome to Khaleeji',
                'body_ar' => 'اطلب مياهك وسنوصلها إلى باب بيتك.',
                'body_en' => 'Order your water and we will bring it to your door.',
                'link' => '/shop',
            ]);
        }

        if (! Offer::exists()) {
            $products = Product::active()->orderBy('sort')->take(2)->get();
            if ($products->isNotEmpty()) {
                $offer = Offer::create([
                    'name_ar' => 'عرض العائلة',
                    'name_en' => 'Family offer',
                    'description_ar' => 'أكثر من منتج في طلب واحد',
                    'description_en' => 'More than one product in a single order',
                ]);
                foreach ($products as $product) {
                    $offer->items()->create(['product_id' => $product->id, 'quantity' => 1]);
                }
            }
        }
    }
}
