<?php

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function kzAdmin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

function kzCustomer(): User
{
    return User::factory()->create(['role' => 'customer']);
}

function kzProduct(array $attributes = []): Product
{
    $category = Category::create([
        'name' => 'Toys & Games',
        'slug' => 'toys-games-'.uniqid(),
        'is_active' => true,
    ]);

    return Product::create(array_merge([
        'category_id' => $category->id,
        'name' => 'Wooden Building Blocks',
        'price' => 1250,
        'compare_price' => 1650,
        'stock' => 10,
        'is_featured' => true,
        'is_active' => true,
    ], $attributes));
}

test('home page loads with products and categories', function () {
    $product = kzProduct();

    $this->get('/')
        ->assertOk()
        ->assertSee('KidsZone')
        ->assertSee($product->name)
        ->assertSee('Toys &amp; Games', false);
});

test('shop can be filtered by category and search', function () {
    $blocks = kzProduct(['name' => 'Wooden Building Blocks']);
    kzProduct(['name' => 'Plush Teddy Bear']);

    $this->get('/shop?search=Teddy')
        ->assertOk()
        ->assertSee('Plush Teddy Bear')
        ->assertDontSee('Wooden Building Blocks');

    $this->get('/shop?category='.$blocks->category->slug)
        ->assertOk()
        ->assertSee('Wooden Building Blocks');
});

test('guest is redirected to login from checkout', function () {
    $product = kzProduct();

    $this->post(route('cart.add', $product))->assertRedirect();
    $this->get('/checkout')->assertRedirect(route('login'));
});

test('customer cannot access admin panel but admin can', function () {
    $this->actingAs(kzCustomer())->get('/admin')->assertForbidden();
    $this->actingAs(kzAdmin())->get('/admin')->assertOk()->assertSee('Dashboard');
});

test('admin can create a category and a product', function () {
    $admin = kzAdmin();

    $this->actingAs($admin)->post(route('admin.categories.store'), [
        'name' => 'Baby Care',
        'is_active' => 1,
    ])->assertRedirect(route('admin.categories.index'));

    $category = Category::where('name', 'Baby Care')->firstOrFail();
    expect($category->slug)->toBe('baby-care');

    $this->actingAs($admin)->post(route('admin.products.store'), [
        'name' => 'Baby Onesie 3-Pack',
        'category_id' => $category->id,
        'price' => 950,
        'compare_price' => 1250,
        'stock' => 20,
        'is_active' => 1,
    ])->assertRedirect(route('admin.products.index'));

    $this->assertDatabaseHas('products', ['name' => 'Baby Onesie 3-Pack', 'slug' => 'baby-onesie-3-pack']);
});

test('checkout creates an order and decrements stock', function () {
    $customer = kzCustomer();
    $product = kzProduct(['stock' => 10]);

    $this->actingAs($customer)
        ->post(route('cart.add', $product), ['quantity' => 2])
        ->assertRedirect();

    $response = $this->actingAs($customer)->post(route('checkout.store'), [
        'customer_name' => 'Demo Customer',
        'phone' => '01700000002',
        'address' => 'House 10, Road 5, Dhanmondi',
        'city' => 'Dhaka',
        'area_type' => 'inside_dhaka',
        'payment_method' => 'cod',
    ]);

    $order = Order::firstOrFail();
    $response->assertRedirect(route('checkout.success', $order->order_number));
    expect($order->user_id)->toBe($customer->id)
        ->and((float) $order->subtotal)->toBe(2500.0)
        ->and((float) $order->delivery_charge)->toBe(0.0) // free over ৳2,000
        ->and($product->fresh()->stock)->toBe(8);
    $this->assertDatabaseHas('order_items', [
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 2,
    ]);
});

test('bkash checkout requires a transaction id', function () {
    $customer = kzCustomer();
    $product = kzProduct();

    $this->actingAs($customer)->post(route('cart.add', $product));
    $this->actingAs($customer)->post(route('checkout.store'), [
        'customer_name' => 'Demo Customer',
        'phone' => '01700000002',
        'address' => 'Dhaka',
        'city' => 'Dhaka',
        'area_type' => 'inside_dhaka',
        'payment_method' => 'bkash',
    ])->assertSessionHasErrors('transaction_id');

    expect(Order::count())->toBe(0);
});

