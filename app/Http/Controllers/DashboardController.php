<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MonetData;
use App\Models\LosReport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // ===================================================================
        // === DASHBOARD DATA CALCULATION WITH DETAILED LOGGING ===
        // ===================================================================

        // Get all distinct status values untuk debugging
        $distinctStatuses = MonetData::select('status')
            ->distinct()
            ->whereNotNull('status')
            ->pluck('status')
            ->toArray();
        Log::info('Available status values in database:', $distinctStatuses);

        // Log current data distribution for debugging
        $allData = MonetData::select('status')->get();
        $statusCounts = $allData->groupBy('status');
        Log::info('Dashboard data counts by status:', $statusCounts->map->count()->toArray());

        // Hitung total untuk setiap status dengan benar
        $totalOnline = MonetData::where('status', 'Online')->count();
        $totalLoss = MonetData::where('status', 'LOS')->count();
        $totalOffline = MonetData::where('status', 'Offline')->count();
        $totalAll = MonetData::count();

        // Additional validation - pastikan total sesuai
        $calculatedTotal = $totalOnline + $totalLoss + $totalOffline;
        if ($calculatedTotal !== $totalAll) {
            Log::warning("Total mismatch! Calculated: {$calculatedTotal}, Actual: {$totalAll}");

            // Cek apakah ada status lain yang belum dihitung
            $otherStatuses = MonetData::whereNotIn('status', ['Online', 'LOS', 'Offline'])
                ->orWhereNull('status')
                ->select('status')
                ->get()
                ->groupBy('status');
            Log::warning('Other status values found:', $otherStatuses->map->count()->toArray());
        }

        Log::info("Dashboard counts - Online: {$totalOnline}, LOS: {$totalLoss}, Offline: {$totalOffline}, Total: {$totalAll}");

        // Hitung persentase untuk dashboard cards
        $yesterdayStart = Carbon::yesterday()->startOfDay();
        $yesterdayEnd = Carbon::yesterday()->endOfDay();

        $yesterdayOnline = MonetData::where('status', 'Online')
            ->whereBetween('last_updated', [$yesterdayStart, $yesterdayEnd])
            ->count();
        $yesterdayLoss = MonetData::where('status', 'LOS')
            ->whereBetween('last_updated', [$yesterdayStart, $yesterdayEnd])
            ->count();
        $yesterdayOffline = MonetData::where('status', 'Offline')
            ->whereBetween('last_updated', [$yesterdayStart, $yesterdayEnd])
            ->count();

        // Calculate percentage changes (dengan handling untuk divide by zero)
        $onlineChange = $yesterdayOnline > 0 ? round((($totalOnline - $yesterdayOnline) / $yesterdayOnline) * 100, 1) : 0;
        $lossChange = $yesterdayLoss > 0 ? round((($totalLoss - $yesterdayLoss) / $yesterdayLoss) * 100, 1) : 0;
        $offlineChange = $yesterdayOffline > 0 ? round((($totalOffline - $yesterdayOffline) / $yesterdayOffline) * 100, 1) : 0;
        // ===================================================================

        // Memuat data laporan loss terbaru - hanya yang masih LOS
        $recentLosReports = LosReport::with('monetData')
            ->whereHas('monetData', function ($query) {
                $query->where('status', 'LOS');
            })
            ->where('is_reported', false)
            ->orderBy('waktu_terdeteksi', 'desc')
            ->limit(5)
            ->get();

        // Assign TL Bertugas based on wilayah mapping
        $tlMapping = [
            'KEBUMEN' => ['@Ridwan DS', '@Deni Uwouwooo', '@Mufti135'],
            'GOMBONG' => ['@Ridwan DS', '@Deni Uwouwooo', '@Mufti135'],
            'KAK' => ['@Ridwan DS', '@Deni Uwouwooo', '@Mufti135'],
            'KBM' => ['@Ridwan DS', '@Deni Uwouwooo', '@Mufti135'],
            'KTW' => ['@Ridwan DS', '@Deni Uwouwooo', '@Mufti135'],
            'MAGELANG' => ['@Tegar Huda', '@Hamba Alloh Yang Dhoif', '@Mas Sondol'],
            'MGE' => ['@Tegar Huda', '@Hamba Alloh Yang Dhoif', '@Mas Sondol'],
            'MTY' => ['@Tegar Huda', '@Hamba Alloh Yang Dhoif', '@Mas Sondol'],
            'MUNTILAN' => ['@Candranaresh', '@Ratno135', '@Milkasekaralea'],
            'SWT' => ['@Candranaresh', '@Ratno135', '@Milkasekaralea'],
            'MUN' => ['@Candranaresh', '@Ratno135', '@Milkasekaralea'],
            'MNK' => ['@Candranaresh', '@Ratno135', '@Milkasekaralea'],
            'PURWOREJO' => ['@Candranaresh', '@Cilapop', '@Ilhamjatisatria'],
            'PWJ' => ['@Candranaresh', '@Cilapop', '@Ilhamjatisatria'],
            'KTA' => ['@Candranaresh', '@Cilapop', '@Ilhamjatisatria'],
            'TEMANGGUNG' => ['@Ian 90', '@Andiwk', '@Pertamina Dex'],
            'TEM' => ['@Ian 90', '@Andiwk', '@Pertamina Dex'],
            'PRN' => ['@Ian 90', '@Andiwk', '@Pertamina Dex'],
            'WONOSOBO' => ['@Ian 90', '@Jibranghozali', '@Azzphie'],
            'WOS' => ['@Ian 90', '@Jibranghozali', '@Azzphie'],
        ];

        foreach ($recentLosReports as $report) {
            if (empty($report->tl_bertugas)) {
                $wilayahRaw = strtoupper(trim($report->monetData->witel ?? $report->monetData->location ?? ''));
                $wilayah = $wilayahRaw;
                if (isset($tlMapping[$wilayah])) {
                    $tList = $tlMapping[$wilayah];
                    $report->tl_bertugas = implode(', ', $tList);
                } else {
                    $report->tl_bertugas = 'TL Tidak Diketahui';
                }
            }
        }

        Log::info("Recent LOS reports count: " . $recentLosReports->count());

        // Ambil data witel yang unik dari database untuk dropdown region
        $availableWitels = MonetData::select('witel')
            ->distinct()
            ->whereNotNull('witel')
            ->where('witel', '!=', '')
            ->where('witel', '!=', 'Unknown')
            ->orderBy('witel')
            ->pluck('witel')
            ->filter()
            ->values();

        Log::info("Available witels for dropdown:", $availableWitels->toArray());

        return view('dashboard', compact(
            'totalOnline',
            'totalLoss',
            'totalOffline',
            'totalAll',
            'onlineChange',
            'lossChange',
            'offlineChange',
            'recentLosReports',
            'availableWitels'
        ));
    }

    public function getChartDataApi(Request $request)
    {
        try {
            $region = $request->input('region', 'all');
            $timePeriod = $request->input('time_period', '7_hari');

            Log::info("Chart API called with region: {$region}, time_period: {$timePeriod}");

            $query = MonetData::query();

            // Filter berdasarkan wilayah
            if ($region !== 'all') {
                $query->where('witel', $region);
                Log::info("Filtering by region: {$region}");
            }

            // Filter berdasarkan periode waktu
            if ($timePeriod == '7_hari') {
                $query->where('last_updated', '>=', now()->subDays(7));
            } elseif ($timePeriod == '24_jam') {
                $query->where('last_updated', '>=', now()->subHours(24));
            } elseif ($timePeriod == '30_hari') {
                $query->where('last_updated', '>=', now()->subDays(30));
            } elseif ($timePeriod == '3_hari') {
                $query->where('last_updated', '>=', now()->subDays(3));
            }

            // Debug: cek total data yang akan diproses
            $totalDataInQuery = $query->count();
            Log::info("Total data in query before aggregation: {$totalDataInQuery}");

            // Aggregate data berdasarkan tanggal
            $dataForChart = $query->select(
                DB::raw('DATE(last_updated) as tanggal'),
                DB::raw('COUNT(CASE WHEN status = "LOS" THEN 1 END) as loss_count'),
                DB::raw('COUNT(CASE WHEN status = "Online" THEN 1 END) as online_count'),
                DB::raw('COUNT(CASE WHEN status = "Offline" THEN 1 END) as offline_count'),
                DB::raw('COUNT(*) as total_count')
            )
                ->groupBy('tanggal')
                ->orderBy('tanggal', 'asc')
                ->get();

            Log::info("Chart data query result count: " . $dataForChart->count());
            Log::info("Chart data query result:", $dataForChart->toArray());

            // Jika tidak ada data dalam periode yang dipilih, buat data kosong untuk hari ini
            if ($dataForChart->isEmpty()) {
                Log::warning("No data found for the selected period, creating empty data for today");

                // Get current totals untuk ditampilkan
                $todayOnline = MonetData::where('status', 'Online')->count();
                $todayLoss = MonetData::where('status', 'LOS')->count();
                $todayOffline = MonetData::where('status', 'Offline')->count();

                return response()->json([
                    'labels' => [Carbon::now()->format('d/m')],
                    'loss' => [$todayLoss],
                    'online' => [$todayOnline],
                    'offline' => [$todayOffline],
                    'total_processed' => $todayOnline + $todayLoss + $todayOffline,
                    'debug_info' => [
                        'region' => $region,
                        'time_period' => $timePeriod,
                        'data_points' => 1,
                        'note' => 'No data in selected period, showing current totals'
                    ]
                ]);
            }

            $labels = $dataForChart->pluck('tanggal')->map(fn($date) => Carbon::parse($date)->format('d/m'));
            $lossData = $dataForChart->pluck('loss_count');
            $onlineData = $dataForChart->pluck('online_count');
            $offlineData = $dataForChart->pluck('offline_count');

            // Debug logging
            Log::info("Chart data prepared - Labels: " . $labels->toJson());
            Log::info("Online data: " . $onlineData->toJson());
            Log::info("Loss data: " . $lossData->toJson());
            Log::info("Offline data: " . $offlineData->toJson());

            return response()->json([
                'labels' => $labels,
                'loss' => $lossData,
                'online' => $onlineData,
                'offline' => $offlineData,
                'total_processed' => $dataForChart->sum('total_count'),
                'debug_info' => [
                    'region' => $region,
                    'time_period' => $timePeriod,
                    'data_points' => $dataForChart->count(),
                    'total_in_period' => $totalDataInQuery
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error in getChartDataApi: ' . $e->getMessage() . ' | Trace: ' . $e->getTraceAsString());
            return response()->json([
                'error' => 'Failed to fetch chart data',
                'message' => $e->getMessage(),
                'debug_region' => $request->input('region', 'all'),
                'debug_time_period' => $request->input('time_period', '7_hari')
            ], 500);
        }
    }
}
