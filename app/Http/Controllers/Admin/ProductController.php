<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with('category')->withCount('reviews');
        if ($request->filled('search')) {
            $term = '%'.$request->search.'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('sku', 'like', $term));
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        $products = $query->latest()->paginate(15)->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create()
    {
        return view('admin.products.form', [
            'product' => new Product(['is_active' => true]),
            'categories' => Category::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['image'] = $this->handleImage($request, $data);
        $data['gallery'] = $this->handleGallery($request, $data);
        unset($data['image_url'], $data['image_file'], $data['gallery_files'], $data['gallery_urls'], $data['remove_gallery']);
        Product::create($data);

        return redirect()->route('admin.products.index')->with('success', 'Product created.');
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product);
        $data['image'] = $this->handleImage($request, $data, $product);
        $data['gallery'] = $this->handleGallery($request, $data, $product);
        unset($data['image_url'], $data['image_file'], $data['gallery_files'], $data['gallery_urls'], $data['remove_gallery']);
        $product->update($data);

        return redirect()->route('admin.products.index')->with('success', 'Product updated.');
    }

    public function destroy(Product $product)
    {
        if ($product->image && ! Str::startsWith($product->image, ['http://', 'https://', '//'])) {
            Storage::disk('public')->delete($product->image);
        }
        foreach ($product->gallery_images as $galleryImage) {
            if (! Str::startsWith($galleryImage, ['http://', 'https://', '//'])) {
                Storage::disk('public')->delete($galleryImage);
            }
        }
        $product->delete();

        return back()->with('success', 'Product deleted.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220', Rule::unique('products', 'slug')->ignore($product?->id)],
            'category_id' => ['nullable', 'exists:categories,id'],
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($product?->id)],
            'brand' => ['nullable', 'string', 'max:100'],
            'age_group' => ['nullable', 'string', 'max:50'],
            'short_description' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'price' => ['required', 'numeric', 'min:0'],
            'compare_price' => ['nullable', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'image_url' => ['nullable', 'url', 'max:1000'],
            'image_file' => ['nullable', 'image', 'max:4096'],
            'gallery_files' => ['nullable', 'array', 'max:8'],
            'gallery_files.*' => ['image', 'max:4096'],
            'gallery_urls' => ['nullable', 'string', 'max:5000'],
            'remove_gallery' => ['nullable', 'array'],
            'remove_gallery.*' => ['string', 'max:1000'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'meta_keywords' => ['nullable', 'string', 'max:500'],
            'tags' => ['nullable', 'string', 'max:1000'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_featured'] = $request->boolean('is_featured');
        $data['is_active'] = $request->boolean('is_active');
        if (! empty($data['slug'])) {
            $data['slug'] = Str::slug($data['slug']);
        }
        // Tags: comma-separated input -> trimmed, de-duplicated array
        $data['tags'] = collect(explode(',', (string) ($data['tags'] ?? '')))
            ->map(fn ($tag) => trim($tag))
            ->filter()
            ->unique(fn ($tag) => Str::lower($tag))
            ->take(20)
            ->values()
            ->all();
        foreach (['meta_title', 'meta_description', 'meta_keywords'] as $seoField) {
            $data[$seoField] = filled($data[$seoField] ?? null) ? trim($data[$seoField]) : null;
        }

        return $data;
    }

    /**
     * Merge kept existing gallery images + new uploads + new URLs (max 8).
     * Removed local files are deleted from the public disk.
     */
    private function handleGallery(Request $request, array $data, ?Product $product = null): array
    {
        $existing = $product ? $product->gallery_images : [];
        $remove = (array) ($data['remove_gallery'] ?? []);
        $kept = [];
        foreach ($existing as $image) {
            if (in_array($image, $remove, true)) {
                if (! Str::startsWith($image, ['http://', 'https://', '//'])) {
                    Storage::disk('public')->delete($image);
                }
                continue;
            }
            $kept[] = $image;
        }

        foreach ((array) $request->file('gallery_files', []) as $file) {
            if ($file) {
                $kept[] = $file->store('products/gallery', 'public');
            }
        }

        foreach (preg_split('/\r\n|\r|\n/', (string) ($data['gallery_urls'] ?? '')) as $line) {
            $url = trim($line);
            if ($url !== '' && filter_var($url, FILTER_VALIDATE_URL)) {
                $kept[] = $url;
            }
        }

        return array_slice(array_values(array_unique($kept)), 0, 8);
    }

    private function handleImage(Request $request, array $data, ?Product $product = null): ?string
    {
        if ($request->hasFile('image_file')) {
            if ($product && $product->image && ! Str::startsWith($product->image, ['http://', 'https://'])) {
                Storage::disk('public')->delete($product->image);
            }

            return $request->file('image_file')->store('products', 'public');
        }
        if (! empty($data['image_url'])) {
            return $data['image_url'];
        }

        return $product?->image;
    }
}