test('order tracking works with order number and phone', function () {
    $customer = kzCustomer();
    $order = Order::create([
        'order_number' => 'KZ-TEST-1001',
        'user_id' => $customer->id,
        'customer_name' => $customer->name,
        'phone' => '01700000002',
        'address' => 'Dhaka',
        'city' => 'Dhaka',
        'subtotal' => 1250,
        'total' => 1310,
        'delivery_charge' => 60,
        'status' => 'shipped',
    ]);

    $this->get(route('track', ['order_number' => 'KZ-TEST-1001', 'phone' => '01700000002']))
        ->assertOk()
        ->assertSee('KZ-TEST-1001')
        ->assertSee('Shipped');

    $this->get(route('track', ['order_number' => 'KZ-TEST-1001', 'phone' => '01999999999']))
        ->assertRedirect()
        ->assertSessionHas('error');
});

test('customer only sees own orders', function () {
    $owner = kzCustomer();
    $other = kzCustomer();
    $order = Order::create([
        'order_number' => 'KZ-TEST-2002',
        'user_id' => $owner->id,
        'customer_name' => $owner->name,
        'phone' => '01700000002',
        'address' => 'Dhaka',
        'city' => 'Dhaka',
        'subtotal' => 500,
        'total' => 560,
        'delivery_charge' => 60,
        'status' => 'pending',
    ]);

    $this->actingAs($owner)->get(route('account.orders.show', $order))->assertOk();
    $this->actingAs($other)->get(route('account.orders.show', $order))->assertForbidden();
    $this->actingAs($other)->get(route('account.orders'))->assertOk()->assertDontSee('KZ-TEST-2002');
});

test('registration always creates a customer, never an admin', function () {
    $this->post(route('register.store'), [
        'name' => 'New Parent',
        'email' => 'parent@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'admin',
    ])->assertRedirect(route('account.dashboard'));

    expect(User::where('email', 'parent@example.com')->firstOrFail()->role)->toBe('customer');
});

function kzOrder(User $customer, array $attributes = []): Order
{
    $product = kzProduct();
    $order = Order::create(array_merge([
        'order_number' => 'KZ-TEST-'.uniqid(),
        'user_id' => $customer->id,
        'customer_name' => $customer->name,
        'phone' => '01700000002',
        'email' => $customer->email,
        'address' => 'House 10, Road 5, Dhanmondi',
        'city' => 'Dhaka',
        'subtotal' => 1250,
        'discount' => 0,
        'delivery_charge' => 60,
        'total' => 1310,
        'payment_method' => 'cod',
        'payment_status' => 'unpaid',
        'status' => 'pending',
    ], $attributes));
    $order->items()->create([
        'product_id' => $product->id,
        'product_name' => $product->name,
        'price' => 1250,
        'quantity' => 1,
        'subtotal' => 1250,
    ]);

    return $order;
}

test('home page has an accessible categories dropdown toggle', function () {
    kzProduct();

    $this->get('/')
        ->assertOk()
        ->assertSee('data-nav-dropdown-toggle', false)
        ->assertSee('aria-haspopup="true"', false)
        ->assertSee('aria-expanded="false"', false)
        ->assertSee('All Categories')
        ->assertSee('data-mobile-submenu-toggle', false);
});

test('admin can download invoice and delivery slip PDFs', function () {
    $order = kzOrder(kzCustomer());

    $invoice = $this->actingAs(kzAdmin())->get(route('admin.orders.invoice', $order));
    $invoice->assertOk();
    expect($invoice->headers->get('content-type'))->toContain('application/pdf')
        ->and($invoice->headers->get('content-disposition'))->toContain('invoice-'.$order->order_number.'.pdf')
        ->and(str_starts_with($invoice->getContent(), '%PDF'))->toBeTrue()
        ->and(strlen($invoice->getContent()))->toBeGreaterThan(1000);

    $slip = $this->actingAs(kzAdmin())->get(route('admin.orders.delivery-slip', $order));
    $slip->assertOk();
    expect($slip->headers->get('content-type'))->toContain('application/pdf')
        ->and($slip->headers->get('content-disposition'))->toContain('delivery-slip-'.$order->order_number.'.pdf')
        ->and(str_starts_with($slip->getContent(), '%PDF'))->toBeTrue()
        ->and($slip->getContent())->toContain('DELIVERY SLIP');
});

