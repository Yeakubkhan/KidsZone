<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request)
    {
        $products = $request->user()->wishlistProducts()
            ->active()->with('category')->withCount('reviews')->withAvg('reviews', 'rating')
            ->latest('wishlists.created_at')->paginate(12);

        return view('storefront.wishlist', compact('products'));
    }

    public function toggle(Request $request, Product $product)
    {
        $existing = Wishlist::where('user_id', $request->user()->id)
            ->where('product_id', $product->id)->first();
        if ($existing) {
            $existing->delete();

            return back()->with('success', $product->name.' removed from wishlist.');
        }
        Wishlist::create(['user_id' => $request->user()->id, 'product_id' => $product->id]);

        return back()->with('success', $product->name.' added to wishlist.');
    }
}
