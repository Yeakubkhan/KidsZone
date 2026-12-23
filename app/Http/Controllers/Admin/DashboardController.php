<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'revenue' => (float) Order::where('status', 'delivered')->sum('total'),
            'orders' => Order::count(),
            'pending_orders' => Order::where('status', 'pending')->count(),
            'products' => Product::count(),
            'customers' => User::where('role', 'customer')->count(),
            'unread_messages' => ContactMessage::where('is_read', false)->count(),
        ];
        $recentOrders = Order::with('user')->latest()->take(8)->get();
        $lowStock = Product::where('stock', '<=', 5)->orderBy('stock')->take(8)->get();
        $byStatus = Order::selectRaw('status, COUNT(*) as total')->groupBy('status')
            ->pluck('total', 'status');

        $sales = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $sales[] = [
                'label' => $day->format('D'),
                'total' => (float) Order::where('status', 'delivered')
                    ->whereDate('created_at', $day->toDateString())->sum('total'),
            ];
        }
        $maxSale = max(1, collect($sales)->max('total'));

        return view('admin.dashboard', compact('stats', 'recentOrders', 'lowStock', 'byStatus', 'sales', 'maxSale'));
    }
}
