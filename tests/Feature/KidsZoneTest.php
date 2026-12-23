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
