<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Support\ShopSettings;

class KidsZoneSeeder extends Seeder
{
    public function run(): void
    {
        // Default shop settings (firstOrCreate: re-seeding never overwrites
        // values the admin changed in Admin -> Settings)
        Setting::seedDefaults(ShopSettings::defaults());

        $img = fn (string $id) => "https://images.unsplash.com/photo-{$id}?auto=format&fit=crop&w=800&q=80";

        $admin = User::updateOrCreate(
            ['email' => 'admin@kidszone.test'],
            ['name' => 'KidsZone Admin', 'password' => Hash::make('password'), 'role' => 'admin', 'phone' => '01700000001', 'address' => 'Dhaka, Bangladesh']
        );
        $customer = User::updateOrCreate(
            ['email' => 'customer@kidszone.test'],
            ['name' => 'Demo Customer', 'password' => Hash::make('password'), 'role' => 'customer', 'phone' => '01700000002', 'address' => 'House 10, Road 5, Dhanmondi, Dhaka']
        );
        $reviewers = collect([
            ['Fatima Rahman', 'fatima@example.com'],
            ['Tanvir Hasan', 'tanvir@example.com'],
            ['Sharmin Akter', 'sharmin@example.com'],
            ['Arif Chowdhury', 'arif@example.com'],
        ])->map(fn ($r) => User::updateOrCreate(
            ['email' => $r[1]],
            ['name' => $r[0], 'password' => Hash::make('password'), 'role' => 'customer']
        ));

        $categoryData = [
            ['Toys & Games', '1587654780291-39c9404d746b', 'Fun, safe and educational toys for every age.'],
            ['Baby Care', '1519689680058-324335c77eba', 'Gentle essentials for your little one.'],
            ['Kids Fashion', '1519238263530-99bdd11df2ea', 'Comfortable everyday styles for kids.'],
            ['Shoes', '1542291026-7eec264c27ff', 'Lightweight shoes for play and school.'],
            ['School & Bags', '1553062407-98eeb64c6a62', 'Backpacks and school essentials.'],
            ['Books & Learning', '1512820790803-83ca734da794', 'Story books and early learning.'],
            ['Feeding & Gear', '1544126592-807ade215a0b', 'Feeding, travel and daily gear.'],
        ];
        $categories = [];
        foreach ($categoryData as $i => [$name, $image, $description]) {
            $categories[$name] = Category::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => $description, 'image' => $img($image), 'sort_order' => $i + 1, 'is_active' => true]
            );
        }

        // name, category, price, compare, stock, sold, image, age, brand, featured
        $productData = [
            ['Wooden Building Blocks Set (100 pcs)', 'Toys & Games', 1250, 1650, 40, 132, '1587654780291-39c9404d746b', '3-6 years', 'KidsZone Play', true],
            ['Soft Plush Teddy Bear', 'Toys & Games', 850, 1100, 55, 210, '1559454403-b8fb88521f11', '0-3 years', 'CuddleCo', true],
            ['Remote Control Racing Car', 'Toys & Games', 1850, 2400, 25, 98, '1566576912321-d58ddd7a6088', '6-12 years', 'TurboKids', true],
            ['Creative Brick Building Box', 'Toys & Games', 2200, 2850, 30, 87, '1585366119957-e9730b6d0f60', '6-12 years', 'BrickLab', true],
            ['Soft Cotton Baby Onesie (3-Pack)', 'Baby Care', 950, 1250, 80, 176, '1522771930-78848d9293e8', '0-12 months', 'BabySoft', true],
            ['Newborn Baby Care Essentials Kit', 'Baby Care', 1450, 1800, 45, 64, '1519689680058-324335c77eba', '0-12 months', 'BabySoft', false],
            ['Kids Denim Jacket', 'Kids Fashion', 1650, 2100, 35, 73, '1519238263530-99bdd11df2ea', '4-8 years', 'UrbanKids', true],
            ['Girls Floral Summer Dress', 'Kids Fashion', 1350, 1750, 42, 119, '1503919545889-aef636e10ad4', '3-7 years', 'LittleBloom', true],
            ['Kids Graphic Cotton T-Shirt', 'Kids Fashion', 650, 850, 90, 154, '1622290291468-a28f7a7dc6a8', '4-10 years', 'UrbanKids', false],
            ['Kids Lightweight Running Shoes', 'Shoes', 1750, 2300, 38, 141, '1542291026-7eec264c27ff', '5-12 years', 'StepUp', true],
            ['Kids Casual Sneakers', 'Shoes', 1450, 1900, 50, 92, '1560343090-f0409e92791a', '4-10 years', 'StepUp', false],
            ['Water-Resistant School Backpack', 'School & Bags', 1550, 2000, 60, 168, '1553062407-98eeb64c6a62', '6-12 years', 'Scholar', true],
            ['Cartoon Print School Bag', 'School & Bags', 1150, 1500, 48, 77, '1591561954557-26941169b49e', '4-8 years', 'Scholar', false],
            ['Illustrated Story Book Collection', 'Books & Learning', 750, 980, 70, 203, '1512820790803-83ca734da794', '4-9 years', 'StoryNest', true],
            ['My First Learning Book Set', 'Books & Learning', 890, 1150, 65, 88, '1588072432836-e10032774350', '3-6 years', 'StoryNest', false],
            ['Anti-Colic Baby Feeding Bottle Set', 'Feeding & Gear', 680, 850, 85, 126, '1544126592-807ade215a0b', '0-12 months', 'BabySoft', false],
            ['Kids Art & Colouring Kit', 'Toys & Games', 720, 950, 58, 95, '1596464716127-f2a82984de30', '4-10 years', 'KidsZone Play', false],
            ['Kids Picture Book - Bedtime Stories', 'Books & Learning', 550, 720, 75, 110, '1516627145497-ae6968895b74', '2-6 years', 'StoryNest', false],
        ];

        $products = [];
        $imagePool = array_column($productData, 6);
        foreach ($productData as $i => [$name, $cat, $price, $compare, $stock, $sold, $image, $age, $brand, $featured]) {
            // Demo gallery: two more images from the pool (different from main)
            $gallery = [];
            foreach ([3, 7] as $offset) {
                $candidate = $imagePool[($i + $offset) % count($imagePool)];
                if ($candidate !== $image) {
                    $gallery[] = $img($candidate);
                }
            }
            $tags = [Str::lower($cat), 'kids', Str::lower($brand), 'gift for kids'];
            $products[] = Product::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'category_id' => $categories[$cat]->id,
                    'name' => $name,
                    'sku' => 'KZ-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                    'brand' => $brand,
                    'age_group' => $age,
                    'short_description' => 'Quality-checked '.$cat.' pick, made for happy and safe childhood days.',
                    'description' => $name.' is carefully selected by KidsZone for quality, comfort and safety. '
                        .'Suitable for '.$age.'. Easy to clean, durable for everyday use, and delivered anywhere in Bangladesh. '
                        .'Cash on delivery, bKash and Nagad payment available.',
                    'price' => $price,
                    'compare_price' => $compare,
                    'stock' => $stock,
                    'sold_count' => $sold,
                    'image' => $img($image),
                    'gallery' => $gallery,
                    'meta_title' => $name.' - Buy Online in Bangladesh',
                    'meta_description' => 'Buy '.$name.' online in Bangladesh at the best price. Quality-checked '.$cat.' for '.$age.', cash on delivery, bKash and Nagad payment, fast delivery nationwide.',
                    'meta_keywords' => Str::lower($name).', '.Str::lower($cat).', kids online shop bangladesh, '.Str::lower($brand),
                    'tags' => $tags,
                    'is_featured' => $featured,
                    'is_active' => true,
                ]
            );
        }

        $comments = [
            'Very good quality, my child loves it!',
            'Delivery was fast and the product is exactly as shown.',
            'Good value for money. Recommended.',
            'Nice finishing and safe material.',
        ];
        foreach ($products as $pi => $product) {
            foreach ($reviewers as $ri => $reviewer) {
                if (($pi + $ri) % 2 === 0) {
                    Review::updateOrCreate(
                        ['user_id' => $reviewer->id, 'product_id' => $product->id],
                        ['rating' => 4 + (($pi + $ri) % 2), 'comment' => $comments[($pi + $ri) % count($comments)]]
                    );
                }
            }
        }

        Coupon::updateOrCreate(
            ['code' => 'KIDS10'],
            ['type' => 'percent', 'value' => 10, 'min_order' => 500, 'max_discount' => 500, 'is_active' => true]
        );
        Coupon::updateOrCreate(
            ['code' => 'WELCOME100'],
            ['type' => 'fixed', 'value' => 100, 'min_order' => 1000, 'is_active' => true]
        );

        $demoOrders = [
            ['KZ-DEMO-1001', 'delivered', 'cod', 'paid', null, 6, [$products[0], $products[1]]],
            ['KZ-DEMO-1002', 'shipped', 'bkash', 'paid', 'DEMO123456', 1, [$products[11], $products[13]]],
        ];
        foreach ($demoOrders as [$number, $status, $method, $payStatus, $trx, $daysAgo, $items]) {
            $subtotal = collect($items)->sum(fn ($p) => (float) $p->price);
            $order = Order::updateOrCreate(
                ['order_number' => $number],
                [
                    'user_id' => $customer->id,
                    'customer_name' => $customer->name,
                    'phone' => $customer->phone,
                    'email' => $customer->email,
                    'address' => $customer->address,
                    'city' => 'Dhaka',
                    'area' => 'Dhanmondi',
                    'subtotal' => $subtotal,
                    'discount' => 0,
                    'delivery_charge' => $subtotal >= 2000 ? 0 : 60,
                    'total' => $subtotal + ($subtotal >= 2000 ? 0 : 60),
                    'payment_method' => $method,
                    'payment_status' => $payStatus,
                    'transaction_id' => $trx,
                    'status' => $status,
                    'delivered_at' => $status === 'delivered' ? now()->subDays($daysAgo - 2) : null,
                ]
            );
            $order->forceFill([
                'created_at' => now()->subDays($daysAgo),
                'updated_at' => now()->subDays(max(0, $daysAgo - 1)),
            ])->save();
            $order->items()->delete();
            foreach ($items as $product) {
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'price' => $product->price,
                    'quantity' => 1,
                    'subtotal' => $product->price,
                ]);
            }
        }
    }
}
