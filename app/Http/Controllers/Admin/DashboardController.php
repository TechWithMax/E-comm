<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $from = isset($validated['date_from'])
            ? Carbon::parse($validated['date_from'])->startOfDay()
            : now()->subDays(29)->startOfDay();
        $to = isset($validated['date_to'])
            ? Carbon::parse($validated['date_to'])->endOfDay()
            : now()->endOfDay();

        $productQuery = Product::query();
        $variantQuery = ProductVariant::query()->where('is_active', true);

        $stats = [
            'products' => (clone $productQuery)->count(),
            'active_products' => (clone $productQuery)->where('status', Product::STATUS_ACTIVE)->count(),
            'new_products' => (clone $productQuery)->whereBetween('created_at', [$from, $to])->count(),
            'variants' => (clone $variantQuery)->count(),
            'low_stock' => (clone $variantQuery)->lowStock()->count(),
            'out_of_stock' => (clone $variantQuery)->outOfStock()->count(),
            'stock_units' => (int) (clone $variantQuery)->sum('stock_quantity'),
            'staff' => User::query()->whereHas('role', fn ($query) => $query->where('slug', '!=', Role::CUSTOMER))->count(),
            'inventory_value' => (float) DB::table('product_variants')
                ->join('products', 'products.id', '=', 'product_variants.product_id')
                ->whereNull('products.deleted_at')
                ->where('product_variants.is_active', true)
                ->selectRaw('COALESCE(SUM(product_variants.stock_quantity * COALESCE(products.cost_price, products.price)), 0) as value')
                ->value('value'),
        ];

        $movementTotals = DB::table('inventory_movements')
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('DATE(created_at) as day, SUM(ABS(quantity_change)) as total')
            ->groupByRaw('DATE(created_at)')
            ->pluck('total', 'day');

        $chartStart = $from->copy()->startOfDay();
        $chartEnd = $to->copy()->startOfDay();

        if ($chartStart->diffInDays($chartEnd) > 60) {
            $chartStart = $chartEnd->copy()->subDays(60);
        }

        $movementChart = collect();
        for ($day = $chartStart->copy(); $day->lte($chartEnd); $day->addDay()) {
            $movementChart->push([
                'label' => $day->format('M j'),
                'value' => (int) ($movementTotals[$day->toDateString()] ?? 0),
            ]);
        }

        $lowStockVariants = ProductVariant::query()
            ->with(['product', 'size', 'colour'])
            ->where('is_active', true)
            ->lowStock()
            ->orderBy('stock_quantity')
            ->limit(8)
            ->get();

        $recentMovements = InventoryMovement::query()
            ->with(['variant.product', 'user'])
            ->latest()
            ->limit(8)
            ->get();

        $recentActivity = AuditLog::query()
            ->with('user')
            ->latest('created_at')
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact(
            'stats',
            'movementChart',
            'lowStockVariants',
            'recentMovements',
            'recentActivity',
            'from',
            'to',
        ));
    }
}
