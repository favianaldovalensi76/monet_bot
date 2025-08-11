@extends('layouts.app')

@section('title', 'Daftar Laporan Jaringan LOS')
@section('page_title')
    Daftar Laporan Jaringan LOS
    @if (isset($losReports) && $losReports->total() > 0)
        <span class="text-gray-500" style="font-size: 16px; font-weight: normal;">({{ $losReports->total() }} laporan)</span>
    @endif
@endsection

@section('content')
    <div class="card mb-20">
        <div class="flex justify-between items-center mb-20">
            <form action="{{ route('laporan_los.index') }}" method="GET" class="flex items-center gap-3 w-full">
                <select name="status_laporan" class="dropdown-select">
                    <option value="Semua" {{ request('status_laporan') == 'Semua' ? 'selected' : '' }}>Status Laporan: Semua
                    </option>
                    <option value="Belum Dilaporkan"
                        {{ request('status_laporan') == 'Belum Dilaporkan' ? 'selected' : '' }}>Belum Dilaporkan</option>
                    <option value="Sudah Dilaporkan"
                        {{ request('status_laporan') == 'Sudah Dilaporkan' ? 'selected' : '' }}>Sudah Dilaporkan</option>
                    {{-- Opsi 'Sudah Online Kembali' akan lebih kompleks untuk diimplementasikan, biarkan dulu --}}
                </select>
                <input type="text" name="search_ndinet" class="form-control" style="width: 200px;"
                    placeholder="Cari ND INET..." value="{{ request('search_ndinet') }}">
                <input type="date" name="waktu_pelaporan" class="form-control" style="width: 200px;"
                    placeholder="Filter Waktu Pelaporan" value="{{ request('waktu_pelaporan') }}">
                <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
                <a href="{{ route('laporan_los.index') }}" class="btn btn-outline"><i class="fas fa-sync-alt"></i> Reset</a>
            </form>

            <div class="flex items-center gap-3">
                <div class="dropdown-container">
                    <button class="btn btn-primary" id="batchReportBtn"><i class="fas fa-paper-plane"></i> Kirim Laporan
                        Batch <i class="fas fa-caret-down"></i></button>
                    <div class="dropdown-content">
                        <a href="#" id="exportExcelBtn"><i class="fas fa-file-excel"></i> Export ke Excel</a>
                        <a href="#" id="sendTelegramBtn"><i class="fab fa-telegram-plane"></i> Kirim ke Grup
                            Telegram</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table w-full" id="lossReportTable">
                <thead>
                    <tr>
                        <th>ND INET</th>
                        <th>Wilayah</th>
                        <th>TL Bertugas</th>
                        <th>Status Monnet</th>
                        <th>Alasan TL</th>
                        <th>Waktu Terdeteksi</th>
                        <th>Waktu Dilaporkan (via Bot)</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($losReports as $report)
                        <tr>
                            {{-- ND INET: Mengambil dari ND INET yang benar, bukan Calling Station ID --}}
                            <td>{{ $report->monetData->tl_nd_inet ?? $report->nomor_internet }}</td>

                            {{-- Wilayah: Mengambil dari atribut `witel` yang sudah diperbaiki di controller --}}
                            <td>{{ $report->monetData->formatted_witel ?? 'N/A' }}</td>

                            {{-- TL Bertugas --}}
                            <td>{{ $report->tl_bertugas ?? '(Belum Diisi)' }}</td>

                            {{-- Status Monnet --}}
                            <td><span
                                    class="status-badge {{ strtolower($report->monetData->status ?? 'UNKNOWN') }}">{{ $report->monetData->status ?? 'N/A' }}</span>
                            </td>

                            {{-- Alasan TL: Menggunakan kolom yang benar, dan memperbaiki tombol input --}}
                            <td data-reason-tl="{{ $report->keterangan_los ?? '(Belum ada)' }}">
                                <span class="alasan-text">{{ $report->keterangan_los ?? '(Belum ada)' }}</span>
                                <button
                                    class="btn btn-sm {{ $report->keterangan_los == null || $report->keterangan_los == '(Belum ada)' ? 'btn-secondary' : 'btn-outline' }}"
                                    onclick="openModal('alasan', {
                                    id: {{ $report->id }},
                                    ndInet: '{{ $report->monetData->nd ?? $report->nomor_internet }}',
                                    wilayah: '{{ $report->monetData->witel ?? 'N/A' }}',
                                    statusMonnet: '{{ $report->monetData->status ?? 'N/A' }}',
                                    currentReason: '{{ $report->keterangan_los ?? '(Belum ada)' }}',
                                    rowIndex: {{ $loop->index }}
                                })">
                                    <i class="fas fa-pen"></i>
                                    {{ $report->keterangan_los == null || $report->keterangan_los == '(Belum ada)' ? 'Input' : '' }}
                                </button>
                            </td>

                            {{-- Waktu Terdeteksi --}}
                            <td>{{ $report->waktu_terdeteksi ? $report->waktu_terdeteksi->format('d/m/Y H:i') : '-' }}</td>

                            {{-- Waktu Dilaporkan (via Bot) --}}
                            <td>
                                @if ($report->is_reported)
                                    {{ $report->waktu_dilaporkan ? $report->waktu_dilaporkan->format('d/m/Y H:i') : '-' }}
                                    <i class="fas fa-check-circle text-green" title="Sudah Dilaporkan"></i>
                                @else
                                    (Belum Dilaporkan)
                                    <i class="fas fa-times-circle text-red" title="Belum Dilaporkan"></i>
                                @endif
                            </td>

                            {{-- Aksi --}}
                            <td>
                                <button class="btn btn-outline"><i class="fas fa-history"></i></button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center">Tidak ada laporan loss yang ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{-- Pagination Info and Navigation --}}
        <div class="flex justify-between items-center mt-20 pt-20" style="border-top: 1px solid #e0e0e0;">
            <div class="pagination-info">
                @if ($losReports->count() > 0)
                    <span class="text-gray-600">
                        Menampilkan {{ $losReports->firstItem() }} sampai {{ $losReports->lastItem() }}
                        dari {{ $losReports->total() }} laporan loss
                    </span>
                @else
                    <span class="text-gray-600">Tidak ada data untuk ditampilkan</span>
                @endif
            </div>

            @if ($losReports->hasPages())
                <div class="pagination-wrapper">
                    {{ $losReports->appends(request()->query())->links('pagination::bootstrap-5') }}

                    @if ($losReports->lastPage() > 5)
                        <div class="quick-jump ml-15">
                            <span class="text-gray-600">Ke halaman:</span>
                            <input type="number" id="pageJump" min="1" max="{{ $losReports->lastPage() }}"
                                value="{{ $losReports->currentPage() }}"
                                style="width: 60px; padding: 4px 8px; border: 1px solid #ddd; border-radius: 4px; margin-left: 5px;"
                                onkeypress="if(event.key === 'Enter') jumpToPage(this.value)">
                            <button onclick="jumpToPage(document.getElementById('pageJump').value)"
                                style="margin-left: 5px; padding: 4px 8px; border: 1px solid #E4002B; background: #E4002B; color: white; border-radius: 4px; cursor: pointer;">
                                Go
                            </button>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- Pagination Custom Styling --}}
    <style>
        .pagination-wrapper .pagination {
            margin: 0;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .pagination-wrapper .page-link {
            color: #E4002B;
            border: 1px solid #dee2e6;
            padding: 8px 12px;
            text-decoration: none;
            border-radius: 4px;
            transition: all 0.2s;
        }

        .pagination-wrapper .page-link:hover {
            background-color: #E4002B;
            color: white;
            border-color: #E4002B;
        }

        .pagination-wrapper .page-item.active .page-link {
            background-color: #E4002B;
            border-color: #E4002B;
            color: white;
        }

        .pagination-wrapper .page-item.disabled .page-link {
            color: #6c757d;
            background-color: #f8f9fa;
            border-color: #dee2e6;
        }

        .pagination-info {
            font-size: 14px;
            color: #666;
        }
    </style>
@endsection

<!-- Modal for Sending Batch Report to Telegram -->
<div id="sendReportModal" class="modal hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-lg shadow-lg w-11/12 max-w-3xl p-6 relative">
        <h2 class="text-xl font-semibold mb-4">Kirim Laporan ke Grup Telegram</h2>
        <p>Anda akan mengirimkan laporan berikut ke grup Telegram:</p>
        <textarea id="reportContent" class="w-full h-48 p-2 border border-gray-300 rounded resize-none mt-2 mb-4" readonly></textarea>
        <label for="telegramGroup" class="block mb-1 font-medium">Pilih Grup Telegram:</label>
        <select id="telegramGroup" class="w-full border border-gray-300 rounded p-2 mb-4">
            <option value="group1">Grup TL Wilayah X</option>
            <option value="group2">Grup TL Wilayah Y</option>
            <option value="group3">Grup TL Wilayah Z</option>
        </select>
        <div class="flex justify-end gap-3">
            <button id="cancelSendReport" class="btn btn-outline">Batal</button>
            <button id="confirmSendReport" class="btn btn-primary">Kirim Sekarang</button>
        </div>
        <button id="closeModalBtn" class="absolute top-3 right-3 text-gray-600 hover:text-gray-900" title="Tutup">&times;</button>
    </div>
</div>

@push('scripts')
    <script>
        // Setup dropdown after content is loaded
        document.addEventListener('DOMContentLoaded', () => {
            setupBatchReportDropdown();
            setupSendReportModal();
        });

        // Quick page jump function
        function jumpToPage(page) {
            const maxPage = {{ $losReports->lastPage() }};
            const pageNum = parseInt(page);

            if (pageNum >= 1 && pageNum <= maxPage) {
                const currentUrl = new URL(window.location.href);
                currentUrl.searchParams.set('page', pageNum);
                window.location.href = currentUrl.toString();
            } else {
                alert('Halaman harus antara 1 dan ' + maxPage);
                document.getElementById('pageJump').value = {{ $losReports->currentPage() }};
            }
        }

        // Function to setup the modal and button events
        function setupSendReportModal() {
            const modal = document.getElementById('sendReportModal');
            const openBtn = document.getElementById('sendTelegramBtn');
            const batchReportBtn = document.getElementById('batchReportBtn');
            const closeBtn = document.getElementById('closeModalBtn');
            const cancelBtn = document.getElementById('cancelSendReport');
            const confirmBtn = document.getElementById('confirmSendReport');
            const reportContent = document.getElementById('reportContent');

            // Function to generate report text from table data
            function generateReportText() {
                let reportText = "Berikut daftar laporan jaringan loss yang akan dikirim:\\n\\n";
                const rows = document.querySelectorAll('#lossReportTable tbody tr');
                rows.forEach((row, index) => {
                    const cells = row.querySelectorAll('td');
                    if(cells.length === 8) {
                        reportText += (index + 1) + ". *ND INET:* " + cells[0].innerText.trim() + "\\n";
                        reportText += "*Wilayah:* " + cells[1].innerText.trim() + "\\n";
                        reportText += "*TL Bertugas:* " + cells[2].innerText.trim() + "\\n";
                        reportText += "*Status:* " + cells[3].innerText.trim() + "\\n";
                        reportText += "*Alasan TL:* " + cells[4].innerText.trim() + "\\n";
                        reportText += "*Terdeteksi:* " + cells[5].innerText.trim() + "\\n\\n";
                    }
                });
                return reportText;
            }

            // Open modal on clicking "Kirim ke Grup Telegram"
            openBtn.addEventListener('click', (e) => {
                e.preventDefault();
                reportContent.value = generateReportText();
                modal.classList.remove('hidden');
            });

            // Also open modal on clicking "Kirim Laporan Batch" button (optional)
            batchReportBtn.addEventListener('click', (e) => {
                // Only open modal if dropdown is not shown (to avoid double open)
                const dropdown = batchReportBtn.nextElementSibling;
                if(dropdown && dropdown.classList.contains('dropdown-content')) {
                    if(dropdown.style.display === 'block') {
                        // Dropdown is open, do nothing
                        return;
                    }
                }
                e.preventDefault();
                reportContent.value = generateReportText();
                modal.classList.remove('hidden');
            });

            // Close modal handlers
            closeBtn.addEventListener('click', () => {
                modal.classList.add('hidden');
            });
            cancelBtn.addEventListener('click', () => {
                modal.classList.add('hidden');
            });

            // Confirm send button (currently just closes modal, can be extended)
            confirmBtn.addEventListener('click', () => {
                alert('Fungsi kirim laporan belum diimplementasikan.');
                modal.classList.add('hidden');
            });
        }
    </script>
@endpush
