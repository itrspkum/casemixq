@extends('layouts.app')

@section('title', 'Rekap & Ringkasan Klaim — Jelajah Data')
@section('page-title', 'Rekap & Ringkasan Klaim — Jelajah Data Interaktif')
@section('page-subtitle', 'Eksplorasi seluruh data klaim aktif berdasarkan pasien, No. SEP, CMG, kelas rawat, severity, DPJP, dan rentang tanggal')

@section('content')
@include('claim-recap._nav')

<div class="card card-exec p-3 mb-4">
    <form method="GET" action="{{ route('claim-recap.explore') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Cari SEP / Pasien / RM / ICD-10 / INA-CBG</label>
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control form-control-sm" placeholder="Ketik kata kunci...">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Layanan</label>
            <select name="jenis_pelayanan" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="RI" {{ ($filters['jenis_pelayanan'] ?? '') === 'RI' ? 'selected' : '' }}>RI</option>
                <option value="RJ" {{ ($filters['jenis_pelayanan'] ?? '') === 'RJ' ? 'selected' : '' }}>RJ</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">CMG</label>
            <select name="cmg_code" class="form-select form-select-sm">
                <option value="">Semua CMG</option>
                @foreach($cmgLabels as $code => $lbl)
                    <option value="{{ $code }}" {{ ($filters['cmg_code'] ?? '') === $code ? 'selected' : '' }}>{{ $lbl }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Severity</label>
            <select name="severity_level" class="form-select form-select-sm">
                <option value="">Semua</option>
                @foreach([0,1,2,3] as $sv)
                    <option value="{{ $sv }}" {{ (string)($filters['severity_level'] ?? '') === (string)$sv ? 'selected' : '' }}>Level {{ $sv }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Dokter DPJP</label>
            <select name="dpjp_name" class="form-select form-select-sm">
                <option value="">Semua DPJP</option>
                @foreach($dpjpOptions as $doc)
                    <option value="{{ $doc }}" {{ ($filters['dpjp_name'] ?? '') === $doc ? 'selected' : '' }}>{{ $doc }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Kelas Rawat</label>
            <select name="kelas_rawat" class="form-select form-select-sm">
                <option value="">Semua</option>
                @foreach(['1','2','3','VIP','0'] as $kls)
                    <option value="{{ $kls }}" {{ ($filters['kelas_rawat'] ?? '') === $kls ? 'selected' : '' }}>Kelas {{ $kls }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Status Klaim</label>
            <select name="claim_status" class="form-select form-select-sm">
                <option value="">Semua</option>
                @foreach(['submitted','approved','pending_actual','rejected'] as $st)
                    <option value="{{ $st }}" {{ ($filters['claim_status'] ?? '') === $st ? 'selected' : '' }}>{{ strtoupper($st) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Tgl Dari</label>
            <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Tgl Sampai</label>
            <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-search me-1"></i>Jelajahi Data</button>
            <a href="{{ route('claim-recap.explore') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card card-exec p-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h6 class="fw-bold mb-0">Hasil Jelajah Data Klaim ({{ number_format($claims->total()) }} data ditemukan)</h6>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle small">
            <thead class="table-light">
                <tr>
                    <th>No. SEP &amp; Tanggal</th>
                    <th>Pasien (Masked)</th>
                    <th>Layanan, Poli &amp; DPJP</th>
                    <th>ICD-10 &amp; INA-CBG</th>
                    <th class="text-end">Tarif INA-CBG vs RS</th>
                    <th>Purifikasi &amp; Risiko</th>
                </tr>
            </thead>
            <tbody>
                @forelse($claims as $c)
                    <tr>
                        <td>
                            <a href="{{ route('analysis.show', $c->id) }}" class="fw-bold text-decoration-none">{{ $c->no_sep }}</a>
                            <div class="text-muted" style="font-size:0.75rem;">{{ optional($c->service_date)->format('d/m/Y') ?? '-' }} | {{ strtoupper($c->claim_status) }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $c->patient_name_masked ?: '-' }}</div>
                            <small class="text-muted">BPJS: {{ $c->no_peserta_masked ?: '-' }} | RM: {{ $c->patient_mrn_masked ?: '-' }}</small>
                        </td>
                        <td>
                            <span class="badge bg-{{ $c->jenis_pelayanan === 'RI' ? 'primary' : 'info' }}">{{ $c->jenis_pelayanan }}</span>
                            <span>Kls {{ $c->kelas_rawat }} | {{ $c->los_days }} hr</span>
                            <div class="text-muted">{{ $c->poli_name ?: '-' }} | {{ $c->dpjp_name ?: '-' }}</div>
                        </td>
                        <td>
                            <span class="badge bg-dark-subtle text-dark">{{ $c->primary_icd10 ?: '-' }}</span>
                            <span class="badge bg-primary-subtle text-primary">{{ $c->inacbg_code ?: 'UNGROUPED' }} (Sev {{ $c->severity_level }})</span>
                        </td>
                        <td class="text-end">
                            @php $diff = (float) $c->tarif_inacbg - (float) $c->tarif_rs; @endphp
                            <div class="fw-semibold">Rp {{ number_format($c->tarif_inacbg, 0, ',', '.') }}</div>
                            <small class="text-muted d-block">RS: Rp {{ number_format($c->tarif_rs, 0, ',', '.') }}</small>
                            <span class="badge bg-{{ $diff >= 0 ? 'success' : 'danger' }}-subtle text-{{ $diff >= 0 ? 'success' : 'danger' }}">
                                {{ $diff >= 0 ? '+' : '-' }}Rp {{ number_format(abs($diff), 0, ',', '.') }}
                            </span>
                        </td>
                        <td>
                            @if($c->purification)
                                <span class="badge bg-{{ $c->purification->purification_status === 'BERSIH' ? 'success' : 'warning text-dark' }}">{{ $c->purification->purification_status }}</span>
                            @endif
                            @if($c->riskAssessment)
                                <span class="badge badge-risk-{{ $c->riskAssessment->risk_category }}">{{ $c->riskAssessment->risk_category }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada data klaim sesuai kriteria pencarian.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">
        {{ $claims->links() }}
    </div>
</div>
@endsection
