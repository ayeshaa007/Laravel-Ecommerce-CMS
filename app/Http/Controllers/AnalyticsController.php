<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to, $preset] = $this->resolveRange($request);

        // Revenue is recognised on delivery (COD). Archived delivered orders
        // stay eligible for historical reporting; archived open orders and
        // cancelled orders are never revenue.
        $revenue = (clone $this->baseOrderQuery($from, $to))
            ->revenueEligible()
            ->sum('total_amount');

        $deliveredOrderCount = (clone $this->baseOrderQuery($from, $to))
            ->revenueEligible()
            ->count();

        $aov = $deliveredOrderCount > 0 ? $revenue / $deliveredOrderCount : 0;

        // Operational backlog: active orders only, matching the date range.
        $pendingFulfillment = Order::active()
            ->whereIn('status', ['pending', 'processing'])
            ->whereBetween('created_at', [$from, $to])
            ->count();

        $lowStockCount = Product::lowStock()->count();

        // Daily series: zero-filled so charts never show misleading gaps.
        $daily = $this->dailySeries($from, $to);

        return view('admin.analytics', compact(
            'revenue', 'deliveredOrderCount', 'aov', 'pendingFulfillment',
            'lowStockCount', 'daily', 'from', 'to', 'preset'
        ));
    }

    /** Data source for Chart.js (separate endpoint keeps the page cacheable). */
    public function series(Request $request)
    {
        [$from, $to] = $this->resolveRange($request, needsPreset: false);

        return response()->json($this->dailySeries($from, $to));
    }

    private function resolveRange(Request $request, bool $needsPreset = true): array
    {
        $preset = $request->input('preset', '30d');

        $to = now()->endOfDay();

        $from = match ($preset) {
            'today' => now()->startOfDay(),
            '7d'    => now()->subDays(6)->startOfDay(),
            '30d'   => now()->subDays(29)->startOfDay(),
            'custom' => [
                $request->date('from')?->startOfDay() ?? now()->subDays(29)->startOfDay(),
                $request->date('to')?->endOfDay() ?? $to,
            ][0],
            default => now()->subDays(29)->startOfDay(),
        };

        if ($preset === 'custom') {
            $to = $request->date('to')?->endOfDay() ?? $to;
        }

        return [$from, $to, $preset];
    }

    private function baseOrderQuery($from, $to)
    {
        return Order::whereBetween('created_at', [$from, $to]);
    }

    private function dailySeries($from, $to): array
    {
        $revenue = $this->baseOrderQuery($from, $to)
            ->revenueEligible()
            ->select(DB::raw('DATE(created_at) as day'), DB::raw('SUM(total_amount) as total'))
            ->groupBy('day')
            ->pluck('total', 'day');

        $orders = $this->baseOrderQuery($from, $to)
            ->revenueEligible()
            ->select(DB::raw('DATE(created_at) as day'), DB::raw('COUNT(*) as count'))
            ->groupBy('day')
            ->pluck('count', 'day');

        $series = [];

        for ($date = $from->copy()->startOfDay(); $date->lte($to); $date->addDay()) {
            $key = $date->toDateString();

            $series[] = [
                'date'    => $key,
                'revenue' => (float) ($revenue[$key] ?? 0),
                'orders'  => (int) ($orders[$key] ?? 0),
            ];
        }

        return $series;
    }
}
