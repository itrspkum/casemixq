@extends('layouts.app')

@section('title', 'Klaim Fragmentasi BPJS (≤ 7 Hari)')
@section('page-title', 'Klaim Fragmentasi BPJS Kesehatan (≤ 7 Hari Rawat Jalan)')
@section('page-subtitle', 'Deteksi dini kunjungan rawat jalan berulang ≤ 7 hari dengan diagnosis utama sama untuk pencegahan pending klaim')

@section('content')
{{-- 10. Fitur Peringatan Otomatis --}}
@if($unreadNotifications->isNotEmpty())
    @foreach($unreadNotifications as $notif)
        <div class="alert alert-danger border-0 border-start border-4 border-danger shadow-sm mb-4" role="alert">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                <div>
                    <h6 class="fw-bold text-danger mb-1">
                        <i class="bi bi-exclamation-octagon-fill me-2"></i>{{ $notif->title }}
                    </h6>
                    <p class="mb-1 small">
                        Ditemukan pasien dengan kunjungan rawat jalan berulang dalam rentang ≤ 7 hari dengan diagnosis utama yang sama.
                        Terdapat potensi risiko pengajuan klaim terpisah. Mohon dilakukan pemeriksaan oleh petugas Casemix.
                    </p>
                    <div class="small text-muted">
                        Ringkasan batch: <strong>{{ $notif->indicated_patients_count }}</strong> episode terindikasi
                        (<strong>{{ $notif->indicated_visits_count }}</strong> kunjungan merah),
                        <strong>{{ $notif->verification_needed_count }}</strong> kunjungan memerlukan verifikasi.
                    </div>
                </div>
                @if(auth()->user()->hasRole(['admin', 'casemix', 'coder', 'verifikator']))
                <form method="POST" action="{{ route('fragmentation.notification.read', $notif) }}" class="flex-shrink-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-check2 me-1"></i>Tandai Sudah Dibaca
                    </button>
                </form>
                @endif
            </div>
        </div>
    @endforeach
@elseif($kpis['indicated_le_7'] > 0)
    <div class="alert alert-warning border-0 border-start border-4 border-warning shadow-sm mb-4 small">
        <strong><i class="bi bi-info-circle-fill me-1"></i>Catatan Skrining Operasional:</strong>
        Kriteria ≤ 7 hari adalah parameter skrining awal. Jangan menganggap seluruh kunjungan berulang otomatis merupakan pelanggaran atau pasti tidak dibayar — lakukan pemeriksaan ketentuan BPJS yang berlaku, konteks pelayanan, dan pengecualian klinis pada halaman detail pasien.
    </div>
@endif

