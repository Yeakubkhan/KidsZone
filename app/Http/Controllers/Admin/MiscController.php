<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\NewsletterSubscriber;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MiscController extends Controller
{
    public function customers(Request $request)
    {
        $query = User::where('role', 'customer')->withCount('orders')
            ->withSum(['orders as delivered_total' => fn ($q) => $q->where('status', 'delivered')], 'total');
        if ($request->filled('search')) {
            $term = '%'.$request->search.'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)
                ->orWhere('email', 'like', $term)->orWhere('phone', 'like', $term));
        }
        $customers = $query->latest()->paginate(20)->withQueryString();

        return view('admin.customers', compact('customers'));
    }

    public function reviews()
    {
        $reviews = Review::with(['user', 'product'])->latest()->paginate(20);

        return view('admin.reviews', compact('reviews'));
    }

    public function destroyReview(Review $review)
    {
        $review->delete();

        return back()->with('success', 'Review deleted.');
    }

    public function coupons()
    {
        $coupons = Coupon::latest()->paginate(20);

        return view('admin.coupons.index', compact('coupons'));
    }

    public function createCoupon()
    {
        return view('admin.coupons.form', ['coupon' => new Coupon(['type' => 'percent', 'is_active' => true])]);
    }

    public function storeCoupon(Request $request)
    {
        Coupon::create($this->validatedCoupon($request));

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon created.');
    }

    public function editCoupon(Coupon $coupon)
    {
        return view('admin.coupons.form', compact('coupon'));
    }

    public function updateCoupon(Request $request, Coupon $coupon)
    {
        $coupon->update($this->validatedCoupon($request, $coupon));

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon updated.');
    }

    public function destroyCoupon(Coupon $coupon)
    {
        $coupon->delete();

        return back()->with('success', 'Coupon deleted.');
    }

    private function validatedCoupon(Request $request, ?Coupon $coupon = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('coupons', 'code')->ignore($coupon?->id)],
            'type' => ['required', Rule::in(['percent', 'fixed'])],
            'value' => ['required', 'numeric', 'min:0'],
            'min_order' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['code'] = Str::upper(trim($data['code']));
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    public function messages()
    {
        $messages = ContactMessage::latest()->paginate(20);

        return view('admin.messages.index', compact('messages'));
    }

    public function showMessage(ContactMessage $message)
    {
        $message->update(['is_read' => true]);

        return view('admin.messages.show', compact('message'));
    }

    public function destroyMessage(ContactMessage $message)
    {
        $message->delete();

        return redirect()->route('admin.messages.index')->with('success', 'Message deleted.');
    }

    public function subscribers()
    {
        $subscribers = NewsletterSubscriber::latest()->paginate(30);

        return view('admin.subscribers', compact('subscribers'));
    }

    public function destroySubscriber(NewsletterSubscriber $subscriber)
    {
        $subscriber->delete();

        return back()->with('success', 'Subscriber removed.');
    }
}
