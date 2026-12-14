@extends('layouts.app')

@section('title', 'Upload TXT E-Klaim')
@section('page-title', 'Modul Upload TXT Otomatis (Smart Parser INA-CBG)')
@section('page-subtitle', 'Petugas hanya perlu upload file TXT hasil ekspor E-Klaim — sistem otomatis mendeteksi struktur & menganalisis')

@section('content')
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card card-exec p-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-cloud-arrow-up text-primary me-2"></i>Upload File TXT E-Klaim</h6>
            <form method="POST" action="{{ route('upload.store') }}" enctype="multipart/form-data" id="uploadForm">
                @csrf
                <div id="dropZone" class="border border-2 border-dashed border-primary rounded-4 p-4 text-center bg-light mb-3" style="cursor:pointer;">
                    <i class="bi bi-file-earmark-text text-primary display-5"></i>
                    <p class="fw-semibold mt-2 mb-1">Tarik & lepaskan satu atau banyak file TXT E-Klaim di sini</p>
                    <p class="text-muted small mb-2">atau klik untuk memilih banyak file sekaligus (.txt, .csv, .tsv maks 25MB/file)</p>
                    <div id="selectedFileList" class="d-flex flex-wrap justify-content-center gap-1 mt-2">
                        <span class="badge bg-primary-subtle text-primary" id="selectedFileName">Belum ada file dipilih</span>
                    </div>
                    <input type="file" name="txt_files[]" id="txtFileInput" class="d-none" accept=".txt,.csv,.tsv" multiple required>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Profil Format Parser (Opsional — Auto-Detect Aktif)</label>
                    <select name="parser_profile_id" class="form-select">
                        <option value="">Deteksi Otomatis oleh Smart TXT Parser</option>
                        @foreach($profiles as $p)
                            <option value="{{ $p->id }}">{{ $p->name }} (v{{ $p->version }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Mode Pemrosesan</label>
                    <select name="process_mode" class="form-select">
                        <option value="sync">Langsung Proses & Analisis Sekarang (Direkomendasikan untuk &lt; 2.000 klaim)</option>
                        <option value="queue">Jalankan di Background (Laravel Queue Worker)</option>
                    </select>
                </div>

                <div class="alert alert-info border-0 small py-2 mb-3">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    Sistem hanya menggunakan <strong>satu data TXT aktif</strong>. Ketika Anda mengupload file TXT baru, data TXT sebelumnya akan otomatis digantikan oleh file yang baru.
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="use_default_hospital" value="1" id="useDefaultHospital">
                    <label class="form-check-label small" for="useDefaultHospital">
                        Gunakan Kode/Nama RS default sistem jika file TXT tidak mencantumkan kolom rumah sakit
                    </label>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-semibold py-2" id="submitBtn">
                    <i class="bi bi-lightning-charge me-1"></i> Upload, Deteksi & Analisis Otomatis
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card card-exec p-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-file-earmark-check text-success me-2"></i>File TXT Aktif Saat Ini ({{ ($activeImports ?? collect())->count() }} File)</h6>
            @if(($activeImports ?? collect())->isNotEmpty())
                @foreach($activeImports as $imp)
                    <div class="border rounded-3 p-3 bg-light {{ !$loop->last ? 'mb-3' : '' }}">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                            <div>
                                <div class="fw-bold fs-6">{{ $imp->original_filename }}</div>
                                <small class="text-muted">Diupload: {{ $imp->created_at->format('d/m/Y H:i') }} oleh {{ optional($imp->user)->name ?? '-' }}</small>
                            </div>
                            @php
                                switch ($imp->status) {
                                    case 'analyzed':
                                        $badge = 'success';
                                        break;
                                    case 'mapping_required':
                                        $badge = 'warning text-dark';
                                        break;
                                    case 'processing':
                                        $badge = 'info';
                                        break;
                                    case 'failed':
                                        $badge = 'danger';
                                        break;
                                    default:
                                        $badge = 'secondary';
                                        break;
                                }
                            @endphp
                            <span class="badge bg-{{ $badge }} fs-6">{{ strtoupper($imp->status) }}</span>
                        </div>
                        <div class="small text-muted mb-2">
                            Encoding: <strong>{{ $imp->detected_encoding }}</strong> |
                            Delimiter: <strong>{{ $imp->detected_delimiter }}</strong> |
                            Total baris: <strong>{{ $imp->total_rows }}</strong> |
                            Terproses: <strong>{{ $imp->processed_rows }}</strong> |
                            SEP Tersimpan: <strong>{{ number_format($imp->claims_count) }}</strong>
                        </div>
                        <div class="progress mb-3" style="height:8px;">
                            <div class="progress-bar bg-{{ $imp->status === 'analyzed' ? 'success' : ($imp->status === 'failed' ? 'danger' : 'primary') }}" style="width:{{ $imp->progress_percent }}%"></div>
                        </div>
                        <div class="d-flex gap-2 flex-wrap">
                            <a href="{{ route('upload.preview', $imp) }}" class="btn btn-outline-primary btn-sm">Detail Parsing</a>
                            @if($imp->status === 'analyzed')
                                <a href="{{ route('dashboard') }}" class="btn btn-primary btn-sm">Buka Dashboard</a>
                                <a href="{{ route('analysis.index') }}" class="btn btn-outline-dark btn-sm">Analisis Klaim</a>
                                <a href="{{ route('fragmentation.index') }}" class="btn btn-outline-danger btn-sm">Cek Fragmentasi BPJS</a>
                            @endif
                        </div>
                    </div>
                @endforeach
            @else
                <div class="text-center text-muted py-5">
                    <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                    Belum ada file TXT yang aktif. Silakan upload file TXT INA-CBG di panel sebelah kiri.
                </div>
            @endif
        </div>
    </div>
</div>

@include('partials.txt-connectivity-grid', ['connectivityStats' => $connectivityStats ?? []])
@endsection

@push('scripts')
<script>
    const dropZone = document.getElementById('dropZone');
    const fileInput = document.getElementById('txtFileInput');
    const fileListEl = document.getElementById('selectedFileList');

    function renderSelectedFiles(files) {
        if (!files || !files.length) {
            fileListEl.innerHTML = '<span class="badge bg-primary-subtle text-primary">Belum ada file dipilih</span>';
            return;
        }
        let html = '';
        for (const f of files) {
            const kb = Math.max(1, Math.round(f.size / 1024));
            html += `<span class="badge bg-primary text-white">${f.name} (${kb} KB)</span>`;
        }
        fileListEl.innerHTML = html;
    }

    dropZone.addEventListener('click', () => fileInput.click());
    dropZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropZone.classList.add('bg-primary-subtle');
    });
    dropZone.addEventListener('dragleave', () => dropZone.classList.remove('bg-primary-subtle'));
    dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.classList.remove('bg-primary-subtle');
        if (e.dataTransfer.files.length) {
            fileInput.files = e.dataTransfer.files;
            renderSelectedFiles(e.dataTransfer.files);
        }
    });
    fileInput.addEventListener('change', () => {
        renderSelectedFiles(fileInput.files);
    });
</script>
@endpush
