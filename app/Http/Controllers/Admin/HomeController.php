<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function __invoke()
    {
        $today = today();
        $paid = fn () => Order::query()->whereNotNull('paid_at');

        $todayRevenue = (float) $paid()->whereDate('paid_at', $today)->sum('total');
        $yesterdayRevenue = (float) $paid()->whereDate('paid_at', $today->copy()->subDay())->sum('total');
        $todayOrders = Order::whereDate('created_at', $today)->count();
        $from = $today->copy()->subDays(29);
        $month = $paid()->where('paid_at', '>=', $from);
        $monthRevenue = (float) (clone $month)->sum('total');
        $monthOrders = (clone $month)->count();

        // pendapatan 14 hari
        $daily = $paid()->where('paid_at', '>=', $today->copy()->subDays(13))
            ->selectRaw('DATE(paid_at) d, SUM(total) t, COUNT(*) c')->groupBy('d')->pluck('t', 'd');
        $days = collect(range(13, 0))->map(function ($i) use ($today, $daily) {
            $d = $today->copy()->subDays($i);
            return ['label' => $d->locale('id')->translatedFormat('D j'), 'value' => (float) ($daily[$d->toDateString()] ?? 0), 'today' => $i === 0];
        });

        // jam ramai (30 hari)
        $hours = Order::where('created_at', '>=', $from)->selectRaw('HOUR(created_at) h, COUNT(*) c')->groupBy('h')->pluck('c', 'h');
        $hourly = collect(range(8, 21))->map(fn ($h) => ['label' => sprintf('%02d', $h), 'value' => (int) ($hours[$h] ?? 0)]);

        // menu terlaris 30 hari
        $top = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')->join('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->where('orders.created_at', '>=', $from)
            ->selectRaw('products.id, products.name, categories.color, categories.slug, SUM(order_items.quantity) qty, SUM(order_items.price * order_items.quantity) revenue')
            ->groupBy('products.id', 'products.name', 'categories.color', 'categories.slug')->orderByDesc('qty')->limit(6)->get();

        // metode bayar 30 hari
        $methods = (clone $month)->selectRaw('COALESCE(payment_method, "cash") m, SUM(total) t')->groupBy('m')->pluck('t', 'm')->map(fn ($v) => (float) $v)->sortDesc();

        $lowIngredients = class_exists(\App\Models\SupplierItem::class)
            ? \App\Models\SupplierItem::whereColumn('current_stock', '<=', 'min_stock')->orderBy('current_stock')->limit(5)->get()
            : collect();

        return view('home', [
            'todayRevenue' => $todayRevenue,
            'revenueChange' => $yesterdayRevenue > 0 ? round(($todayRevenue - $yesterdayRevenue) / $yesterdayRevenue * 100) : null,
            'todayOrders' => $todayOrders,
            'avgTicket' => $monthOrders ? $monthRevenue / $monthOrders : 0,
            'monthRevenue' => $monthRevenue,
            'monthOrders' => $monthOrders,
            'customersCount' => Customer::count(),
            'openOrders' => Order::whereNull('paid_at')->whereDate('created_at', '>=', $today->copy()->subDay())->count(),
            'days' => $days,
            'hourly' => $hourly,
            'top' => $top,
            'methods' => $methods,
            'lowProducts' => Product::where('status', true)->where('quantity', '<', (int) (config('settings.warning_quantity') ?: 10))->orderBy('quantity')->limit(5)->get(),
            'lowIngredients' => $lowIngredients,
        ]);
    }
}
