<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $period = in_array($request->query('period'), ['weekly', 'monthly'], true)
            ? $request->query('period') : 'daily';

        $lowStock = Product::where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->whereColumn('stock_quantity', '<=', 'minimum_stock');

        $cards = [
            'Total Products' => Product::count(),
            'Total Categories' => Category::count(),
            'Total Sales' => '₱' . number_format((float) Sale::sum('total'), 2),
            'Total Customers' => Customer::count(),
            'Low Stock Products' => (clone $lowStock)->count(),
            'Out of Stock Products' => Product::where('is_active', true)->where('stock_quantity', 0)->count(),
        ];

        return view('dashboard', [
            'cards' => $cards,
            'period' => $period,
            'chart' => $this->chart($period),
            'recent' => Sale::latest('sold_at')->take(5)->get(),
            'top' => SaleItem::selectRaw('product_id, product_name, SUM(quantity) as sold')
                ->groupBy('product_id', 'product_name')
                ->orderByDesc('sold')->take(5)->get(),
            'lowStock' => $lowStock->orderBy('stock_quantity')->take(5)->get(),
        ]);
    }

    // Sales totals per day (7), week (8) or month (12), oldest first.
    private function chart(string $period): array
    {
        [$count, $start, $step, $label] = match ($period) {
            'weekly' => [8, now()->startOfWeek()->subWeeks(7), 'addWeek', 'M d'],
            'monthly' => [12, now()->startOfMonth()->subMonths(11), 'addMonth', 'M Y'],
            default => [7, now()->startOfDay()->subDays(6), 'addDay', 'M d'],
        };

        $sales = Sale::where('sold_at', '>=', $start)->get(['total', 'sold_at']);
        $rows = [];

        for ($i = 0; $i < $count; $i++) {
            $end = $start->copy()->{$step}();
            $rows[$start->format($label)] = (float) $sales
                ->filter(fn ($sale) => $sale->sold_at >= $start && $sale->sold_at < $end)
                ->sum('total');
            $start = $end;
        }

        return $rows;
    }
}
