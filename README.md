# KidsZone

A complete, production-ready kids e-commerce web application built with **Laravel 13** and **MySQL**.
Storefront design follows a navy/orange e-commerce reference layout (hero slider, category cards,
best-seller product cards, promo banner, navy footer), fully responsive for mobile, tablet and desktop.
Prices are in **BDT (৳)** and the application timezone is **Asia/Dhaka**.

No Vite/npm build is required to run the site — CSS and JavaScript are plain files in
`public/css` and `public/js`, with Font Awesome and Google Fonts loaded from CDN.

## Features

### Storefront
- Home page with 3-slide hero slider, category cards, best sellers, promo banner, trust badges, new arrivals
- Shop page with category filter, search, age-group filter, price range, sorting and pagination
- Product detail with multi-image gallery slider (thumbnails, arrows, swipe), hover zoom +
  fullscreen lightbox zoom, rating/reviews, stock status, quantity selector, related products,
  review submission, and full SEO (meta title/description/keywords, Open Graph, Twitter card,
  canonical URL, Product JSON-LD schema, clickable tags)
- Session cart (guest + logged in), coupon codes, delivery charge logic
  (inside Dhaka ৳60, outside Dhaka ৳120, free on orders of ৳2,000+ after discount)
- Checkout (login required) with Cash on Delivery, **bKash Online Payment** (Tokenized Checkout
  gateway, demo/sandbox mode on by default), and manual bKash/Nagad (send money + Transaction ID)
- Public order tracking by order number + phone, with status timeline
- Wishlist (database backed), About, Contact (messages saved to database), Terms, Privacy
- Newsletter subscription (saved to database)

### Customer panel (`/account`)
- Dashboard with order/wishlist stats and recent orders
- My orders, order detail with tracking timeline, cancel pending order (stock is restored)
- Wishlist, profile editing and password change

### Admin panel (`/admin`, role based)
- Dashboard: delivered revenue, orders, products, customers, 7-day sales chart,
  orders by status, low-stock products, recent orders
- Products: create/edit/delete, main image + multiple gallery images (upload or URLs),
  SEO fields (meta title/description/keywords, tags, editable slug), category, price/compare price,
  stock, SKU, brand, age group, featured/active toggles, search + category filter
- Categories: create/edit/delete (a category with products cannot be deleted), image upload or URL
- Orders: status filter, search by order number/phone/name, order detail,
  update order status + payment status (cancelling restores stock once),
  download invoice PDF + delivery slip PDF from the orders list or order detail
  (customers can also download their own invoice from their account)
- Customers list, reviews moderation, coupons CRUD, contact messages, newsletter subscribers
- **Settings** (`/admin/settings`): shop name, tagline, logo, footer text, contact details,
  bKash gateway on/off + demo sandbox/live toggle,
  (hotline, email, address, social links, bKash/Nagad numbers shown at checkout),
  3 hero banner slides (badge, title, highlighted words, subtitle, button, image upload/URL)
  and the promo banner — changes apply to the storefront, footer, contact page,
  checkout and invoice/delivery-slip PDFs immediately