{{-- Aksi Cepat & Upload Multi-File TXT INA-CBG --}}
<div class="row g-3 mb-4">
    @if(auth()->user()->hasRole(['admin', 'casemix', 'coder']))
    <div class="col-lg-8">
        <div class="card card-exec p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-bold mb-0"><i class="bi bi-cloud-arrow-up text-primary me-2"></i>Upload TXT INA-CBG (Skrining Otomatis Fragmentasi)</h6>
                <span class="badge bg-info-subtle text-info-emphasis">Upload Baru Menggantikan Data Lama</span>
            </div>
            <form method="POST" action="{{ route('upload.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="redirect_to" value="fragmentation">
                <input type="hidden" name="process_mode" value="sync">
                <div class="row g-2 align-items-center">
                    <div class="col-md-7">
                        <div id="fragDropZone" class="border border-2 border-dashed border-primary rounded-3 p-3 text-center bg-light" style="cursor:pointer;">
                            <i class="bi bi-file-earmark-text text-primary fs-4"></i>
                            <div class="small fw-semibold">Tarik & lepaskan file TXT INA-CBG di sini atau klik</div>
                            <div id="fragSelectedFiles" class="d-flex flex-wrap justify-content-center gap-1 mt-1">
                                <span class="badge bg-primary-subtle text-primary">Mendukung Tab / Pipe (|) / Semicolon (;) / Comma (,) — menggantikan TXT sebelumnya</span>
                            </div>
                            <input type="file" name="txt_files[]" id="fragTxtInput" class="d-none" accept=".txt,.csv,.tsv" multiple required>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="use_default_hospital" value="1" id="fragUseDefaultHosp">
                            <label class="form-check-label small" for="fragUseDefaultHosp">
                                Pakai kode RS default jika kolom RS kosong
                            </label>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                            <i class="bi bi-lightning-charge me-1"></i>Upload & Deteksi Fragmentasi
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    @endif

    <div class="col-lg-{{ auth()->user()->hasRole(['admin', 'casemix', 'coder']) ? '4' : '12' }}">
        <div class="card card-exec p-3 h-100 d-flex flex-column justify-content-between">
            <div>
                <h6 class="fw-bold mb-2"><i class="bi bi-file-earmark-spreadsheet text-success me-2"></i>Laporan & Sinkronisasi</h6>
                <p class="small text-muted mb-3">Unduh laporan resmi Klaim Fragmentasi BPJS sesuai filter aktif atau jalankan evaluasi ulang seluruh data Rawat Jalan.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('fragmentation.export.excel', request()->query()) }}" class="btn btn-success btn-sm flex-grow-1">
                    <i class="bi bi-file-earmark-excel me-1"></i>Export Excel
                </a>
                <a href="{{ route('fragmentation.export.pdf', request()->query()) }}" class="btn btn-danger btn-sm flex-grow-1">
                    <i class="bi bi-file-earmark-pdf me-1"></i>Export PDF
                </a>
                @if(auth()->user()->hasRole(['admin', 'casemix', 'coder', 'verifikator']))
                <form method="POST" action="{{ route('fragmentation.reanalyze') }}" class="w-100">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary btn-sm w-100">
                        <i class="bi bi-arrow-repeat me-1"></i>Deteksi Ulang Seluruh Data RJ
                    </button>
                </form>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- 6. Dashboard Klaim Fragmentasi (7 Kartu KPI) --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="text-muted small fw-semibold">Total Kunjungan Rawat Jalan</div>
            <div class="fs-3 fw-bold mt-1">{{ number_format($kpis['total_rj_visits']) }}</div>
            <small class="text-muted">Seluruh kunjungan RJ terdata</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-info">
            <div class="text-muted small fw-semibold">Pasien Kunjungan Berulang</div>
            <div class="fs-3 fw-bold mt-1 text-info">{{ number_format($kpis['total_repeat_patients']) }}</div>
            <small class="text-muted">Pasien dengan ≥ 2 kunjungan RJ</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-danger">
            <div class="text-muted small fw-semibold">Indikasi Fragmentasi ≤ 7 Hari</div>
            <div class="fs-3 fw-bold mt-1 text-danger">{{ number_format($kpis['indicated_le_7']) }}</div>
            <small class="text-muted">Kunjungan status MERAH (diagnosis sama)</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-danger">
            <div class="text-muted small fw-semibold">Indikasi Fragmentasi 1–3 Hari</div>
            <div class="fs-3 fw-bold mt-1 text-danger">{{ number_format($kpis['indicated_1_3']) }}</div>
            <small class="text-muted">Kunjungan ulang jarak 0–3 hari</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-warning">
            <div class="text-muted small fw-semibold">Indikasi Fragmentasi 4–7 Hari</div>
            <div class="fs-3 fw-bold mt-1 text-warning-emphasis">{{ number_format($kpis['indicated_4_7']) }}</div>
            <small class="text-muted">Kunjungan ulang jarak 4–7 hari</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-warning">
            <div class="text-muted small fw-semibold">Kunjungan Memerlukan Verifikasi</div>
            <div class="fs-3 fw-bold mt-1 text-warning-emphasis">{{ number_format($kpis['needs_verification']) }}</div>
            <small class="text-muted">Beda diagnosis ≤ 7 hr / data tidak lengkap</small>
        </div>
    </div>
    <div class="col-sm-12 col-xl-4">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-dark">
            <div class="text-muted small fw-semibold">Potensi Klaim Pending (Indikasi Merah)</div>
            <div class="fs-4 fw-bold mt-1 text-danger">Rp {{ number_format($kpis['potential_pending_value'], 0, ',', '.') }}</div>
            <small class="text-muted">{{ number_format($kpis['potential_pending_count']) }} klaim perlu konfirmasi sebelum pengajuan</small>
        </div>
    </div>
</div>

