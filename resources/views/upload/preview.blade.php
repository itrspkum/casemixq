@extends('layouts.app')

@section('title', 'Preview & Status Parsing TXT')
@section('page-title', 'Detail Deteksi Format & Parsing: ' . $import->batch_code)
@section('page-subtitle', $import->original_filename)

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card card-exec p-3 h-100">
            <div class="small text-muted">Encoding & Delimiter</div>
            <div class="fw-bold mt-1">{{ $import->detected_encoding ?? '-' }} | {{ $import->detected_delimiter ?? '-' }}</div>
            <small class="text-muted">Struktur: {{ $import->record_structure ?? '-' }}</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-exec p-3 h-100">
            <div class="small text-muted">Format & Versi Terdeteksi</div>
            <div class="fw-bold mt-1">{{ $import->detected_format ?? 'Perlu Pemetaan' }}</div>
            <small class="text-muted">Versi: {{ $import->detected_version ?? '-' }}</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-exec p-3 h-100">
            <div class="small text-muted">Progress Parsing</div>
            <div class="progress my-2" style="height:10px;">
                <div id="parseProgressBar" class="progress-bar bg-{{ $import->status === 'analyzed' ? 'success' : 'primary' }}" style="width:{{ $import->progress_percent }}%"></div>
            </div>
            <div class="small fw-semibold"><span id="parseProgressText">{{ $import->progress_percent }}%</span> (<span id="processedRowsText">{{ $import->processed_rows }}</span> / {{ $import->total_rows }} baris)</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-exec p-3 h-100">
            <div class="small text-muted">Status Batch</div>
            <div class="mt-1">
                <span id="statusBadge" class="badge fs-6 bg-{{ $import->status === 'analyzed' ? 'success' : ($import->status === 'mapping_required' ? 'warning text-dark' : ($import->status === 'failed' ? 'danger' : 'info')) }}">
                    {{ strtoupper($import->status) }}
                </span>
            </div>
            @if($import->status === 'analyzed')
                <div class="mt-2 d-flex gap-2">
                    <a href="{{ route('analysis.index') }}" class="btn btn-sm btn-primary">Lihat Analisis</a>
                    <a href="{{ route('reports.pdf') }}" class="btn btn-sm btn-danger"><i class="bi bi-file-pdf"></i> PDF</a>
                </div>
            @endif
        </div>
    </div>
</div>

@if($import->status === 'mapping_required')
<div class="card card-exec p-4 mb-4 border-warning">
    <h5 class="fw-bold text-warning-emphasis mb-2"><i class="bi bi-diagram-2 me-2"></i>Pemetaan Kolom Diperlukan (Format Belum Dikenali)</h5>
    <p class="small text-muted mb-3">Sistem tidak mengarang data. Silakan pilih kolom TXT yang sesuai dengan field Casemix INA-CBG di bawah ini.</p>
    <form method="POST" action="{{ route('upload.map', $import) }}">
        @csrf
        <div class="row g-3">
            @foreach($targetFields as $fieldKey => $fieldLabel)
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">{{ $fieldLabel }}</label>
                    <select name="mapping[{{ $fieldKey }}]" class="form-select form-select-sm">
                        <option value="">-- Abaikan / Tidak Tersedia --</option>
                        @foreach(($import->header_columns ?? []) as $colIdx => $colName)
                            <option value="{{ $colName }}" {{ ($import->mapping_override[$fieldKey] ?? '') === $colName ? 'selected' : '' }}>
                                {{ $colName }} (Kolom #{{ $colIdx + 1 }})
                            </option>
                        @endforeach
                    </select>
                </div>
            @endforeach
        </div>
        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-warning fw-semibold">Simpan Mapping & Jalankan Analisis</button>
        </div>
    </form>
</div>
@endif

@if(!empty($import->error_summary))
<div class="card card-exec p-4 mb-4 border-danger">
    <h6 class="fw-bold text-danger mb-2"><i class="bi bi-exclamation-triangle me-1"></i>Kesalahan Pembacaan Baris ({{ count($import->error_summary) }})</h6>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr><th>Baris</th><th>Pesan Kesalahan</th><th>Cuplikan Data</th></tr></thead>
            <tbody>
                @foreach($import->error_summary as $err)
                    <tr>
                        <td>{{ $err['row'] ?? '-' }}</td>
                        <td class="text-danger">{{ $err['message'] ?? '-' }}</td>
                        <td class="small text-muted"><code>{{ $err['raw_preview'] ?? '-' }}</code></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<div class="card card-exec p-4">
    <h6 class="fw-bold mb-3"><i class="bi bi-table me-2 text-primary"></i>Preview Isi File TXT (Maksimal 10 Baris Pertama)</h6>
    <div class="table-responsive">
        <table class="table table-sm table-bordered small">
            <thead class="table-light">
                <tr>
                    @foreach(($import->header_columns ?? []) as $h)
                        <th>{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse(($import->preview_rows ?? []) as $row)
                    <tr>
                        @foreach($row as $cell)
                            <td>{{ $cell }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td class="text-center text-muted">Tidak ada preview baris.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($import->status === 'analyzed')
    @include('partials.txt-connectivity-grid', ['connectivityStats' => $connectivityStats ?? []])
@endif
@endsection

@if(in_array($import->status, ['pending', 'processing']))
@push('scripts')
<script>
    const timer = setInterval(async () => {
        const res = await fetch("{{ route('upload.progress', $import) }}");
        if (!res.ok) return;
        const data = await res.json();
        document.getElementById('parseProgressBar').style.width = data.progress_percent + '%';
        document.getElementById('parseProgressText').textContent = data.progress_percent + '%';
        document.getElementById('processedRowsText').textContent = data.processed_rows;
        document.getElementById('statusBadge').textContent = data.status.toUpperCase();
        if (data.status === 'analyzed' || data.status === 'failed' || data.status === 'mapping_required') {
            clearInterval(timer);
            location.reload();
        }
    }, 2000);
</script>
@endpush
@endif
