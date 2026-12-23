<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'name', 'slug', 'sku', 'brand', 'age_group',
        'short_description', 'description', 'price', 'compare_price',
        'stock', 'sold_count', 'image', 'gallery', 'is_featured', 'is_active',
        'meta_title', 'meta_description', 'meta_keywords', 'tags',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'compare_price' => 'decimal:2',
            'stock' => 'integer',
            'sold_count' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'gallery' => 'array',
            'tags' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product) {
            if (empty($product->slug)) {
                $base = Str::slug($product->name);
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->whereKeyNot($product->getKey())->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $product->slug = $slug;
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public static function resolveImageUrl(?string $image): string
    {
        if (! $image) {
            return 'https://images.unsplash.com/photo-1515488042361-ee00e0ddd4e4?auto=format&fit=crop&w=800&q=80';
        }
        if (Str::startsWith($image, ['http://', 'https://', '//'])) {
            return $image;
        }

        return Storage::disk('public')->url($image);
    }

    public function getImageUrlAttribute(): string
    {
        return static::resolveImageUrl($this->image);
    }

    /** Gallery image values (paths/URLs), excluding the main image. */
    public function getGalleryImagesAttribute(): array
    {
        return array_values(array_filter((array) ($this->gallery ?? [])));
    }

    /** All product images as resolved URLs: main image first, then gallery. */
    public function getAllImagesAttribute(): array
    {
        $images = array_merge([$this->image], $this->gallery_images);
        $urls = [];
        foreach ($images as $image) {
            if (! $image) {
                continue;
            }
            $url = static::resolveImageUrl($image);
            if (! in_array($url, $urls, true)) {
                $urls[] = $url;
            }
        }

        return $urls ?: [static::resolveImageUrl(null)];
    }

    public function getSeoTitleAttribute(): string
    {
        return $this->meta_title ?: $this->name;
    }

    public function getSeoDescriptionAttribute(): ?string
    {
        return $this->meta_description ?: $this->short_description;
    }

    public function getSeoKeywordsAttribute(): ?string
    {
        if ($this->meta_keywords) {
            return $this->meta_keywords;
        }

        return ! empty($this->tags) ? implode(', ', (array) $this->tags) : null;
    }

    public function getDiscountPercentAttribute(): ?int
    {
        if ($this->compare_price && (float) $this->compare_price > (float) $this->price) {
            return (int) round((1 - (float) $this->price / (float) $this->compare_price) * 100);
        }

        return null;
    }

    public function getAverageRatingAttribute(): float
    {
        if (array_key_exists('reviews_avg_rating', $this->attributes) && $this->attributes['reviews_avg_rating'] !== null) {
            return round((float) $this->attributes['reviews_avg_rating'], 1);
        }
        if ($this->relationLoaded('reviews')) {
            return round((float) $this->reviews->avg('rating'), 1);
        }

        return round((float) $this->reviews()->avg('rating'), 1);
    }

    public function getReviewsCountAttribute(): int
    {
        if (array_key_exists('reviews_count', $this->attributes)) {
            return (int) $this->attributes['reviews_count'];
        }
        if ($this->relationLoaded('reviews')) {
            return $this->reviews->count();
        }

        return $this->reviews()->count();
    }

    public function getInStockAttribute(): bool
    {
        return $this->stock > 0;
    }
}
