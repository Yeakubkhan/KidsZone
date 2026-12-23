<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;

class StorefrontController extends Controller
{
    public function home()
    {
        $categories = Category::active()->orderBy('sort_order')->orderBy('name')->get();
        $bestSellers = Product::active()->with('category')
            ->withCount('reviews')->withAvg('reviews', 'rating')
            ->orderByDesc('is_featured')->orderByDesc('sold_count')->latest()
            ->take(8)->get();
        $newArrivals = Product::active()->with('category')
            ->withCount('reviews')->withAvg('reviews', 'rating')
            ->latest()->take(4)->get();

        return view('storefront.home', compact('categories', 'bestSellers', 'newArrivals'));
    }

    public function shop(Request $request)
    {
        $query = Product::active()->with('category')
            ->withCount('reviews')->withAvg('reviews', 'rating');

        if ($request->filled('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $request->category));
        }
        if ($request->filled('search')) {
            $term = '%'.$request->search.'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)
                ->orWhere('brand', 'like', $term)
                ->orWhere('short_description', 'like', $term)
                ->orWhere('tags', 'like', $term)
                ->orWhere('meta_keywords', 'like', $term));
        }
        if ($request->filled('min_price')) {
            $query->where('price', '>=', (float) $request->min_price);
        }
        if ($request->filled('max_price')) {
            $query->where('price', '<=', (float) $request->max_price);
        }
        if ($request->filled('age_group')) {
            $query->where('age_group', $request->age_group);
        }

        match ($request->sort) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'rating' => $query->orderByDesc('reviews_avg_rating'),
            'popular' => $query->orderByDesc('sold_count'),
            default => $query->latest(),
        };

        $products = $query->paginate(12)->withQueryString();
        $categories = Category::active()->withCount(['products' => fn ($q) => $q->active()])
            ->orderBy('sort_order')->get();
        $ageGroups = Product::active()->whereNotNull('age_group')->distinct()->pluck('age_group');

        return view('storefront.shop', compact('products', 'categories', 'ageGroups'));
    }

    public function product(Product $product)
    {
        abort_unless($product->is_active, 404);
        $product->load(['category', 'reviews.user']);
        $related = Product::active()->with('category')
            ->withCount('reviews')->withAvg('reviews', 'rating')
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)->latest()->take(4)->get();

        return view('storefront.product', compact('product', 'related'));
    }

    public function storeReview(Request $request, Product $product)
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);
        Review::updateOrCreate(
            ['user_id' => $request->user()->id, 'product_id' => $product->id],
            $data
        );

        return back()->with('success', 'Thank you! Your review has been saved.');
    }

    public function about()
    {
        return view('storefront.about');
    }

    public function contact()
    {
        return view('storefront.contact');
    }

    public function storeContact(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:3000'],
        ]);
        ContactMessage::create($data);

        return back()->with('success', 'Your message has been sent. We will reply soon.');
    }

    public function newsletter(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:150']]);
        NewsletterSubscriber::firstOrCreate(['email' => strtolower($data['email'])]);

        return back()->with('success', 'Subscribed! Welcome to the '.\App\Support\ShopSettings::get('shop_name').' family.');
    }

    public function track(Request $request)
    {
        $order = null;
        if ($request->filled('order_number') && $request->filled('phone')) {
            $order = Order::with('items')
                ->where('order_number', trim($request->order_number))
                ->where('phone', trim($request->phone))
                ->first();
            if (! $order) {
                return back()->withInput()->with('error', 'No order found with that order number and phone.');
            }
        }

        return view('storefront.track', compact('order'));
    }

    public function terms()
    {
        return view('storefront.terms');
    }

    public function privacy()
    {
        return view('storefront.privacy');
    }
}
