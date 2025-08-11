@extends('layouts.app')

@section('title', 'Log Aktivitas')
@section('page_title', 'Log Aktivitas')

@section('content')
    <div class="card p-20">
        <h2 class="card-title">Log Aktivitas</h2>
        <p>Halaman ini menampilkan riwayat aktivitas bot dan pengguna.</p>

        <div class="flex justify-between items-center mb-20 mt-20">
            <form action="{{ route('log_aktivitas') }}" method="GET" class="flex items-center gap-3 w-full">
                <input type="text" name="search" class="form-control" style="width: 250px;" placeholder="Cari di log..." value="{{ request('search') }}">
                <select name="user_id" class="dropdown-select">
                    <option value="">Pengguna: Semua</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>{{ $user->name }}</option>
                    @endforeach
                </select>
                <select name="activity_type" class="dropdown-select">
                    <option value="">Tipe Aktivitas: Semua</option>
                    <option value="csv_upload" {{ request('activity_type') == 'csv_upload' ? 'selected' : '' }}>Upload CSV</option>
                    <option value="los_reason_update" {{ request('activity_type') == 'los_reason_update' ? 'selected' : '' }}>Update Alasan LOS</option>
                    <option value="telegram_report_sent" {{ request('activity_type') == 'telegram_report_sent' ? 'selected' : '' }}>Kirim Laporan Telegram</option>
                    <option value="login" {{ request('activity_type') == 'login' ? 'selected' : '' }}>Login Pengguna</option>
                    <option value="logout" {{ request('activity_type') == 'logout' ? 'selected' : '' }}>Logout Pengguna</option>
                    <option value="setting_update" {{ request('activity_type') == 'setting_update' ? 'selected' : '' }}>Perbarui Pengaturan</option>
                    {{-- Tambahkan tipe lain sesuai kebutuhan dan pastikan value sesuai dengan event_type di database --}}
                </select>
                <input type="date" name="start_date" class="form-control" style="width: 180px;" placeholder="Dari Tanggal" value="{{ request('start_date') }}">
                <input type="date" name="end_date" class="form-control" style="width: 180px;" placeholder="Sampai Tanggal" value="{{ request('end_date') }}">
                <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
                <a href="{{ route('log_aktivitas') }}" class="btn btn-outline"><i class="fas fa-sync-alt"></i> Reset</a>
            </form>
        </div>

        <div class="table-responsive">
            <table class="data-table w-full">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pengguna</th>
                        <th>Tipe Aktivitas</th>
                        <th>Deskripsi</th>
                        <th>IP Address</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($activityLogs as $log)
                        <tr>
                            <td>{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                            <td>{{ $log->user->name ?? 'Sistem' }}</td> {{-- Ambil nama pengguna dari relasi --}}
                            <td>
                                @if ($log->event_type == 'csv_upload')
                                    <i class="fas fa-file-upload text-blue-500" title="Upload CSV"></i> Upload CSV
                                @elseif ($log->event_type == 'los_reason_update')
                                    <i class="fas fa-pen-alt text-orange-500" title="Update Alasan LOS"></i> Update Alasan LOS
                                @elseif ($log->event_type == 'telegram_report_sent')
                                    <i class="fab fa-telegram-plane text-blue-400" title="Kirim Laporan Telegram"></i> Kirim Laporan Telegram
                                @elseif ($log->event_type == 'login')
                                    <i class="fas fa-sign-in-alt text-green-500" title="Login Pengguna"></i> Login
                                @elseif ($log->event_type == 'logout')
                                    <i class="fas fa-sign-out-alt text-red-500" title="Logout Pengguna"></i> Logout
                                @elseif ($log->event_type == 'setting_update')
                                    <i class="fas fa-sliders-h text-purple-500" title="Perbarui Pengaturan"></i> Perbarui Pengaturan
                                @else
                                    <i class="fas fa-info-circle text-gray-500" title="Aktivitas Lainnya"></i> {{ ucfirst(str_replace('_', ' ', $log->event_type)) }}
                                @endif
                            </td>
                            <td>{{ $log->description }}</td>
                            <td>{{ $log->ip_address ?? '-' }}</td>
                            <td>
                                @if ($log->properties) {{-- Jika ada detail lebih lanjut --}}
                                    <button class="btn btn-outline btn-sm" onclick="openLogDetailsModal({{ json_encode($log->properties) }})">Detail</button>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center">Tidak ada aktivitas ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">
            {{ $activityLogs->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openLogDetailsModal(details) {
        const modal = document.getElementById('myModal');
        const modalTitle = document.getElementById('modalTitle');
        const modalBody = document.getElementById('modalBody');
        const modalFooter = document.getElementById('modalFooter');

        modalTitle.innerText = 'Detail Log Aktivitas';
        // Tampilkan detail dalam format JSON yang rapi
        modalBody.innerHTML = '<pre style="white-space: pre-wrap; word-wrap: break-word;">' + JSON.stringify(details, null, 2) + '</pre>';
        modalFooter.innerHTML = '<button class="btn btn-secondary" onclick="document.getElementById(\'myModal\').style.display=\'none\'">Tutup</button>';
        modal.style.display = 'flex'; // Tampilkan modal
    }
</script>
@endpush