{{-- 6. Grafik Dashboard (5 Grafik) --}}
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-graph-up text-danger me-2"></i>Tren Indikasi Fragmentasi per Bulan</h6>
            <div style="height: 240px;"><canvas id="chartMonthlyFrag"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-hospital text-primary me-2"></i>Indikasi Fragmentasi Berdasarkan Poli</h6>
            <div style="height: 240px;"><canvas id="chartPoliFrag"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-person-badge text-info me-2"></i>Indikasi Berdasarkan Dokter (DPJP)</h6>
            <div style="height: 240px;"><canvas id="chartDoctorFrag"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-clipboard2-pulse text-warning me-2"></i>Indikasi Berdasarkan Diagnosis ICD-10</h6>
            <div style="height: 240px;"><canvas id="chartDiagnosisFrag"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-people text-success me-2"></i>Jumlah Kunjungan Berulang per Pasien</h6>
            <div style="height: 240px;"><canvas id="chartRepeatPatients"></canvas></div>
        </div>
    </div>
</div>

{{-- 7. Filter & Tabel Hasil Deteksi --}}
<div class="card card-exec p-3 mb-4">
    <h6 class="fw-bold mb-3"><i class="bi bi-funnel text-primary me-2"></i>Filter & Pencarian Hasil Deteksi Fragmentasi</h6>
    <form method="GET" action="{{ route('fragmentation.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Cari Pasien / No. BPJS / No. RM / No. SEP</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Nama, No. BPJS, RM, atau SEP...">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Tanggal Dari</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Tanggal Sampai</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Poli</label>
            <select name="poli" class="form-select form-select-sm">
                <option value="">Semua Poli</option>
                @foreach($poliOptions as $poli)
                    <option value="{{ $poli }}" {{ request('poli') === $poli ? 'selected' : '' }}>{{ $poli }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Dokter (DPJP)</label>
            <select name="doctor" class="form-select form-select-sm">
                <option value="">Semua Dokter</option>
                @foreach($doctorOptions as $doc)
                    <option value="{{ $doc }}" {{ request('doctor') === $doc ? 'selected' : '' }}>{{ $doc }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Diagnosis ICD-10</label>
            <select name="diagnosis" class="form-select form-select-sm">
                <option value="">Semua Diagnosis</option>
                @foreach($diagnosisOptions as $dx)
                    <option value="{{ $dx }}" {{ request('diagnosis') === $dx ? 'selected' : '' }}>{{ $dx }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Selisih Hari</label>
            <select name="gap_range" class="form-select form-select-sm">
                <option value="">Semua Selisih</option>
                <option value="0_3" {{ request('gap_range') === '0_3' ? 'selected' : '' }}>0–3 Hari</option>
                <option value="4_7" {{ request('gap_range') === '4_7' ? 'selected' : '' }}>4–7 Hari</option>
                <option value="le_7" {{ request('gap_range') === 'le_7' ? 'selected' : '' }}>≤ 7 Hari</option>
                <option value="gt_7" {{ request('gap_range') === 'gt_7' ? 'selected' : '' }}>&gt; 7 Hari</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Status Warna</label>
            <select name="status_color" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                <option value="red" {{ request('status_color') === 'red' ? 'selected' : '' }}>MERAH (Indikasi Kuat)</option>
                <option value="yellow" {{ request('status_color') === 'yellow' ? 'selected' : '' }}>KUNING (Perlu Verifikasi)</option>
                <option value="green" {{ request('status_color') === 'green' ? 'selected' : '' }}>HIJAU (Tidak Terindikasi)</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Status Tindak Lanjut</label>
            <select name="verification_status" class="form-select form-select-sm">
                <option value="">Semua Tindak Lanjut</option>
                @foreach($verificationStatuses as $key => $label)
                    <option value="{{ $key }}" {{ request('verification_status') === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-search me-1"></i>Terapkan Filter</button>
            <a href="{{ route('fragmentation.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card card-exec p-3">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h6 class="fw-bold mb-0"><i class="bi bi-table text-primary me-2"></i>Tabel Hasil Deteksi Klaim Fragmentasi Rawat Jalan</h6>
        <div class="d-flex gap-2 small">
            <span class="badge bg-danger">MERAH: Indikasi Kuat (≤ 7 Hari)</span>
            <span class="badge bg-warning text-dark">KUNING: Perlu Verifikasi</span>
            <span class="badge bg-success">HIJAU: Tidak Terindikasi</span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle small">
            <thead class="table-light">
                <tr>
                    <th>No</th>
                    <th>Pasien</th>
                    <th>No SEP</th>
                    <th>Tanggal Kunjungan</th>
                    <th>Diagnosis</th>
                    <th>Selisih Hari</th>
                    <th>Status</th>
                    <th>Tindak Lanjut & Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($visits as $idx => $visit)
                    @php
                        switch ($visit->status_color) {
                            case 'red':
                                $rowClass = 'table-danger';
                                break;
                            case 'yellow':
                                $rowClass = 'table-warning';
                                break;
                            default:
                                $rowClass = '';
                                break;
                        }
                        switch ($visit->status_color) {
                            case 'red':
                                $badgeClass = 'bg-danger text-white';
                                break;
                            case 'yellow':
                                $badgeClass = 'bg-warning text-dark';
                                break;
                            default:
                                $badgeClass = 'bg-success text-white';
                                break;
                        }
                        switch ($visit->status_color) {
                            case 'red':
                                $statusTitle = 'MERAH — Indikasi Fragmentasi';
                                break;
                            case 'yellow':
                                $statusTitle = 'KUNING — Perlu Verifikasi';
                                break;
                            default:
                                $statusTitle = 'HIJAU — Tidak Terindikasi';
                                break;
                        }
                    @endphp
                    <tr class="{{ $rowClass }}">
                        <td>{{ $visits->firstItem() + $idx }}</td>
                        <td>
                            @if($visit->episode)
                                <a href="{{ route('fragmentation.show', $visit->episode) }}" class="fw-bold text-decoration-none text-dark">
                                    {{ $visit->patient_name_masked ?: ($visit->no_peserta_masked ?: 'Pasien Tanpa Nama') }}
                                </a>
                            @else
                                <span class="fw-bold">{{ $visit->patient_name_masked ?: 'Pasien Tanpa Nama' }}</span>
                            @endif
                            <div class="text-muted" style="font-size:0.78rem;">
                                BPJS: {{ $visit->no_peserta_masked ?: '-' }} | RM: {{ $visit->patient_mrn_masked ?: '-' }}
                            </div>
                            <div class="text-muted" style="font-size:0.75rem;">
                                {{ $visit->hospital_name ?: ($visit->hospital_code ?: 'RS Tidak Tercatat') }}
                            </div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $visit->no_sep }}</div>
                            <small class="text-muted">{{ $visit->poli_name ?: 'Poli -' }} | {{ $visit->dpjp_name ?: 'DPJP -' }}</small>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ optional($visit->service_date)->format('d/m/Y') ?? '-' }}</div>
                            @if($visit->previous_no_sep)
                                <small class="text-muted">Sblm: {{ optional($visit->previous_service_date)->format('d/m/Y') ?? '-' }}</small>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-dark-subtle text-dark">{{ $visit->primary_icd10 ?: 'KOSONG' }}</span>
                            @if($visit->primary_icd10_desc)
                                <div class="text-muted" style="font-size:0.76rem;">{{ Str::limit($visit->primary_icd10_desc, 40) }}</div>
                            @endif
                        </td>
                        <td>
                            @if($visit->days_since_previous !== null)
                                <span class="fw-bold {{ $visit->days_since_previous <= 7 ? 'text-danger' : 'text-success' }}">
                                    {{ $visit->days_since_previous }} hari
                                </span>
                                <div class="text-muted" style="font-size:0.75rem;">dari {{ $visit->previous_no_sep }}</div>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $badgeClass }}">{{ $statusTitle }}</span>
                            <div class="text-muted mt-1" style="font-size:0.75rem; max-width:250px;">
                                {{ Str::limit($visit->detection_reason, 90) }}
                            </div>
                        </td>
                        <td>
                            @if($visit->episode)
                                <div class="mb-1">
                                    <span class="badge bg-secondary-subtle text-dark">{{ $visit->episode->verification_status_label }}</span>
                                </div>
                                <a href="{{ route('fragmentation.show', $visit->episode) }}" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-clock-history me-1"></i>Detail & Timeline
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            Belum ada data kunjungan Rawat Jalan yang dievaluasi atau sesuai filter. Upload file TXT INA-CBG untuk memulai deteksi.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">
        {{ $visits->links() }}
    </div>
