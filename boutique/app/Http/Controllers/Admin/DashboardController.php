<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $lowStockThreshold = (int) Setting::get('low_stock_threshold', 5);

        $cancelled = OrderStatus::Annulee;

        $newOrdersCount = Order::query()->where('status', OrderStatus::Nouvelle)->count();

        $ordersTodayQuery = Order::query()
            ->whereDate('created_at', today())
            ->where('status', '!=', $cancelled);

        $ordersTodayCount = (clone $ordersTodayQuery)->count();
        $revenueToday = (int) (clone $ordersTodayQuery)->sum('total');

        $monthQuery = Order::query()
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->where('status', '!=', $cancelled);

        $revenueMonth = (int) (clone $monthQuery)->sum('total');
        $ordersMonthCount = (clone $monthQuery)->count();
        $averageBasket = $ordersMonthCount > 0 ? (int) round($revenueMonth / $ordersMonthCount) : 0;

        $productsCount = Product::query()->count();
        $visibleProductsCount = Product::query()->where('is_visible', true)->count();

        $lowStockProducts = Product::query()
            ->where('stock', '>', 0)
            ->where('stock', '<=', $lowStockThreshold)
            ->orderBy('stock')
            ->take(5)
            ->get();

        $outOfStockCount = Product::query()->where('stock', 0)->count();

        $recentOrders = Order::query()->latest()->take(5)->get();

        $topProducts = OrderItem::query()
            ->selectRaw('product_name, SUM(qty) as sold_qty, SUM(line_total) as revenue')
            ->groupBy('product_name')
            ->orderByDesc('sold_qty')
            ->take(5)
            ->get();

        return view('admin.dashboard', [
            'newOrdersCount' => $newOrdersCount,
            'ordersTodayCount' => $ordersTodayCount,
            'revenueToday' => $revenueToday,
            'revenueMonth' => $revenueMonth,
            'averageBasket' => $averageBasket,
            'productsCount' => $productsCount,
            'visibleProductsCount' => $visibleProductsCount,
            'lowStockThreshold' => $lowStockThreshold,
            'lowStockProducts' => $lowStockProducts,
            'outOfStockCount' => $outOfStockCount,
            'recentOrders' => $recentOrders,
            'topProducts' => $topProducts,
        ]);
    }
}