### Roles
- `admin` — full admin panel access
- `customer` — customer panel only; cannot access `/admin` (403)
- Public registration always creates a `customer`. Admin accounts are created by the seeder
  (or by changing a user's `role` column to `admin` in the database).

## Demo accounts (created by the seeder)

| Role     | Email                  | Password   |
|----------|------------------------|------------|
| Admin    | `admin@kidszone.test`    | `password` |
| Customer | `customer@kidszone.test` | `password` |

Demo data also includes 7 categories, 18 kids products with reviews, coupons
**`KIDS10`** (10% off, min order ৳500, max discount ৳500) and **`WELCOME100`** (৳100 off over ৳1,000),
and two demo orders for the demo customer (`KZ-DEMO-1001` delivered, `KZ-DEMO-1002` shipped)
so order tracking and both panels look alive immediately.

> Change the demo passwords before using this on a public server.

## Local setup (XAMPP on Windows)

Prerequisites: XAMPP (Apache + MySQL running), PHP 8.3+, Composer, Git.
The MySQL database **`kidszone`** should already exist (create it in phpMyAdmin if not).

```bash
# 1. Get the latest code (project already open in VS Code)
git pull

# 2. Install PHP dependencies (only if the vendor folder is missing)
composer install

# 3. Environment file (only if .env does not exist yet)
copy .env.example .env
```

In `.env`, make sure the database settings match your XAMPP MySQL:

```env
APP_NAME=KidsZone
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kidszone
DB_USERNAME=root
DB_PASSWORD=
```

```bash
# 4. App key (only if APP_KEY in .env is empty)
php artisan key:generate

# 5. Create tables and demo data (safe to re-run; seeders are idempotent)
php artisan migrate --seed

# 6. Link uploaded images to the public folder (one time)
php artisan storage:link

# 7. Run the site
php artisan serve
```

Then open <http://127.0.0.1:8000>.

**Alternative (XAMPP Apache):** create a virtual host (or point the document root) to the project's
`public` folder — never to the project root — and open that URL instead of `php artisan serve`.

## bKash payment gateway (demo/sandbox by default)

The bKash Tokenized Checkout gateway is integrated and **demo (sandbox) mode is on by default**,
so it works right after `git pull` + `php artisan migrate` with the public bKash sandbox demo
credentials built into `config/bkash.php` — no real money moves in demo mode.

**Test it:** add a product to the cart → checkout → choose **bKash Online Payment** → place the
order → you are redirected to the bKash sandbox page. Use test wallet **01770618575**, OTP
**123456**, PIN **12121**. After payment you return to your order page and the order shows
**Paid** with the bKash TrxID. If payment is cancelled/fails, the order stays unpaid and a
**Pay with bKash** button on the order page lets you retry. Admins can refund a paid bKash
order from Admin → Orders → order detail (**Refund via bKash**).

Admin → Settings has a **bKash Payment Gateway** section to turn the gateway on/off and switch
demo sandbox/live. Those toggles override the `.env` defaults.

**Go live:** you need a **bKash Merchant account** (a personal bKash number will not work).
After merchant onboarding bKash gives you an app key, app secret, username and password.
Put them in `.env`, turn sandbox off, and serve the site over **HTTPS**:

```env
BKASH_ENABLED=true
BKASH_SANDBOX=false
BKASH_APP_KEY=your-merchant-app-key
BKASH_APP_SECRET=your-merchant-app-secret
BKASH_USERNAME=your-merchant-username
BKASH_PASSWORD=your-merchant-password
```

Then run `php artisan config:clear`. Demo credentials are never used in live mode; if live
credentials are missing, the gateway option simply does not appear at checkout.

**Localhost callback note:** after checkout, bKash redirects the customer's browser back to
`/bkash/callback` on your site. With `php artisan serve` that is `http://127.0.0.1:8000/bkash/callback`,
which works as a browser redirect in sandbox. If bKash ever rejects a localhost callback URL
for your merchant/sandbox app, expose the site through an HTTPS tunnel (for example ngrok),
set `APP_URL` to the tunnel URL, and test through that URL instead.

## Tests

```bash
php artisan test --filter=KidsZoneTest
```

Feature tests cover the home page, shop filtering, guest checkout redirect, role protection
for `/admin`, admin product/category creation, checkout creating an order and decrementing stock,
order tracking, and customers only seeing their own orders. Tests run on in-memory SQLite
(configured in `phpunit.xml`), so they do not touch your MySQL database.

## Notes

- Payments: Cash on Delivery, manual bKash/Nagad with Transaction ID verification by the admin,
  plus the bKash Tokenized Checkout gateway (see below).
- Product/category images can be uploaded (stored on the `public` disk, needs `storage:link`)
  or set as a full image URL. Demo products use Unsplash image URLs.
- Order numbers look like `KZ-20261223-AB12`. Order statuses:
  `pending → confirmed → processing → shipped → delivered` (or `cancelled`).
