<?php

namespace App\Support;

use App\Models\Product;
use App\Models\Setting;

/**
 * Shop-wide settings (name, contact, hero/promo banners) editable from
 * Admin -> Settings. Falls back to the original hardcoded values when a
 * setting has not been saved yet, so the site looks identical by default.
 */
class ShopSettings
{

    public static function defaults(): array
    {
        $img = fn (string $id) => "https://images.unsplash.com/photo-{$id}?auto=format&fit=crop&w=1200&q=80";

        return [
            // Shop identity
            'shop_name' => 'KidsZone',
            'shop_tagline' => 'Happy Kids, Happy Shopping',
            'shop_logo' => '',
            'footer_about' => 'Your online shop for toys, baby care, fashion and learning essentials - for a simple, happy and connected childhood.',

            // Contact details
            'hotline' => '01700-000000',
            'contact_email' => 'hello@kidszone.example',
            'contact_address' => 'Dhaka, Bangladesh',
            'facebook_url' => '#',
            'instagram_url' => '#',
            'tiktok_url' => '#',
            'youtube_url' => '#',
            'bkash_number' => '01700-000000',
            'nagad_number' => '01700-000000',

            // bKash gateway toggles: '' = use config/bkash.php defaults
            // (demo sandbox on). Admin -> Settings saves explicit '1'/'0'.
            'bkash_enabled' => '',
            'bkash_sandbox' => '',

            // Hero banner slides
            'hero_slide_1_badge' => 'New Arrival',
            'hero_slide_1_title' => 'Play, learn &',
            'hero_slide_1_accent' => 'grow happy',
            'hero_slide_1_title_suffix' => 'every day',
            'hero_slide_1_subtitle' => 'Discover our new collection of safe, colourful toys and essentials made for little hands and big imaginations.',
            'hero_slide_1_button_text' => 'Discover the collection',
            'hero_slide_1_button_link' => '/shop',
            'hero_slide_1_script' => "Feel\nthe joy",
            'hero_slide_1_image' => $img('1472162072942-cd5147eb3902'),

            'hero_slide_2_badge' => 'Back to School',
            'hero_slide_2_title' => 'School days made',
            'hero_slide_2_accent' => 'bright & easy',
            'hero_slide_2_title_suffix' => '',
            'hero_slide_2_subtitle' => 'Backpacks, books and learning kits your child will love - ready for a great school year.',
            'hero_slide_2_button_text' => 'Shop school essentials',
            'hero_slide_2_button_link' => '/shop?category=school-bags',
            'hero_slide_2_script' => "Ready\nto learn",
            'hero_slide_2_image' => $img('1503676260728-1c00da094a0b'),

            'hero_slide_3_badge' => 'Baby Care',
            'hero_slide_3_title' => 'Gentle care for your',
            'hero_slide_3_accent' => 'little one',
            'hero_slide_3_title_suffix' => '',
            'hero_slide_3_subtitle' => 'Soft fabrics, safe feeding gear and newborn essentials trusted by parents across Bangladesh.',
            'hero_slide_3_button_text' => 'Shop baby care',
            'hero_slide_3_button_link' => '/shop?category=baby-care',
            'hero_slide_3_script' => "Soft &\nsafe",
            'hero_slide_3_image' => $img('1519689680058-324335c77eba'),

            // Promo banner
            'promo_badge' => 'Special Offer',
            'promo_title' => 'Up to',
            'promo_accent' => '-30%',
            'promo_title_suffix' => 'on a selection of products',
            'promo_subtitle' => 'Equip your little ones with the best brands and take advantage of our limited-time offers. Extra 10% off with coupon KIDS10.',
            'promo_button_text' => 'See the offer',
            'promo_button_link' => '/shop',
            'promo_script' => "Play &\nStyle",
            'promo_image' => $img('1596461404969-9ae70f2830c1'),
        ];
    }

    public static function get(string $key, ?string $fallback = null): ?string
    {
        $values = self::values();
        if (array_key_exists($key, $values)) {
            return $values[$key];
        }

        return $fallback ?? (self::defaults()[$key] ?? null);
    }

    public static function all(): array
    {
        return array_merge(self::defaults(), self::values());
    }

    public static function update(array $values): void
    {
        Setting::setMany($values);
        self::forgetMemo();
    }

    /** Resolve a stored image value (full URL or public-disk path) to a URL. */
    public static function imageUrl(?string $image): ?string
    {
        if (! $image) {
            return null;
        }

        return Product::resolveImageUrl($image);
    }

    public static function logoUrl(): ?string
    {
        return self::imageUrl(self::get('shop_logo'));
    }

    /** @return array<int, array<string, ?string>> hero slides with resolved image URLs */
    public static function slides(): array
    {
        $slides = [];
        for ($i = 1; $i <= 3; $i++) {
            $slides[] = [
                'badge' => self::get("hero_slide_{$i}_badge"),
                'title' => self::get("hero_slide_{$i}_title"),
                'accent' => self::get("hero_slide_{$i}_accent"),
                'title_suffix' => self::get("hero_slide_{$i}_title_suffix"),
                'subtitle' => self::get("hero_slide_{$i}_subtitle"),
                'button_text' => self::get("hero_slide_{$i}_button_text"),
                'button_link' => self::get("hero_slide_{$i}_button_link") ?: '/shop',
                'script' => self::get("hero_slide_{$i}_script"),
                'image' => self::imageUrl(self::get("hero_slide_{$i}_image")),
            ];
        }

        return $slides;
    }

    public static function promo(): array
    {
        return [
            'badge' => self::get('promo_badge'),
            'title' => self::get('promo_title'),
            'accent' => self::get('promo_accent'),
            'title_suffix' => self::get('promo_title_suffix'),
            'subtitle' => self::get('promo_subtitle'),
            'button_text' => self::get('promo_button_text'),
            'button_link' => self::get('promo_button_link') ?: '/shop',
            'script' => self::get('promo_script'),
            'image' => self::imageUrl(self::get('promo_image')),
        ];
    }

    /**
     * Per-request memo stored on the app container (not a static property,
     * so it never leaks across requests/tests in long-running processes).
     */
    private static function values(): array
    {
        try {
            $app = app();
            if ($app->bound('shop-settings-values')) {
                return $app->make('shop-settings-values');
            }
            $values = Setting::allCached();
            $app->instance('shop-settings-values', $values);

            return $values;
        } catch (\Throwable) {
            return Setting::allCached();
        }
    }

    private static function forgetMemo(): void
    {
        try {
            app()->forgetInstance('shop-settings-values');
        } catch (\Throwable) {
            // No container (early console boot) - nothing memoised.
        }
    }
}
