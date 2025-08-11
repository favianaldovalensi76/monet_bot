<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LosReport;
use App\Models\MonetData; // Pastikan model ini diimpor
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use GuzzleHttp\Client; // Untuk Telegram Bot
use PhpOffice\PhpSpreadsheet\Spreadsheet; // Untuk Excel
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse; // Untuk streaming file Excel

class LosReportController extends Controller
{
    /**
     * Kirim laporan loss ke Telegram untuk 1 report.
     * @param \App\Models\LosReport $report
     * @return bool
     */
    public function sendToTelegram($report)
    {
        $telegramBotToken = config('services.telegram_bot.token');
        $telegramChatId = config('services.telegram_bot.chat_id.default'); // Ganti 'default' jika ada multi grup
        if (!$telegramBotToken || !$telegramChatId) {
            Log::error('Token bot atau Chat ID tidak dikonfigurasi.');
            return false;
        }
        $client = new \GuzzleHttp\Client();
        $message = "*Laporan LOS Terbaru:*\n"
            . "ND INET: " . $report->nomor_internet . "\n"
            . "Wilayah: " . ($report->monetData && $report->monetData->location ? $report->monetData->location : '-') . "\n"
            . "Status: " . ($report->monetData && $report->monetData->status ? $report->monetData->status : '-') . "\n"
            . "Alasan TL: " . ($report->keterangan_LOS ? $report->keterangan_LOS: '(Belum ada)') . "\n"
            . "Waktu Terdeteksi: " . ($report->waktu_terdeteksi ? $report->waktu_terdeteksi->format('d/m/Y H:i') : '-') . "\n";
        try {
            $response = $client->post("https://api.telegram.org/bot{$telegramBotToken}/sendMessage", [
                'json' => [
                    'chat_id' => $telegramChatId,
                    'text' => $message,
                    'parse_mode' => 'Markdown',
                ]
            ]);
            if ($response->getStatusCode() == 200) {
                $report->is_reported = true;
                $report->waktu_dilaporkan = now();
                $report->save();
                return true;
            }
        } catch (\Exception $e) {
            Log::error('Gagal kirim Telegram: ' . $e->getMessage());
        }
        return false;
    }
    public function index(Request $request)
    {
        $query = LosReport::query();

        // Filter berdasarkan Status Laporan
        if ($request->filled('status_laporan') && $request->status_laporan !== 'Semua') {
            if ($request->status_laporan == 'Belum Dilaporkan') {
                $query->where('is_reported', false);
            } elseif ($request->status_laporan == 'Sudah Dilaporkan') {
                $query->where('is_reported', true);
            }
        }

        // Join monet_data to get id_customer as nd_inet_number

        // Filter berdasarkan Waktu Pelaporan
        if ($request->filled('waktu_pelaporan')) {
            try {
                $date = Carbon::parse($request->waktu_pelaporan)->toDateString();
                $query->whereDate('waktu_dilaporkan', $date);
            } catch (\Exception $e) {
                Log::warning("Invalid date format for waktu_pelaporan: " . $request->waktu_pelaporan);
            }
        }

        // PENTING: Hanya tampilkan LOS reports yang device-nya masih dalam status LOS
        $query->whereHas('monetData', function($q) {
            $q->where('status', 'LOS');
        });

        // Join monet_data to get id_customer as nd_inet_number
        $query->leftJoin('monet_data', 'los_reports.nomor_internet', '=', 'monet_data.id_customer')
              ->addSelect('los_reports.*', 'monet_data.id_customer as nd_inet_number');

        $losReports = $query->orderBy('waktu_terdeteksi', 'desc')->paginate(10);

        // Debug logging
        Log::info("LOS Reports pagination info - Total: " . $losReports->total() . 
                  ", Current page: " . $losReports->currentPage() . 
                  ", Per page: " . $losReports->perPage() .
                  ", Last page: " . $losReports->lastPage());
        Log::info("Applied filters - status_laporan: " . ($request->status_laporan ?? 'none') . 
                  ", search_ndinet: " . ($request->search_ndinet ?? 'none') . 
                  ", waktu_pelaporan: " . ($request->waktu_pelaporan ?? 'none'));

        // Fallback TL Bertugas dan waktu_terdeteksi jika kosong
        $tlMapping = [
            'KEBUMEN' => ['Ridwan DS', 'Deni Uwouwooo', 'Mufti135'],
            'GOMBONG' => ['Ridwan DS', 'Deni Uwouwooo', 'Mufti135'],
            'KAK' => ['Ridwan DS', 'Deni Uwouwooo', 'Mufti135'],
            'KBM' => ['Ridwan DS', 'Deni Uwouwooo', 'Mufti135'],
            'KTW' => ['Ridwan DS', 'Deni Uwouwooo', 'Mufti135'],
            'MAGELANG' => ['Tegar Huda', 'Hamba Alloh Yang Dhoif', 'Mas Sondol'],
            'MGE' => ['Tegar Huda', 'Hamba Alloh Yang Dhoif', 'Mas Sondol'],
            'MTY' => ['Tegar Huda', 'Hamba Alloh Yang Dhoif', 'Mas Sondol'],
            'MUNTILAN' => ['Candranaresh', 'Ratno135', 'Milkasekaralea'],
            'SWT' => ['Candranaresh', 'Ratno135', 'Milkasekaralea'],
            'MUN' => ['Candranaresh', 'Ratno135', 'Milkasekaralea'],
            'MNK' => ['Candranaresh', 'Ratno135', 'Milkasekaralea'],
            'PURWOREJO' => ['Candranaresh', 'Cilapop', 'Ilhamjatisatria'],
            'PWJ' => ['Candranaresh', 'Cilapop', 'Ilhamjatisatria'],
            'KTA' => ['Candranaresh', 'Cilapop', 'Ilhamjatisatria'],
            'TEMANGGUNG' => ['Ian 90', 'Andiwk', 'Pertamina Dex'],
            'TEM' => ['Ian 90', 'Andiwk', 'Pertamina Dex'],
            'PRN' => ['Ian 90', 'Andiwk', 'Pertamina Dex'],
            'WONOSOBO' => ['Ian 90', 'Jibranghozali', 'Azzphie'],
            'WOS' => ['Ian 90', 'Jibranghozali', 'Azzphie'],
        ];

        foreach ($losReports as $report) {
            if (empty($report->tl_bertugas)) {
                $wilayahRaw = strtoupper(trim($report->monetData->witel ?? $report->monetData->location ?? ''));
                $wilayah = $mapping[$wilayahRaw] ?? $wilayahRaw;
                if (isset($tlMapping[$wilayah])) {
                    $tList = $tlMapping[$wilayah];
                    // Join all TL names in order, separated by comma
                    // Add '@' prefix to each TL name and join
                    $report->tl_bertugas = implode(', ', array_map(fn($name) => '@' . $name, $tList));
                } else {
                    $report->tl_bertugas = 'TL Tidak Diketahui';
                }
            }
            // Fallback waktu_terdeteksi dari MonetData jika null
            if (empty($report->waktu_terdeteksi) && $report->monetData && $report->monetData->last_seen_original) {
                $report->waktu_terdeteksi = Carbon::parse($report->monetData->last_seen_original);
            }
        }

        return view('laporan_los', compact('losReports'));
    }

