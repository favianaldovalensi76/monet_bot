@extends('layouts.app')

@section('title', 'Dashboard Overview')
@section('page_title', 'Dashboard Overview')

@section('content')
    <div class="grid grid-3-cols mb-20">
        <div class="card summary-card">
            <i class="fas fa-globe text-green"></i>
            <div class="value text-green">{{ number_format($totalOnline) }}</div>
            <div class="label">Total Jaringan ONLINE</div>
            <div class="change {{ $onlineChange >= 0 ? 'positive' : 'negative' }}">
                <i class="fas fa-arrow-{{ $onlineChange >= 0 ? 'up' : 'down' }}"></i>
                {{ abs($onlineChange) }}% dari kemarin
            </div>
        </div>
        <div class="card summary-card">
            <i class="fas fa-exclamation-triangle text-red"></i>
            <div class="value text-red">{{ number_format($totalLoss) }}</div>
            <div class="label">Jaringan Dalam Gangguan (LOS)</div>
            <div class="change {{ $lossChange <= 0 ? 'positive' : 'negative' }}">
                <i class="fas fa-arrow-{{ $lossChange <= 0 ? 'down' : 'up' }}"></i>
                {{ abs($lossChange) }}% dari kemarin
            </div>
        </div>
        <div class="card summary-card">
            <i class="fas fa-plug text-orange"></i>
            <div class="value text-orange">{{ number_format($totalOffline) }}</div>
            <div class="label">Jaringan OFFLINE Total</div>
            <div class="change {{ $offlineChange <= 0 ? 'positive' : 'negative' }}">
                <i class="fas fa-arrow-{{ $offlineChange <= 0 ? 'down' : 'up' }}"></i>
                {{ abs($offlineChange) }}% dari kemarin
            </div>
        </div>
    </div>

    <div class="text-center mb-20">
        <p class="text-light" style="font-size: 14px;">
            <i class="fas fa-database"></i>
            Total Data Monitoring: <strong>{{ number_format($totalAll) }}</strong> ND INET |
            Terakhir diperbarui: <span id="last-update-time">{{ now()->format('d/m/Y H:i') }} WIB</span>
        </p>
    </div>

    <div class="card mb-20">
        <div class="card-header">
            <h2 class="card-title">Tren Jaringan</h2>
            <div class="flex gap-3">
                <select class="dropdown-select" id="timePeriodSelect" name="time_period">
                    <option value="24_jam">24 Jam</option>
                    <option value="3_hari">3 Hari</option>
                    <option value="7_hari">7 Hari</option>
                    <option value="30_hari">30 Hari</option>
                </select>
                <select class="dropdown-select" id="regionSelect" name="region">
                    <option value="all">Semua Wilayah</option>
                    @if (isset($availablelocations) && $availablelocations->count() > 0)
                        @foreach ($availablelocations as $location)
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
            </div>
        </div>
        <div class="chart-container">
            <canvas id="lossTrendChart"></canvas>
        </div>
    </div>

    <div class="grid grid-2-cols">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Antrian Laporan LOS Terbaru</h2>
            </div>
            <div class="table-responsive">
                <table class="data-table w-full">
                    <thead>
                        <tr>
                            <th>ND INET</th>
                            <th>Wilayah</th>
                            <th>TL Bertugas</th>
                            <th>Status</th>

                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentLosReports as $report)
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


                                {{-- ... (kode tombol aksi) ... --}}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center">Tidak ada laporan LOS terbaru.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="text-center mt-20">
                <a href="{{ route('laporan_los.index') }}" class="btn btn-outline">Lihat Semua Laporan LOS</a>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Perbarui Data Monnet</h2>
            </div>
            <div class="drop-area" id="dropArea">
                <input type="file" id="fileInput" name="monnet_csv" class="file-input" accept=".csv">
                <i class="fas fa-cloud-upload-alt"></i>
                <p id="dropAreaText">Seret & Lepas file CSV di sini, atau <span
                        style="color: var(--primary-blue); font-weight: 600;">Klik untuk Memilih</span></p>
                <p id="selectedFileName" class="text-file-info" style="display:none;"></p>
            </div>
            <button class="btn btn-primary w-full mt-20" id="uploadButton" disabled>Upload Sekarang</button>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // --- Initialize Chart Using Layout Implementation ---
            if (typeof window.initializeCharts === 'function') {
                console.log('Initializing charts...');
                window.initializeCharts('all');
            } else {
                console.error('initializeCharts function not found in window object');
            }

            // --- File Upload Function (FINAL & DIPERBAIKI) ---
            const setupFileUpload = () => {
                const dropArea = document.getElementById('dropArea');
                const fileInput = document.getElementById('fileInput');
                const uploadButton = document.getElementById('uploadButton');
                const dropAreaText = document.getElementById('dropAreaText');
                const selectedFileNameDisplay = document.getElementById('selectedFileName');
                let uploadedFile = null;

                if (!dropArea) return;

                const handleFile = (file) => {
                    if (file && (file.type === 'text/csv' || file.name.endsWith('.csv'))) {
                        uploadedFile = file;
                        dropAreaText.style.display = 'none';
                        selectedFileNameDisplay.innerHTML =
                            `<i class="fas fa-file-csv"></i> ${file.name} (${(file.size / 1024 / 1024).toFixed(2)} MB)`;
                        selectedFileNameDisplay.style.display = 'flex';
                        uploadButton.disabled = false;
                        uploadButton.textContent = 'Upload CSV Sekarang';
                    } else {
                        alert(
                            '❌ Gagal: Hanya file CSV yang diizinkan! Silakan pilih file dengan ekstensi .csv');
                        resetFileSelection();
                    }
                };

                const resetFileSelection = () => {
                    uploadedFile = null;
                    uploadButton.disabled = true;
                    uploadButton.textContent = 'Pilih File CSV Terlebih Dahulu';
                    dropAreaText.style.display = 'block';
                    selectedFileNameDisplay.style.display = 'none';
                    fileInput.value = '';
                };

                ['dragover', 'dragleave', 'drop'].forEach(eventName => {
                    dropArea.addEventListener(eventName, e => {
                        e.preventDefault();
                        e.stopPropagation();
                        if (eventName === 'dragover') dropArea.classList.add('drag-over');
                        else dropArea.classList.remove('drag-over');
                        if (eventName === 'drop') handleFile(e.dataTransfer.files[0]);
                    });
                });

                dropArea.addEventListener('click', () => fileInput.click());
                fileInput.addEventListener('change', (e) => handleFile(e.target.files[0]));

                uploadButton.addEventListener('click', () => {
                    if (!uploadedFile) {
                        alert('❌ Gagal: Pilih file CSV terlebih dahulu.');
                        return;
                    }

                    // Validate file size (max 10MB)
                    if (uploadedFile.size > 10 * 1024 * 1024) {
                        alert('❌ Gagal: File terlalu besar! Maksimal ukuran file adalah 10MB.');
                        return;
                    }

                    const formData = new FormData();
                    formData.append('monnet_csv', uploadedFile);

                    // Disable upload button and show loading state
                    uploadButton.disabled = true;
                    const originalText = uploadButton.textContent;
                    uploadButton.innerHTML =
                        '<i class="fas fa-spinner fa-spin"></i> Mengunggah dan memproses data...';

                    fetch('{{ route('monet.upload_csv') }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            },
                            credentials: 'same-origin',
                            body: formData
                        })
                        .then(response => {
                            // Check if response is ok
                            if (!response.ok) {
                                // Try to get error message from JSON response
                                return response.json().then(errorData => {
                                    throw new Error(errorData.message ||
                                        `HTTP ${response.status}: ${response.statusText}`
                                        );
                                }).catch(() => {
                                    // If JSON parsing fails, throw generic error
                                    throw new Error(
                                        `Gagal: HTTP ${response.status} - ${response.statusText}`
                                        );
                                });
                            }
                            return response.json();
                        })
                        .then(data => {
                            if (data.success) {
                                // Show success message with specific details
                                alert(`✅ ${data.message}`);

                                // Reset the form
                                resetFileSelection();

                                // Optionally reload page to show updated data
                                if (confirm(
                                        'Upload berhasil! Reload halaman untuk melihat data terbaru?'
                                        )) {
                                    window.location.reload();
                                }
                            } else {
                                throw new Error(data.message ||
                                    'Gagal: Terjadi kesalahan yang tidak diketahui');
                            }
                        })
                        .catch(error => {
                            console.error('Upload Error:', error);

                            // Show specific error message based on error type
                            let errorMessage = '';

                            if (error.message.includes('Gagal:')) {
                                // Error message already formatted from controller
                                errorMessage = `❌ ${error.message}`;
                            } else if (error.message.includes('field is required')) {
                                errorMessage = '❌ Gagal: File tidak terdeteksi. Silakan coba lagi.';
                            } else if (error.message.includes('validation') || error.message
                                .includes('HTTP 422')) {
                                errorMessage =
                                    '❌ Gagal: Format file tidak valid. Pastikan file CSV sesuai format yang diharapkan.';
                            } else if (error.message.includes('HTTP 413')) {
                                errorMessage =
                                    '❌ Gagal: File terlalu besar. Maksimal ukuran file adalah 10MB.';
                            } else if (error.message.includes('HTTP 500')) {
                                errorMessage =
                                    '❌ Gagal: Terjadi kesalahan di server. Silakan coba lagi atau hubungi administrator.';
                            } else if (error.message.includes('HTTP 400')) {
                                errorMessage =
                                    '❌ Gagal: Error memproses file CSV. Periksa format dan konten file.';
                            } else {
                                errorMessage = `❌ Gagal: ${error.message}`;
                            }

                            alert(errorMessage);
                        })
                        .finally(() => {
                            // Always re-enable button and restore text
                            uploadButton.disabled = false;
                            uploadButton.textContent = originalText;
                        });
                });
            };

            // Initialize charts and file upload on dashboard page load
            setupFileUpload();

            document.getElementById('regionSelect').addEventListener('change', (event) => {
                console.log('Region changed to:', event.target.value);
                if (typeof window.initializeCharts === 'function') {
                    window.initializeCharts(event.target.value);
                } else {
                    console.error('initializeCharts function not available');
                }
            });

            document.getElementById('timePeriodSelect').addEventListener('change', (event) => {
                console.log('Time period changed to:', event.target.value);
                const regionValue = document.getElementById('regionSelect').value;
                console.log('Current region:', regionValue);
                if (typeof window.initializeCharts === 'function') {
                    window.initializeCharts(regionValue);
                } else {
                    console.error('initializeCharts function not available');
                }
            });
        });
    </script>
@endpush