test('customer and guest cannot download admin invoice or delivery slip', function () {
    $customer = kzCustomer();
    $order = kzOrder($customer);

    $this->actingAs($customer)->get(route('admin.orders.invoice', $order))->assertForbidden();
    $this->actingAs($customer)->get(route('admin.orders.delivery-slip', $order))->assertForbidden();
    auth()->logout();
    $this->get(route('admin.orders.invoice', $order))->assertRedirect(route('login'));
});

test('customer can download own invoice but not another customers', function () {
    $owner = kzCustomer();
    $other = kzCustomer();
    $order = kzOrder($owner);

    $response = $this->actingAs($owner)->get(route('account.orders.invoice', $order));
    $response->assertOk();
    expect(str_starts_with($response->getContent(), '%PDF'))->toBeTrue();

    $this->actingAs($other)->get(route('account.orders.invoice', $order))->assertForbidden();
});

test('admin can update shop settings and homepage reflects them', function () {
    $admin = kzAdmin();

    $this->actingAs($admin)->get(route('admin.settings.edit'))
        ->assertOk()
        ->assertSee('Shop Settings')
        ->assertSee('Hero Banner - Slide 1');

    $this->actingAs($admin)->post(route('admin.settings.update'), [
        'shop_name' => 'ToyWorld BD',
        'shop_tagline' => 'Play More, Smile More',
        'hotline' => '01811-223344',
        'contact_email' => 'hello@toyworld.example',
        'contact_address' => 'Mirpur, Dhaka',
        'bkash_number' => '01811-223344',
        'nagad_number' => '01811-223344',
        'hero_slide_1_badge' => 'Eid Offer',
        'hero_slide_1_title' => 'Eid toys for',
        'hero_slide_1_accent' => 'every kid',
        'hero_slide_1_button_text' => 'Shop Eid collection',
        'hero_slide_1_button_link' => '/shop',
        'hero_slide_1_image_url' => 'https://example.com/eid-banner.jpg',
    ])->assertRedirect(route('admin.settings.edit'));

    $this->assertDatabaseHas('settings', ['key' => 'shop_name', 'value' => 'ToyWorld BD']);
    $this->assertDatabaseHas('settings', ['key' => 'hero_slide_1_image', 'value' => 'https://example.com/eid-banner.jpg']);

    $this->get('/')
        ->assertOk()
        ->assertSee('ToyWorld BD')
        ->assertSee('01811-223344')
        ->assertSee('Eid Offer')
        ->assertSee('every kid')
        ->assertSee('eid-banner.jpg', false);

    $this->get('/contact')->assertOk()->assertSee('hello@toyworld.example')->assertSee('Mirpur, Dhaka');
});

test('customer and guest cannot access shop settings', function () {
    $this->actingAs(kzCustomer())->get(route('admin.settings.edit'))->assertForbidden();
    $this->actingAs(kzCustomer())->post(route('admin.settings.update'), ['shop_name' => 'Hacked'])->assertForbidden();
    auth()->logout();
    $this->get(route('admin.settings.edit'))->assertRedirect(route('login'));
    $this->assertDatabaseMissing('settings', ['key' => 'shop_name', 'value' => 'Hacked']);
});

test('settings seeder defaults do not overwrite admin changes', function () {
    \App\Models\Setting::seedDefaults(\App\Support\ShopSettings::defaults());
    \App\Support\ShopSettings::update(['shop_name' => 'My Custom Shop']);

    \App\Models\Setting::seedDefaults(\App\Support\ShopSettings::defaults());

    expect(\App\Support\ShopSettings::get('shop_name'))->toBe('My Custom Shop');
});