    public function updateAlasanApi(Request $request, $id)
    {
        $request->validate([
            'keterangan_los' => 'nullable|string|max:255',
        ]);

        $losReport = LosReport::find($id);

        if (!$losReport) {
            return response()->json(['success' => false, 'message' => 'Laporan tidak ditemukan.'], 404);
        }

        $losReport->keterangan_los = $request->keterangan_los;
        $losReport->save();

        return response()->json(['success' => true, 'message' => 'Alasan berhasil diperbarui.', 'report' => $losReport]);
    }

    public function getUnreportedReportsApi()
    {
        // Mengambil laporan yang statusnya 'LOS' di monet_data DAN belum dilaporkan
        $unreportedLos = LosReport::where('is_reported', false)
                            ->join('monet_data', 'los_reports.nomor_internet', '=', 'monet_data.calling_station_id')
                            ->where('monet_data.status', 'LOS')
                            ->select('los_reports.*', 'monet_data.location', 'monet_data.status', 'monet_data.last_seen')
                            ->get();

        // Simulasi data TL Bertugas, karena tidak ada di database saat ini
        $tlNames = ['Budi Santoso', 'Citra Dewi', 'Fina Lestari', 'Bayu Samudra', 'Santi Dewi', 'Gita Saraswati'];

        $unreportedLos = $unreportedLos->map(function ($report) use ($tlNames) {
            $report->tl_bertugas = $tlNames[array_rand($tlNames)]; // Random TL for simulation
            $report->waktu_terdeteksi = Carbon::parse($report->last_seen)->format('d/m/Y H:i'); // Format waktu
            return $report;
        });

        return response()->json($unreportedLos);
    }

