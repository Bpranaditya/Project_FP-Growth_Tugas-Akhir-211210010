<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\Item;
use App\Models\TransactionCategory;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /*** Display the dashboard page* @return \Illuminate\View\View*/
    public function index()
    {
        return view('dashboard.index');
    }
    /*** Get dashboard statistics
     * @return \Illuminate\Http\JsonResponse*/
    public function getStats(): JsonResponse
    {
        try {
            $stats = [
                'transactions' => Transaction::count(),
                'items' => Item::count(),
                'categories' => TransactionCategory::count(),
                'events' => Event::count(),
            ];
            
            return response()->json($stats, 200);
            
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to load dashboard statistics',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function getAdditionalData(): JsonResponse
    {
        try {
            // Transaksi per bulan (6 bulan terakhir)
            $monthlyTransactions = Transaction::selectRaw('DATE_FORMAT(tanggal, "%Y-%m") as month, COUNT(*) as total')
                ->where('tanggal', '>=', now()->subMonths(6))
                ->groupBy('month')
                ->orderBy('month')
                ->get();
            
            // Total revenue
            $totalRevenue = Transaction::sum('harga_total');
            
            // Transaksi hari ini
            $todayTransactions = Transaction::whereDate('tanggal', today())->count();
            
            // Item terpopuler (berdasarkan transaction_items)
            $popularItems = DB::table('transaction_items')
                ->join('items', 'transaction_items.item_id', '=', 'items.id')
                ->selectRaw('items.nama_item, SUM(transaction_items.jumlah_item) as total_quantity')
                ->groupBy('items.id', 'items.nama_item')
                ->orderByDesc('total_quantity')
                ->limit(5)
                ->get();
            
            // Event terpopuler
            $popularEvents = Transaction::join('events', 'transactions.events_id', '=', 'events.id')
                ->selectRaw('events.jenis_acara, COUNT(*) as total_transactions, SUM(harga_total) as total_revenue')
                ->groupBy('events.id', 'events.jenis_acara')
                ->orderByDesc('total_transactions')
                ->limit(5)
                ->get();
            
            return response()->json([
                'monthly_transactions' => $monthlyTransactions,
                'total_revenue' => $totalRevenue,
                'today_transactions' => $todayTransactions,
                'popular_items' => $popularItems,
                'popular_events' => $popularEvents,
            ], 200);
            
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to load additional dashboard data',
                'message' => $e->getMessage()
            ], 500);
        }
    }
   public function getAvailableYears(): JsonResponse
    {
        try {
            $years = Transaction::selectRaw('YEAR(tanggal) as year')
                ->distinct()
                ->orderBy('year', 'desc')
                ->pluck('year');
            
            return response()->json(['years' => $years], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to load available years',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get chart data based on filter type
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getChartData(Request $request): JsonResponse
    {
        try {
            $filterType = $request->input('filter_type'); // 'yearly' or 'monthly'
            $year = $request->input('year');
            $month = $request->input('month');

            if ($filterType === 'yearly') {
                // Data untuk setiap bulan dalam satu tahun
                $data = Transaction::selectRaw('MONTH(tanggal) as month, SUM(harga_total) as total')
                    ->whereYear('tanggal', $year)
                    ->groupBy('month')
                    ->orderBy('month')
                    ->get();

                $chartData = [];
                $labels = [];
                
                // Inisialisasi semua bulan
                $monthNames = [
                    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
                    5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',    
                    9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
                ];

                for ($i = 1; $i <= 12; $i++) {
                    $labels[] = $monthNames[$i];
                    $found = $data->firstWhere('month', $i);
                    $chartData[] = $found ? (float)$found->total : 0;
                }

            } else if ($filterType === 'monthly') {
                // Data untuk setiap hari dalam satu bulan
                $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
                
                $data = Transaction::selectRaw('DAY(tanggal) as day, SUM(harga_total) as total')
                    ->whereYear('tanggal', $year)
                    ->whereMonth('tanggal', $month)
                    ->groupBy('day')
                    ->orderBy('day')
                    ->get();

                $chartData = [];
                $labels = [];

                for ($i = 1; $i <= $daysInMonth; $i++) {
                    $labels[] = $i;
                    $found = $data->firstWhere('day', $i);
                    $chartData[] = $found ? (float)$found->total : 0;
                }
            } else {
                return response()->json(['error' => 'Invalid filter type'], 400);
            }

            return response()->json([
                'labels' => $labels,
                'data' => $chartData,
                'filter_info' => [
                    'type' => $filterType,
                    'year' => $year,
                    'month' => $month
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to load chart data',
                'message' => $e->getMessage()
            ], 500);
        }
    }
} 