test('product page renders SEO meta, open graph and JSON-LD', function () {
    $product = kzProduct([
        'meta_title' => 'Best Wooden Blocks for Toddlers',
        'meta_description' => 'Safe wooden building blocks for toddlers, delivered anywhere in Bangladesh.',
        'meta_keywords' => 'wooden blocks, toddler toy, educational',
        'tags' => ['educational', 'toddler gift'],
        'gallery' => ['https://example.com/blocks-2.jpg', 'https://example.com/blocks-3.jpg'],
    ]);

    $this->get(route('product.show', $product->slug))
        ->assertOk()
        ->assertSee('<title>Best Wooden Blocks for Toddlers - KidsZone</title>', false)
        ->assertSee('name="description" content="Safe wooden building blocks for toddlers', false)
        ->assertSee('name="keywords" content="wooden blocks, toddler toy, educational"', false)
        ->assertSee('property="og:type" content="product"', false)
        ->assertSee('property="og:title" content="Best Wooden Blocks for Toddlers - KidsZone"', false)
        ->assertSee('product:price:currency" content="BDT"', false)
        ->assertSee('rel="canonical"', false)
        ->assertSee('application/ld+json', false)
        ->assertSee('"@type":"Product"', false)
        ->assertSee('educational')
        ->assertSee('toddler gift');
});

test('admin product create saves SEO fields, tags and gallery URLs', function () {
    $admin = kzAdmin();
    $category = Category::create(['name' => 'Toys', 'slug' => 'toys-seo', 'is_active' => true]);

    $this->actingAs($admin)->post(route('admin.products.store'), [
        'name' => 'SEO Test Toy',
        'category_id' => $category->id,
        'price' => 999,
        'stock' => 5,
        'is_active' => 1,
        'meta_title' => 'SEO Test Toy - Best Price',
        'meta_description' => 'A great test toy for kids.',
        'meta_keywords' => 'test toy, kids',
        'tags' => 'educational, gift, Educational,  toddler ',
        'gallery_urls' => "https://example.com/toy-2.jpg\nhttps://example.com/toy-3.jpg\nnot-a-url",
    ])->assertRedirect(route('admin.products.index'));

    $product = Product::where('name', 'SEO Test Toy')->firstOrFail();
    expect($product->meta_title)->toBe('SEO Test Toy - Best Price')
        ->and($product->meta_description)->toBe('A great test toy for kids.')
        ->and($product->tags)->toBe(['educational', 'gift', 'toddler'])
        ->and($product->gallery)->toBe(['https://example.com/toy-2.jpg', 'https://example.com/toy-3.jpg']);

    // Shop search matches tags
    $this->get('/shop?search=toddler')->assertOk()->assertSee('SEO Test Toy');
});

test('product page renders gallery slider, zoom and lightbox markup', function () {
    $product = kzProduct([
        'image' => 'https://example.com/main.jpg',
        'gallery' => ['https://example.com/extra-1.jpg', 'https://example.com/extra-2.jpg'],
    ]);

    $this->get(route('product.show', $product->slug))
        ->assertOk()
        ->assertSee('data-gallery', false)
        ->assertSee('data-gallery-slide', false)
        ->assertSee('data-gallery-thumb', false)
        ->assertSee('data-gallery-counter', false)
        ->assertSee('1 / 3')
        ->assertSee('data-lightbox', false)
        ->assertSee('data-lightbox-zoom-in', false)
        ->assertSee('Hover to zoom, click to enlarge')
        ->assertSee('https://example.com/extra-2.jpg', false);
});

/*
|--------------------------------------------------------------------------
| bKash Tokenized Checkout gateway (demo/sandbox)
|--------------------------------------------------------------------------
*/

use Illuminate\Support\Facades\Http;

