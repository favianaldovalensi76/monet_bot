    @extends('layouts.app')

@section('title', 'Manajemen Data Monnet')
@section('page_title')
    Manajemen Data Monnet 
    @if(isset($monetData) && $monetData->total() > 0)
        <span class="text-gray-500" style="font-size: 16px; font-weight: normal;">({{ $monetData->total() }} data)</span>
    @endif
@endsection

@section('content')
    <div class="card mb-20">
        {{-- Bagian form filter tidak berubah, sudah baik --}}
        <div class="flex justify-between items-center mb-20">
            <form action="{{ route('monet.index') }}" method="GET" class="flex items-center gap-3 w-full">
                <input type="text" name="search" class="form-control" style="width: 300px;" placeholder="Cari ND INET..." value="{{ request('search') }}">
                <select name="status" class="dropdown-select">
                    <option value="Semua" {{ request('status') == 'Semua' ? 'selected' : '' }}>SEMUA</option>
                    <option value="Online" {{ request('status') == 'Online' ? 'selected' : '' }}>Online</option>
                    <option value="LOS" {{ request('status') == 'LOS' ? 'selected' : '' }}>LOS</option>
                    <option value="Offline" {{ request('status') == 'Offline' ? 'selected' : '' }}>OFFLINE</option>
                </select>
              <select class="dropdown-select" id="regionSelect" name="region">
            <option value="all">Semua Wilayah</option>
            @if(isset($availablelocations) && $availablelocations->count() > 0)
                @foreach($availablelocations as $location)
                    <option value="{{ $location }}">{{ $location }}</option>
                @endforeach
            @else
                <option value="Purworejo">Purworejo</option>
                <option value="Magelang">Magelang</option>
                <option value="Temanggung">Temanggung</option>
                <option value="Kebumen">Kebumen</option>
                <option value="Wonosobo">Wonosobo</option>
            @endif
        </select>
                <input type="date" name="filter_tanggal" class="form-control" style="width: 200px;" value="{{ request('filter_tanggal') }}">
                <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
                <a href="{{ route('monet.index') }}" class="btn btn-outline"><i class="fas fa-sync-alt"></i> Reset</a>
            </form>
        </div>

        {{-- Perubahan utama ada di struktur tabel di bawah ini --}}
        <div class="table-responsive">
            <table class="data-table w-full" style="font-size: 11px;"> {{-- Ukuran font dikecilkan agar muat --}}
                <thead>
                    <tr>
                        <th rowspan="3">No</th>
                        <th rowspan="3">ND</th>
                        <th rowspan="3">IP Embassy</th>
                        <th rowspan="3">Type</th>
                        <th rowspan="3">Calling Station Id</th>
                        <th rowspan="3">IP NE</th>
                        <th colspan="9">DSLAM/MSAN</th>
                        <th colspan="10">GPON</th>
                        <th rowspan="3">Framed IP Address</th>
                        <th rowspan="3">MAC Address</th>
                        <th rowspan="3">Last Seen</th>
                        <th rowspan="3">AcctStartTime (Mulai)</th>
                        <th rowspan="3">AccStopTime (Selesai)</th>
                        <th rowspan="3">AccSessionTime (Waktu)</th>
                        <th rowspan="3">Up (byte)</th>
                        <th rowspan="3">Down (byte)</th>
                        <th rowspan="3">Status Koneksi</th>
                        <th rowspan="3">Nas IP Address (IP BRAS)</th>
                        <th rowspan="3">Petugas & Lokasi</th> {{-- Kolom baru --}}
                    </tr>
                    <tr>
                        <th rowspan="2">ADSL Link Status</th>
                        <th colspan="4">UPSTREAM</th>
                        <th colspan="4">DOWNSTREAM</th>
                        <th rowspan="2">ONU Link Status</th>
                        <th colspan="2">ONU Serial Number</th>
                        <th rowspan="2">Fiber Length (meter)</th>
                        <th colspan="2">OLT</th>
                        <th colspan="2">ONU</th>
                        <th rowspan="2">Traffic Profile UP</th>
                        <th rowspan="2">Traffic Profile DOWN</th>
                    </tr>
                    <tr>
                        <th>Line Rate (kbps)</th>
                        <th>SNR (dB)</th>
                        <th>Attenuation (dB)</th>
                        <th>Attainable Rate (kbps)</th>
                        <th>Line Rate (kbps)</th>
                        <th>SNR (dB)</th>
                        <th>Attenuation (dB)</th>
                        <th>Attainable Rate (kbps)</th>
                        <th>Type</th>
                        <th>VersionID</th>
                        <th>Tx dBm</th>
                        <th>Rx dBm</th>
                        <th>Tx dBm</th>
                        <th>Rx dBm</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($monetData as $data)
                        <tr>
                            <td>{{ $loop->iteration + $monetData->firstItem() - 1 }}</td>
                            <td>{{ $data->tl_nd_inet ?? $data->id_customer }}</td> {{-- ND atau ID Customer --}}
                            <td>{{ $data->ip_embassy ?? '-' }}</td>
                            <td>{{ $data->type_koneksi ?? '-' }}</td>
                            <td>{{ $data->calling_station_id ?? '-' }}</td>
                            <td>{{ $data->ip_ne ?? '-' }}</td>
                            
                            {{-- Kolom DSLAM/MSAN --}}
                            <td>{{ $data->adsl_link_status ?? '-' }}</td>
                            <td>{{ $data->upstream_line_rate_kbps ?? '-' }}</td>
                            <td>{{ $data->upstream_snr_db ?? '-' }}</td>
                            <td>{{ $data->upstream_attenuation_db ?? '-' }}</td>
                            <td>{{ $data->upstream_attainable_rate_kbps ?? '-' }}</td>
                            <td>{{ $data->downstream_line_rate_kbps ?? '-' }}</td>
                            <td>{{ $data->downstream_snr_db ?? '-' }}</td>
                            <td>{{ $data->downstream_attenuation_db ?? '-' }}</td>
                            <td>{{ $data->downstream_attainable_rate_kbps ?? '-' }}</td>
                            
                            {{-- Kolom GPON --}}
                            <td>{{ $data->onu_link_status ?? '-' }}</td>
                            <td>{{ $data->onu_type ?? '-' }}</td>
                            <td>{{ $data->onu_serial_number ?? '-' }}</td>
                            <td>{{ $data->fiber_length_meter ?? '-' }}</td>
                            <td>{{ $data->olt_tx_dbm ?? '-' }}</td>
                            <td>{{ $data->olt_rx_dbm ?? '-' }}</td>
                            <td>{{ $data->onu_tx_dbm ?? '-' }}</td>
                            <td>{{ $data->onu_rx_dbm ?? '-' }}</td>
                            <td>{{ $data->traffic_profile_up ?? '-' }}</td>
                            <td>{{ $data->traffic_profile_down ?? '-' }}</td>

                            {{-- Kolom Sisa --}}
                            <td>{{ $data->framed_ip_address ?? '-' }}</td>
                            <td>{{ $data->mac_address ?? '-' }}</td>
                            <td>{{ $data->last_seen_original ? \Carbon\Carbon::parse($data->last_seen_original)->format('d-m-Y H:i') : '-' }}</td>
                            <td>{{ $data->acct_start_time ? \Carbon\Carbon::parse($data->acct_start_time)->format('d-m-Y H:i') : '-' }}</td>
                            <td>{{ $data->acct_stop_time ? \Carbon\Carbon::parse($data->acct_stop_time)->format('d-m-Y H:i') : '-' }}</td>
                            <td>{{ $data->acct_session_time ?? '-' }}</td>
                            <td>{{ $data->up_bytes ? number_format($data->up_bytes / 1024 / 1024, 2) . ' MB' : '-' }}</td>
                            <td>{{ $data->down_bytes ? number_format($data->down_bytes / 1024 / 1024, 2) . ' MB' : '-' }}</td>
                            <td><span class="status-badge {{ strtolower($data->status ?? '') }}">{{ $data->status ?? 'N/A' }}</span></td>
                            <td>{{ $data->nas_ip_address ?? '-' }}</td>

                            {{-- Kolom Petugas (Data dari Controller) --}}
                            <td class="whitespace-normal">
                                @if(isset($data->petugas_info) && $data->petugas_info)
                                    {!! $data->petugas_info !!} {{-- Gunakan {!! !!} agar tag <br> bisa di-render --}}
                                @else
                                    N/A
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            {{-- Colspan disesuaikan dengan jumlah total kolom baru --}}
                            <td colspan="30" class="text-center">Tidak ada data monnet yang ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        {{-- Pagination Info and Navigation --}}
        <div class="flex justify-between items-center mt-20 pt-20" style="border-top: 1px solid #e0e0e0;">
            <div class="pagination-info">
                @if($monetData->count() > 0)
                    <span class="text-gray-600">
                        Menampilkan {{ $monetData->firstItem() }} sampai {{ $monetData->lastItem() }} 
                        dari {{ $monetData->total() }} data Monet
                    </span>
                @else
                    <span class="text-gray-600">Tidak ada data untuk ditampilkan</span>
                @endif
            </div>
            
            @if($monetData->hasPages())
                <div class="pagination-wrapper">
                    {{ $monetData->appends(request()->query())->links('pagination::bootstrap-5') }}
                    
                    @if($monetData->lastPage() > 5)
                        <div class="quick-jump ml-15">
                            <span class="text-gray-600">Ke halaman:</span>
                            <input type="number" 
                                   id="pageJumpMonet" 
                                   min="1" 
                                   max="{{ $monetData->lastPage() }}" 
                                   value="{{ $monetData->currentPage() }}"
                                   style="width: 60px; padding: 4px 8px; border: 1px solid #ddd; border-radius: 4px; margin-left: 5px;"
                                   onkeypress="if(event.key === 'Enter') jumpToPageMonet(this.value)">
                            <button onclick="jumpToPageMonet(document.getElementById('pageJumpMonet').value)" 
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
        
        .whitespace-normal {
            white-space: normal !important;
        }
    </style>
@endsection

@push('scripts')
<script>
    // Quick page jump function for Monet Data
    function jumpToPageMonet(page) {
        const maxPage = {{ $monetData->lastPage() }};
        const pageNum = parseInt(page);
        
        if (pageNum >= 1 && pageNum <= maxPage) {
            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.set('page', pageNum);
            window.location.href = currentUrl.toString();
        } else {
            alert('Halaman harus antara 1 dan ' + maxPage);
            document.getElementById('pageJumpMonet').value = {{ $monetData->currentPage() }};
        }
    }
</script>
@endpush