    public function kirimBotApi(Request $request)
    {
        $request->validate([
            'group_id' => 'required|string',
            'message' => 'required|string',
            'report_ids' => 'required|array', // Array of LosReport IDs
            'report_ids.*' => 'integer|exists:los_reports,id',
        ]);

        $telegramBotToken = config('services.telegram_bot.token');
        $telegramChatId = config('services.telegram_bot.chat_id.' . $request->group_id); // Ambil Chat ID berdasarkan group_id

        if (!$telegramBotToken || !$telegramChatId) {
            return response()->json(['success' => false, 'message' => 'Token bot atau Chat ID tidak dikonfigurasi dengan benar untuk grup ini.'], 500);
        }

        $client = new Client();
        try {
            $response = $client->post("https://api.telegram.org/bot{$telegramBotToken}/sendMessage", [
                'json' => [
                    'chat_id' => $telegramChatId,
                    'text' => $request->message,
                    'parse_mode' => 'Markdown', // Atau HTML
                ]
            ]);

            if ($response->getStatusCode() == 200) {
                // Tandai laporan sebagai sudah dilaporkan
                LosReport::whereIn('id', $request->report_ids)->update([
                    'is_reported' => true,
                    'waktu_dilaporkan' => now(),
                ]);
                return response()->json(['success' => true, 'message' => 'Laporan berhasil dikirim ke grup Telegram!']);
            } else {
                $body = json_decode($response->getBody()->getContents(), true);
                return response()->json(['success' => false, 'message' => 'Gagal mengirim laporan ke Telegram: ' . ($body['description'] ?? 'Unknown error')], 500);
            }
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan saat mengirim laporan ke Telegram: ' . $e->getMessage()], 500);
        }
    }

    public function exportExcel()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Loss');

        // Header Kolom
        $headers = [
            'ND INET', 'Wilayah', 'TL Bertugas', 'Status Monnet', 'Alasan TL',
            'Waktu Terdeteksi', 'Waktu Dilaporkan (via Bot)'
        ];
        $sheet->fromArray($headers, null, 'A1');

        // Ambil data laporan loss (filter sesuai kebutuhan, misal yang belum dilaporkan atau semua)
        $losReports = LosReport::with('monetData')
                            ->where('is_reported', false) // Contoh: hanya yang belum dilaporkan
                            ->get();

        $rowData = [];
        foreach ($losReports as $report) {
            $rowData[] = [
                $report->nomor_internet,
                $report->monetData->location ?? 'N/A', // Ambil dari relasi
                $report->tl_bertugas ?? 'N/A', // Data TL perlu dari sumber lain/manual
                $report->monetData->status ?? 'N/A',
                $report->keterangan_los ?? '(Belum ada)',
                $report->waktu_terdeteksi ? $report->waktu_terdeteksi->format('d/m/Y H:i') : 'N/A',
                $report->waktu_dilaporkan ? $report->waktu_dilaporkan->format('d/m/Y H:i') : '(Belum Dilaporkan)',
            ];
        }

        $sheet->fromArray($rowData, null, 'A2');

        // Style header
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E4002B']], // Telkom Red
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
        ];
        $sheet->getStyle('A1:' . $sheet->getHighestColumn() . '1')->applyFromArray($headerStyle);

        // Auto size columns
        foreach (range('A', $sheet->getHighestColumn()) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'laporan_loss_' . Carbon::now()->format('Ymd_His') . '.xlsx';

        $response = new StreamedResponse(function () use ($writer) {
            $writer->save('php://output');
        });

        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment;filename="' . $fileName . '"');
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }
}