function kzBkashFake(array $execute = []): void
{
    Http::fake([
        '*/tokenized/checkout/token/grant' => Http::response([
            'id_token' => 'test-id-token',
            'expires_in' => 3600,
            'statusCode' => '0000',
        ]),
        '*/tokenized/checkout/create' => Http::response([
            'paymentID' => 'PAY-TEST-123',
            'bkashURL' => 'https://checkout.sandbox.bka.sh/pay/PAY-TEST-123',
            'statusCode' => '0000',
        ]),
        '*/tokenized/checkout/execute' => Http::response(array_merge([
            'paymentID' => 'PAY-TEST-123',
            'trxID' => 'TRX-TEST-999',
            'transactionStatus' => 'Completed',
            'amount' => '1310.00',
            'currency' => 'BDT',
            'merchantInvoiceNumber' => 'KZ-BKASH-TEST',
            'statusCode' => '0000',
        ], $execute)),
        '*/tokenized/checkout/payment/status' => Http::response(array_merge([
            'paymentID' => 'PAY-TEST-123',
            'trxID' => 'TRX-TEST-999',
            'transactionStatus' => 'Completed',
            'amount' => '1310.00',
            'currency' => 'BDT',
            'merchantInvoiceNumber' => 'KZ-BKASH-TEST',
            'statusCode' => '0000',
        ], $execute)),
        '*/tokenized/checkout/payment/refund' => Http::response([
            'transactionStatus' => 'Completed',
            'statusCode' => '0000',
        ]),
    ]);
}

function kzBkashOrder(User $user, array $attributes = []): Order
{
    return Order::create(array_merge([
        'order_number' => 'KZ-BKASH-TEST',
        'user_id' => $user->id,
        'customer_name' => $user->name,
        'phone' => '01770618575',
        'email' => $user->email,
        'address' => 'House 1, Road 2',
        'city' => 'Dhaka',
        'subtotal' => 1250,
        'discount' => 0,
        'delivery_charge' => 60,
        'total' => 1310,
        'payment_method' => 'bkash_gateway',
        'payment_status' => 'unpaid',
        'gateway_payment_id' => 'PAY-TEST-123',
        'gateway_status' => 'created',
        'status' => 'pending',
    ], $attributes));
}

test('checkout with bKash gateway redirects to bKash and stores payment id', function () {
    kzBkashFake();
    $customer = kzCustomer();
    $product = kzProduct();

    $this->actingAs($customer)->post(route('cart.add', $product));
    $this->actingAs($customer)->post(route('checkout.store'), [
        'customer_name' => $customer->name,
        'phone' => '01770618575',
        'address' => 'House 1, Road 2',
        'city' => 'Dhaka',
        'area_type' => 'inside_dhaka',
        'payment_method' => 'bkash_gateway',
    ])->assertRedirect('https://checkout.sandbox.bka.sh/pay/PAY-TEST-123');

    $order = Order::latest('id')->firstOrFail();
    expect($order->payment_method)->toBe('bkash_gateway')
        ->and($order->payment_status)->toBe('unpaid')
        ->and($order->gateway_payment_id)->toBe('PAY-TEST-123')
        ->and($order->gateway_status)->toBe('created');
});

test('bKash callback success verifies and marks order paid and confirmed', function () {
    kzBkashFake();
    $customer = kzCustomer();
    $order = kzBkashOrder($customer);

    $this->actingAs($customer)
        ->get(route('bkash.callback', ['paymentID' => 'PAY-TEST-123', 'status' => 'success']))
        ->assertRedirect(route('account.orders.show', $order));

    $order->refresh();
    expect($order->payment_status)->toBe('paid')
        ->and($order->status)->toBe('confirmed')
        ->and($order->gateway_trx_id)->toBe('TRX-TEST-999')
        ->and($order->transaction_id)->toBe('TRX-TEST-999')
        ->and($order->gateway_status)->toBe('completed')
        ->and($order->paid_at)->not->toBeNull();
});

test('bKash callback with amount mismatch does not mark order paid', function () {
    kzBkashFake(['amount' => '10.00']);
    $customer = kzCustomer();
    $order = kzBkashOrder($customer);

    $this->actingAs($customer)
        ->get(route('bkash.callback', ['paymentID' => 'PAY-TEST-123', 'status' => 'success']))
        ->assertRedirect(route('account.orders.show', $order));

    $order->refresh();
    expect($order->payment_status)->toBe('unpaid')
        ->and($order->gateway_status)->toBe('verification_failed');
});

