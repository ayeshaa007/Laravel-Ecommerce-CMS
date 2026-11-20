<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductDetail;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CategorySeeder::class);

        foreach ($this->products() as $item) {
            $category = Category::where('name', $item['category'])->first();

            $product = Product::firstOrNew([
                'name' => $item['name']
            ]);

            $product->description = $item['description'];
            $product->price = $item['price'];
            $product->quantity = $item['quantity'];
            $product->image = $item['image'];
            $product->category_id = $category->id;
            $product->save();

            $details = ProductDetail::firstOrNew([
                'product_id' => $product->id
            ]);

            $details->brand = $item['brand'];
            $details->colors = $item['colors'];
            $details->full_description = $item['details'];
            $details->save();
        }
    }

    private function products(): array
    {
        return [

            // =========================
            // ELECTRONICS
            // =========================

            [
                'category' => 'Electronics',
                'name' => 'Wireless Earbuds Pro',
                'price' => 7999,
                'quantity' => 40,
                'image' => 'https://images.unsplash.com/photo-1606220945770-b5b6c2c55bf1?w=800&auto=format&fit=crop&q=80',
                'description' => 'True wireless earbuds with active noise cancellation, deep bass and up to 24 hours of battery life with the charging case.',
                'brand' => 'SonicWave',
                'colors' => ['Black', 'White', 'Navy'],
                'details' => 'The Wireless Earbuds Pro combine hybrid active noise cancellation with 10mm dynamic drivers for rich, balanced sound. Each bud lasts 6 hours on a single charge and the compact case adds three more full charges. Touch controls, a transparency mode and IPX5 sweat resistance make them ideal for commuting, workouts and calls.',
            ],

            [
                'category' => 'Electronics',
                'name' => 'Smart Watch Series X',
                'price' => 12499,
                'quantity' => 25,
                'image' => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=800&auto=format&fit=crop&q=80',
                'description' => 'Track your steps, heart rate and sleep with a bright AMOLED display, water resistance and 7-day battery life.',
                'brand' => 'Zenith',
                'colors' => ['Black', 'Silver', 'Rose Gold'],
                'details' => 'Stay on top of your health with continuous heart rate, blood oxygen and sleep tracking on a crisp 1.4 inch AMOLED display. With more than 100 workout modes, built-in GPS and 5ATM water resistance, it keeps up with every activity. Smart notifications and a battery that lasts up to a week keep you connected without constant charging.',
            ],

            [
                'category' => 'Electronics',
                'name' => 'Bluetooth Speaker Mini',
                'price' => 4599,
                'quantity' => 60,
                'image' => 'https://images.unsplash.com/photo-1608043152269-423dbba4e7e1?w=800&auto=format&fit=crop&q=80',
                'description' => 'Pocket-sized portable speaker with powerful 360 degree sound, splash-proof body and 12 hours of playtime.',
                'brand' => 'SonicWave',
                'colors' => ['Black', 'Red', 'Teal'],
                'details' => 'Small enough to fit in your bag yet loud enough to fill a room, this speaker delivers clear highs and punchy bass in every direction. Bluetooth 5.3 gives a stable connection up to 30 metres and the splash-proof shell handles rain, poolside and travel. Pair two speakers together for true stereo sound.',
            ],

            [
                'category' => 'Electronics',
                'name' => 'Wireless Gaming Mouse',
                'price' => 3499,
                'quantity' => 45,
                'image' => 'https://images.unsplash.com/photo-1527814050087-3793815479db?w=800&auto=format&fit=crop&q=80',
                'description' => 'Ergonomic wireless mouse with adjustable DPI, silent clicks and a rechargeable battery for work and play.',
                'brand' => 'Zenith',
                'colors' => ['Black', 'Grey'],
                'details' => 'Designed for long sessions, this mouse has a contoured grip, six programmable buttons and an adjustable sensor from 800 to 6400 DPI. Silent switches keep clicking quiet in offices and libraries, while the 2.4GHz receiver delivers a lag-free connection. A single charge lasts up to 60 hours.',
            ],

            [
                'category' => 'Electronics',
                'name' => 'Portable Power Bank 20000mAh',
                'price' => 4299,
                'quantity' => 50,
                'image' => 'https://plus.unsplash.com/premium_photo-1776277143718-917ebe093a00?w=800&auto=format&fit=crop&q=80',
                'description' => 'High-capacity power bank with fast charging and dual USB ports to keep all your devices powered on the go.',
                'brand' => 'VoltEdge',
                'colors' => ['Black', 'White', 'Blue'],
                'details' => 'Charge a phone four to five times on one full charge of this 20000mAh power bank. Dual USB-A ports and a USB-C port with 22.5W fast charging power three devices at once, and built-in protection guards against overheating and short circuits. A digital display shows the remaining battery at a glance.',
            ],

            // =========================
            // FASHION
            // =========================

            [
                'category' => 'Fashion',
                'name' => 'Classic Cotton T-Shirt',
                'price' => 1499,
                'quantity' => 120,
                'image' => 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=800&auto=format&fit=crop&q=80',
                'description' => 'Soft, breathable 100% cotton t-shirt with a relaxed fit. Perfect for everyday wear in any season.',
                'brand' => 'UrbanThread',
                'colors' => ['White', 'Black', 'Olive', 'Navy'],
                'details' => 'Made from combed 100% cotton, this t-shirt feels soft against the skin and keeps its shape wash after wash. The relaxed cut, reinforced collar and tagless neck make it comfortable from morning to night. Pair it with jeans, shorts or layer it under a jacket.',
            ],

            [
                'category' => 'Fashion',
                'name' => 'Urban Running Sneakers',
                'price' => 6499,
                'quantity' => 35,
                'image' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=800&auto=format&fit=crop&q=80',
                'description' => 'Lightweight sneakers with cushioned soles and breathable mesh upper for all-day comfort.',
                'brand' => 'StrideX',
                'colors' => ['White', 'Grey', 'Black'],
                'details' => 'A breathable knit mesh upper keeps your feet cool while the responsive foam midsole absorbs impact on every step. The rubber outsole grips wet and dry surfaces, and the padded collar locks your heel in place. Equally at home on a morning run or a casual day out.',
            ],

            [
                'category' => 'Fashion',
                'name' => 'Polarized Sunglasses',
                'price' => 2799,
                'quantity' => 50,
                'image' => 'https://images.unsplash.com/photo-1511499767150-a48a237f0083?w=800&auto=format&fit=crop&q=80',
                'description' => 'Stylish UV400 polarized sunglasses with a durable frame that keeps the glare away on sunny days.',
                'brand' => 'Aviora',
                'colors' => ['Black', 'Tortoise', 'Gold'],
                'details' => 'Polarized lenses cut glare from water and roads while UV400 protection shields your eyes from harmful rays. The lightweight, flexible frame stays comfortable all day and resists everyday knocks. Each pair comes with a protective case and cleaning cloth.',
            ],

            [
                'category' => 'Fashion',
                'name' => 'Genuine Leather Wallet',
                'price' => 2299,
                'quantity' => 60,
                'image' => 'https://images.unsplash.com/photo-1627123424574-724758594e93?w=800&auto=format&fit=crop&q=80',
                'description' => 'Slim bifold wallet crafted from genuine leather with multiple card slots and a coin pocket.',
                'brand' => 'UrbanThread',
                'colors' => ['Brown', 'Black', 'Tan'],
                'details' => 'Crafted from full grain leather that develops a rich patina over time, this slim bifold holds eight cards, cash and coins without adding bulk. RFID blocking lining protects your cards from digital theft. Neat stitching and a soft finish make it a gift that lasts for years.',
            ],

            [
                'category' => 'Fashion',
                'name' => 'Canvas Travel Backpack',
                'price' => 3799,
                'quantity' => 40,
                'image' => 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=800&auto=format&fit=crop&q=80',
                'description' => 'Durable water-resistant backpack with a padded laptop sleeve and plenty of room for daily essentials.',
                'brand' => 'StrideX',
                'colors' => ['Khaki', 'Black', 'Navy'],
                'details' => 'This 25 litre backpack fits a 15.6 inch laptop in a padded sleeve, plus books, a bottle and a change of clothes. Water-resistant canvas, strong zips and padded adjustable straps keep it comfortable and protected on commutes, campus days and weekend trips.',
            ],

            // =========================
            // HOME & KITCHEN
            // =========================

            [
                'category' => 'Home & Kitchen',
                'name' => 'Ceramic Coffee Mug Set',
                'price' => 2199,
                'quantity' => 45,
                'image' => 'https://images.unsplash.com/photo-1514228742587-6b1558fcca3d?w=800&auto=format&fit=crop&q=80',
                'description' => 'Set of 4 handcrafted ceramic mugs, microwave and dishwasher safe. Great for coffee, tea or cocoa.',
                'brand' => 'HomeNest',
                'colors' => ['White', 'Sage Green', 'Sand'],
                'details' => 'Each 350ml mug is hand glazed for a smooth finish and a comfortable, sturdy handle. The set of four is microwave and dishwasher safe, so it fits easily into busy mornings. A lovely housewarming gift or an upgrade for your own kitchen.',
            ],

            [
                'category' => 'Home & Kitchen',
                'name' => 'Non-Stick Frying Pan',
                'price' => 3299,
                'quantity' => 30,
                'image' => 'https://images.unsplash.com/photo-1556911220-bff31c812dba?w=800&auto=format&fit=crop&q=80',
                'description' => 'Heavy-base 28cm frying pan with a scratch-resistant non-stick coating and a heat-proof handle.',
                'brand' => 'ChefCraft',
                'colors' => ['Black', 'Red'],
                'details' => 'A forged aluminium body and thick base spread heat evenly, so eggs, pancakes and stir fries cook without sticking or hot spots. The scratch-resistant coating cleans with a quick wipe and the stay-cool handle gives a secure grip. Works on gas, electric and induction hobs.',
            ],

            [
                'category' => 'Home & Kitchen',
                'name' => 'LED Desk Lamp',
                'price' => 2599,
                'quantity' => 55,
                'image' => 'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?w=800&auto=format&fit=crop&q=80',
                'description' => 'Adjustable LED desk lamp with 3 brightness levels, eye-care light and a built-in USB charging port.',
                'brand' => 'LumaHome',
                'colors' => ['White', 'Black'],
                'details' => 'Three colour temperatures and five brightness levels let you set the right light for reading, studying or late night work. The flicker-free eye-care LEDs reduce strain, the flexible neck bends where you need it, and the built-in USB port charges your phone while you work.',
            ],

            [
                'category' => 'Home & Kitchen',
                'name' => 'Electric Glass Kettle',
                'price' => 3999,
                'quantity' => 35,
                'image' => 'https://plus.unsplash.com/premium_photo-1723600987663-33bba551b7ce?w=800&auto=format&fit=crop&q=80',
                'description' => 'Fast-boiling 1.7 litre glass kettle with auto shut-off and a blue LED indicator.',
                'brand' => 'ChefCraft',
                'colors' => ['Clear', 'Black'],
                'details' => 'Boil a full 1.7 litres in just a few minutes with a 2200W concealed heating element. Auto shut-off and boil-dry protection keep things safe, while the borosilicate glass body and soft blue glow let you watch the water boil. The 360 degree base makes pouring easy for left and right-handed users.',
            ],

            [
                'category' => 'Home & Kitchen',
                'name' => 'Cotton Bed Sheet Set',
                'price' => 4999,
                'quantity' => 28,
                'image' => 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=800&auto=format&fit=crop&q=80',
                'description' => 'Soft 100% cotton double bed sheet set with two pillow covers and a fitted design.',
                'brand' => 'HomeNest',
                'colors' => ['White', 'Grey', 'Blush Pink', 'Sky Blue'],
                'details' => 'Woven from 300 thread count cotton, these sheets feel cool and silky and get softer with every wash. The set includes a fitted sheet with deep elastic corners and two matching pillow covers. Fade-resistant dyes and a wrinkle-resistant finish keep your bed looking fresh.',
            ],

            // =========================
            // BEAUTY
            // =========================

            [
                'category' => 'Beauty',
                'name' => 'Matte Lipstick',
                'price' => 1199,
                'quantity' => 80,
                'image' => 'https://images.unsplash.com/photo-1586495777744-4413f21062fa?w=800&auto=format&fit=crop&q=80',
                'description' => 'Long-lasting creamy matte lipstick in a rich shade that stays comfortable for up to 8 hours.',
                'brand' => 'Rosette',
                'colors' => ['Ruby Red', 'Nude Pink', 'Berry', 'Coral'],
                'details' => 'A highly pigmented formula glides on smoothly and dries to a velvety matte finish without feeling heavy or drying. Enriched with vitamin E and jojoba oil, it keeps lips soft while staying put for up to eight hours. Available in four flattering shades for day and night.',
            ],

            [
                'category' => 'Beauty',
                'name' => 'Rose Face Serum',
                'price' => 2899,
                'quantity' => 38,
                'image' => 'https://images.unsplash.com/photo-1608248543803-ba4f8c70ae0b?w=800&auto=format&fit=crop&q=80',
                'description' => 'Hydrating face serum with rose extract and vitamin C that leaves your skin smooth, soft and glowing.',
                'brand' => 'Rosette',
                'colors' => ['Rose'],
                'details' => 'This lightweight serum blends rose extract, vitamin C and hyaluronic acid to hydrate, brighten and even out skin tone. It absorbs quickly without feeling sticky and works well under makeup. Use two to three drops morning and night for visibly smoother, glowing skin in a few weeks.',
            ],

            [
                'category' => 'Beauty',
                'name' => 'Floral Eau de Parfum',
                'price' => 5499,
                'quantity' => 22,
                'image' => 'https://images.unsplash.com/photo-1541643600914-78b084683601?w=800&auto=format&fit=crop&q=80',
                'description' => 'An elegant floral fragrance with notes of jasmine, rose and vanilla. 50ml bottle.',
                'brand' => 'Maison Aura',
                'colors' => ['Pink', 'Gold'],
                'details' => 'Opening with fresh bergamot, the heart blooms into jasmine and Bulgarian rose before settling into a warm base of vanilla and soft musk. It lasts six to eight hours on the skin. The 50ml bottle is elegantly finished, making it a perfect gift.',
            ],

            [
                'category' => 'Beauty',
                'name' => 'Hydrating Face Cream',
                'price' => 1999,
                'quantity' => 65,
                'image' => 'https://images.unsplash.com/photo-1556229010-6c3f2c9ca5f8?w=800&auto=format&fit=crop&q=80',
                'description' => 'Daily moisturising face cream with aloe vera and shea butter for soft, healthy-looking skin.',
                'brand' => 'PureLeaf',
                'colors' => ['White'],
                'details' => 'Aloe vera, shea butter and glycerin lock in moisture for up to 24 hours without a greasy feel. Suitable for normal to dry skin, this non-comedogenic cream is dermatologically tested and free from parabens. Use it every morning and evening on clean skin.',
            ],

            [
                'category' => 'Beauty',
                'name' => 'Gel Nail Polish Set',
                'price' => 1399,
                'quantity' => 70,
                'image' => 'https://images.unsplash.com/photo-1610992015732-2449b76344bc?w=800&auto=format&fit=crop&q=80',
                'description' => 'Set of 6 long-wear gel finish nail polishes in trending shades with a glossy shine.',
                'brand' => 'Rosette',
                'colors' => ['Red', 'Pink', 'Nude', 'Lilac', 'Black', 'Gold'],
                'details' => 'Get a salon style gel finish at home without a lamp. The six chip-resistant shades apply in smooth, even coats, dry quickly and keep their high shine for up to ten days. The set includes six 8ml bottles in popular everyday and party colours.',
            ],

            // =========================
            // SPORTS & FITNESS
            // =========================

            [
                'category' => 'Sports & Fitness',
                'name' => 'Non-Slip Yoga Mat',
                'price' => 1899,
                'quantity' => 70,
                'image' => 'https://images.unsplash.com/photo-1592432678016-e910b452f9a2?w=800&auto=format&fit=crop&q=80',
                'description' => 'Extra-thick 6mm eco-friendly yoga mat with a non-slip surface and a carrying strap included.',
                'brand' => 'FlexFit',
                'colors' => ['Purple', 'Teal', 'Black', 'Pink'],
                'details' => 'The 6mm cushioning protects your knees and joints while the textured, non-slip surface keeps you steady in every pose. Made from eco-friendly TPE that is free from latex and harmful chemicals, it wipes clean easily. A carrying strap is included for trips to the studio or park.',
            ],

            [
                'category' => 'Sports & Fitness',
                'name' => 'Adjustable Dumbbell Set',
                'price' => 8999,
                'quantity' => 18,
                'image' => 'https://images.unsplash.com/photo-1583454110551-21f2fa2afe61?w=800&auto=format&fit=crop&q=80',
                'description' => 'Space-saving adjustable dumbbells from 2kg to 20kg with a comfortable anti-slip grip.',
                'brand' => 'IronPeak',
                'colors' => ['Black', 'Black & Red'],
                'details' => 'Replace an entire rack of weights with one pair of adjustable dumbbells. Change the load from 2kg to 20kg in seconds using the quick-lock dial, and enjoy the knurled anti-slip handle during every rep. Perfect for home gyms with limited space.',
            ],

            [
                'category' => 'Sports & Fitness',
                'name' => 'Training Football',
                'price' => 1699,
                'quantity' => 65,
                'image' => 'https://images.unsplash.com/photo-1579952363873-27f3bade9f55?w=800&auto=format&fit=crop&q=80',
                'description' => 'Size 5 machine-stitched football with a durable cover, built for training and match days.',
                'brand' => 'StrideX',
                'colors' => ['White & Black', 'Orange', 'Yellow'],
                'details' => 'A size 5 football with a durable PU cover and butyl bladder for excellent air retention and a true bounce. Machine-stitched panels keep their shape on grass, turf and hard ground, making it a dependable choice for training sessions and weekend matches.',
            ],

            [
                'category' => 'Sports & Fitness',
                'name' => 'Badminton Racket Set',
                'price' => 3299,
                'quantity' => 32,
                'image' => 'https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?w=800&auto=format&fit=crop&q=80',
                'description' => 'Pair of lightweight graphite badminton rackets with shuttlecocks and a carry bag.',
                'brand' => 'FlexFit',
                'colors' => ['Red', 'Blue', 'Black'],
                'details' => 'Two lightweight graphite-composite rackets give a good balance of power and control for beginners and club players. The set includes three shuttlecocks, grip tape and a padded carry bag, so you are ready to play at the park, court or backyard right away.',
            ],

            [
                'category' => 'Sports & Fitness',
                'name' => 'Insulated Sports Bottle',
                'price' => 1299,
                'quantity' => 90,
                'image' => 'https://images.unsplash.com/photo-1602143407151-7111542de6e8?w=800&auto=format&fit=crop&q=80',
                'description' => 'Stainless steel 750ml insulated bottle that keeps drinks cold for 24 hours and hot for 12.',
                'brand' => 'IronPeak',
                'colors' => ['Silver', 'Black', 'Blue', 'Green'],
                'details' => 'Double-wall vacuum insulation keeps water ice cold for 24 hours and tea or coffee hot for 12. The leak-proof lid, wide mouth for ice cubes and powder-coated grip make it ideal for the gym, office and hikes. Made from food-grade stainless steel and BPA free.',
            ],

        ];
    }
}
