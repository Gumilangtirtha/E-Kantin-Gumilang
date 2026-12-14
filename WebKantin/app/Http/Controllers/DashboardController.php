<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Transaksi;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function analytics(): JsonResponse
    {
        $startDate = now()->subDays(6)->startOfDay();
        $endDate = now()->endOfDay();
        $dateExpression = 'DATE(COALESCE(tanggal, created_at))';
        $dailyRevenue = Transaksi::query()
            ->where('status', 'SELESAI')
            ->whereRaw('COALESCE(tanggal, created_at) BETWEEN ? AND ?', [
                $startDate->toDateTimeString(),
                $endDate->toDateTimeString(),
            ])
            ->selectRaw("{$dateExpression} as order_date, SUM(total_harga) as total")
            ->groupByRaw($dateExpression)
            ->pluck('total', 'order_date');

        $chartLabels = [];
        $chartRevenue = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $startDate->copy()->addDays($i);
            $chartLabels[] = $date->translatedFormat('d M');
            $chartRevenue[] = (float) ($dailyRevenue[$date->toDateString()] ?? 0);
        }

        return response()->json([
            'total_revenue' => (float) Transaksi::where('status', 'SELESAI')->sum('total_harga'),
            'total_orders' => Transaksi::count(),
            'pending_orders' => Transaksi::where('status', 'PENDING')->count(),
            'latest_completed_id' => (int) (Transaksi::where('status', 'SELESAI')->max('id') ?? 0),
            'chart_labels' => $chartLabels,
            'chart_revenue' => $chartRevenue,
        ])->header('Cache-Control', 'no-store, private');
    }

    /**
     * Display the dashboard with real-time analytics.
     */
    public function index()
    {
        $totalMenus = Menu::count();
        $totalOrders = Transaksi::count();
        $totalRevenue = Transaksi::where('status', 'SELESAI')->sum('total_harga');
        $pendingOrders = Transaksi::where('status', 'PENDING')->count();

        $recentTransactions = Transaksi::orderByRaw('COALESCE(tanggal, created_at) DESC')->take(5)->get();

        $startDate = now()->subDays(6)->startOfDay();
        $endDate = now()->endOfDay();
        $dateExpression = 'DATE(COALESCE(tanggal, created_at))';
        $dailyRevenue = Transaksi::query()
            ->where('status', 'SELESAI')
            ->whereRaw('COALESCE(tanggal, created_at) BETWEEN ? AND ?', [
                $startDate->toDateTimeString(),
                $endDate->toDateTimeString(),
            ])
            ->selectRaw("{$dateExpression} as order_date, SUM(total_harga) as total")
            ->groupByRaw($dateExpression)
            ->pluck('total', 'order_date');

        $chartLabels = [];
        $chartRevenue = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $startDate->copy()->addDays($i);
            $dateKey = $date->toDateString();
            $chartLabels[] = $date->translatedFormat('d M');
            $chartRevenue[] = (float) ($dailyRevenue[$dateKey] ?? 0);
        }

        $menuSales = [];
        foreach (Transaksi::query()->select('detail_pesanan')->cursor() as $transaksi) {
            foreach ($transaksi->detail_pesanan ?? [] as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $name = trim((string) ($item['nama_menu'] ?? ''));
                $quantity = filter_var($item['jumlah'] ?? null, FILTER_VALIDATE_INT);
                if ($name === '' || $quantity === false || $quantity < 1) {
                    continue;
                }

                $menuId = $item['menu_id'] ?? null;
                $key = $menuId !== null
                    ? 'menu:' . $menuId
                    : 'name:' . mb_strtolower($name);

                if (!isset($menuSales[$key])) {
                    $menuSales[$key] = [
                        'nama_menu' => $name,
                        'jumlah_terjual' => 0,
                    ];
                }

                $menuSales[$key]['jumlah_terjual'] += $quantity;
            }
        }
        $topMenus = collect($menuSales)
            ->sortByDesc('jumlah_terjual')
            ->take(5)
            ->values();

        return view('dashboard', compact(
            'totalMenus',
            'totalOrders',
            'totalRevenue',
            'pendingOrders',
            'recentTransactions',
            'chartLabels',
            'chartRevenue',
            'topMenus'
        ));
    }
}