test('bKash callback cancel keeps order unpaid with pay again available', function () {
    kzBkashFake();
    $customer = kzCustomer();
    $order = kzBkashOrder($customer);

    $this->actingAs($customer)
        ->get(route('bkash.callback', ['paymentID' => 'PAY-TEST-123', 'status' => 'cancel']))
        ->assertRedirect(route('account.orders.show', $order));

    $order->refresh();
    expect($order->payment_status)->toBe('unpaid')
        ->and($order->gateway_status)->toBe('cancelled')
        ->and($order->canPayWithBkash())->toBeTrue();
});

test('customer cannot pay another customers order with bKash', function () {
    kzBkashFake();
    $owner = kzCustomer();
    $other = kzCustomer();
    $order = kzBkashOrder($owner);

    $this->actingAs($other)
        ->post(route('account.orders.pay-bkash', $order))
        ->assertForbidden();
});

test('disabled bKash gateway is hidden at checkout and rejected on submit', function () {
    \App\Support\ShopSettings::update(['bkash_enabled' => '0']);
    $customer = kzCustomer();
    $product = kzProduct();

    $this->actingAs($customer)->post(route('cart.add', $product));
    $this->actingAs($customer)->get(route('checkout.index'))
        ->assertOk()
        ->assertDontSee('bKash Online Payment');

    $this->actingAs($customer)->post(route('checkout.store'), [
        'customer_name' => $customer->name,
        'phone' => '01770618575',
        'address' => 'House 1, Road 2',
        'city' => 'Dhaka',
        'area_type' => 'inside_dhaka',
        'payment_method' => 'bkash_gateway',
    ])->assertSessionHasErrors('payment_method');
});

test('admin can refund a paid bKash order', function () {
    kzBkashFake();
    $admin = kzAdmin();
    $customer = kzCustomer();
    $order = kzBkashOrder($customer, [
        'payment_status' => 'paid',
        'gateway_trx_id' => 'TRX-TEST-999',
        'gateway_status' => 'completed',
        'paid_at' => now(),
        'status' => 'confirmed',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.orders.bkash-refund', $order))
        ->assertRedirect();

    $order->refresh();
    expect($order->payment_status)->toBe('refunded')
        ->and($order->gateway_status)->toBe('refunded');
});


test('page titles follow clean pattern and favicon is linked', function () {
    $category = Category::create(['name' => 'Toys & Games', 'slug' => 'toys-games', 'is_active' => true]);
    kzProduct(['category_id' => $category->id]);

    // Home: Shop | Tagline (no redundant "Home -")
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<title>KidsZone | Happy Kids, Happy Shopping</title>', false)
        ->assertSee('rel="icon"', false)
        ->assertSee('favion.ico', false)
        ->assertSee('rel="apple-touch-icon"', false);

    // Shop: plain, category and search variants
    $this->get(route('shop'))
        ->assertOk()
        ->assertSee('<title>Shop - KidsZone</title>', false);
    $this->get(route('shop', ['category' => 'toys-games']))
        ->assertOk()
        ->assertSee('<title>Toys &amp; Games - KidsZone</title>', false);
    $this->get(route('shop', ['search' => 'blocks']))
        ->assertOk()
        ->assertSee('<title>Search: blocks - KidsZone</title>', false);
    // Search term is escaped in the title
    $this->get(route('shop', ['search' => '<script>alert(1)</script>']))
        ->assertOk()
        ->assertDontSee('<title>Search: <script>', false);

    // Regular page: Page - Shop (no tagline suffix)
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('<title>Login - KidsZone</title>', false);

    // Admin: Page | Shop Admin + favicon
    $this->actingAs(kzAdmin())->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('<title>Dashboard | KidsZone Admin</title>', false)
        ->assertSee('favion.ico', false);
});

test('product title does not duplicate shop name from meta title', function () {
    $product = kzProduct(['meta_title' => 'Wooden Blocks - KidsZone Official']);

    $this->get(route('product.show', $product->slug))
        ->assertOk()
        ->assertSee('<title>Wooden Blocks - KidsZone Official</title>', false)
        ->assertDontSee('KidsZone Official - KidsZone</title>', false);
});