</div>
@endsection

@push('scripts')
<script>
    const fragDrop = document.getElementById('fragDropZone');
    const fragInput = document.getElementById('fragTxtInput');
    const fragList = document.getElementById('fragSelectedFiles');

    if (fragDrop && fragInput) {
        const showFragFiles = (files) => {
            if (!files || !files.length) return;
            let html = '';
            for (const f of files) {
                html += `<span class="badge bg-primary text-white">${f.name}</span>`;
            }
            fragList.innerHTML = html;
        };
        fragDrop.addEventListener('click', () => fragInput.click());
        fragDrop.addEventListener('dragover', (e) => { e.preventDefault(); fragDrop.classList.add('bg-primary-subtle'); });
        fragDrop.addEventListener('dragleave', () => fragDrop.classList.remove('bg-primary-subtle'));
        fragDrop.addEventListener('drop', (e) => {
            e.preventDefault();
            fragDrop.classList.remove('bg-primary-subtle');
            if (e.dataTransfer.files.length) {
                fragInput.files = e.dataTransfer.files;
                showFragFiles(e.dataTransfer.files);
            }
        });
        fragInput.addEventListener('change', () => showFragFiles(fragInput.files));
    }

    // 1. Tren Bulanan
    const monthlyData = @json($monthlyTrend);
    new Chart(document.getElementById('chartMonthlyFrag'), {
        type: 'line',
        data: {
            labels: monthlyData.map(r => r.ym),
            datasets: [
                { label: 'Indikasi Merah (≤ 7 Hr)', data: monthlyData.map(r => Number(r.red_count)), borderColor: '#dc2626', backgroundColor: 'rgba(220,38,38,0.15)', fill: true, tension: 0.3 },
                { label: 'Perlu Verifikasi (Kuning)', data: monthlyData.map(r => Number(r.yellow_count)), borderColor: '#d97706', backgroundColor: 'rgba(217,119,6,0.1)', fill: false, tension: 0.3 },
                { label: 'Total RJ', data: monthlyData.map(r => Number(r.total_count)), borderColor: '#2563eb', borderDash: [4,4], fill: false, tension: 0.3 }
            ]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });

    // 2. Poli
    const poliData = @json($byPoli);
    new Chart(document.getElementById('chartPoliFrag'), {
        type: 'bar',
        data: {
            labels: poliData.map(r => r.label),
            datasets: [{ label: 'Kunjungan Terindikasi', data: poliData.map(r => Number(r.total)), backgroundColor: '#2563eb' }]
        },
        options: { responsive: true, maintainAspectRatio: false, indexAxis: 'y' }
    });

    // 3. Dokter
    const docData = @json($byDoctor);
    new Chart(document.getElementById('chartDoctorFrag'), {
        type: 'bar',
        data: {
            labels: docData.map(r => r.label),
            datasets: [{ label: 'Indikasi', data: docData.map(r => Number(r.total)), backgroundColor: '#0d9488' }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });

    // 4. Diagnosis
    const dxData = @json($byDiagnosis);
    new Chart(document.getElementById('chartDiagnosisFrag'), {
        type: 'doughnut',
        data: {
            labels: dxData.map(r => r.label),
            datasets: [{ data: dxData.map(r => Number(r.total)), backgroundColor: ['#dc2626','#ea580c','#d97706','#2563eb','#0d9488','#6366f1','#db2777'] }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });

    // 5. Kunjungan Berulang per Pasien
    const repeatData = @json($repeatPatientsChart);
    new Chart(document.getElementById('chartRepeatPatients'), {
        type: 'bar',
        data: {
            labels: repeatData.map(r => (r.patient_label || r.card_label || 'Pasien')),
            datasets: [
                { label: 'Total Kunjungan RJ', data: repeatData.map(r => Number(r.total_visits)), backgroundColor: '#3b82f6' },
                { label: 'Indikasi Merah', data: repeatData.map(r => Number(r.red_visits)), backgroundColor: '#dc2626' }
            ]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
</script>
@endpush
