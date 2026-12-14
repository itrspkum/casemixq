@extends('layouts.app')

@section('title', 'Purifikasi Klaim BPJS')
@section('page-title', 'Purifikasi Kebersihan Berkas Sebelum Pengajuan')
@section('page-subtitle', 'Pemeriksaan duplikasi berkas, kelengkapan elemen klaim, dan SEP terbit di hari libur sebelum diajukan ke BPJS')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div class="alert alert-info border-0 shadow-sm small mb-0 py-2 flex-grow-1">
        <i class="bi bi-shield-check me-2"></i>
        <strong>Purifikasi Pra-Pengajuan:</strong> Memastikan berkas klaim bersih dari duplikasi No. SEP / klaim ganda, lengkap secara administratif &amp; klinis, dan tidak bermasalah terkait penerbitan SEP pada hari libur.
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('purification.export.excel', request()->query()) }}" class="btn btn-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i>Export Excel
        </a>
        @if(auth()->user()->hasRole(['admin', 'casemix', 'coder', 'verifikator']))
            <form method="POST" action="{{ route('purification.run') }}">
                @csrf
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-arrow-repeat me-1"></i>Jalankan Purifikasi Ulang
                </button>
            </form>
        @endif
    </div>
</div>

{{-- Kartu KPI Purifikasi --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-2">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="text-muted small fw-semibold">Total Berkas</div>
            <div class="fs-3 fw-bold mt-1">{{ number_format($kpis['totalClaims']) }}</div>
            <small class="text-muted">Skor Rata-rata: {{ $kpis['avgScore'] }}/100</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-success">
            <div class="text-muted small fw-semibold">Berkas Bersih</div>
            <div class="fs-3 fw-bold mt-1 text-success">{{ number_format($kpis['cleanCount']) }}</div>
            <small class="text-muted">Siap diajukan</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-warning">
            <div class="text-muted small fw-semibold">Perlu Perbaikan</div>
            <div class="fs-3 fw-bold mt-1 text-warning-emphasis">{{ number_format($kpis['needsFixCount']) }}</div>
            <small class="text-muted">Lengkapi / klarifikasi</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-danger">
            <div class="text-muted small fw-semibold">Duplikasi</div>
            <div class="fs-3 fw-bold mt-1 text-danger">{{ number_format($kpis['duplicateCount']) }}</div>
            <small class="text-muted">SEP / klaim ganda</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-warning">
            <div class="text-muted small fw-semibold">Tidak Lengkap</div>
            <div class="fs-3 fw-bold mt-1 text-warning-emphasis">{{ number_format($kpis['incompleteCount']) }}</div>
            <small class="text-muted">Data/berkas kurang</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-danger">
            <div class="text-muted small fw-semibold">SEP Hari Libur</div>
            <div class="fs-3 fw-bold mt-1 text-danger">{{ number_format($kpis['holidayCount']) }}</div>
            <small class="text-muted"><a href="{{ route('purification.holidays') }}" class="text-decoration-none">Lihat detail libur &rarr;</a></small>
        </div>
    </div>
</div>

{{-- Filter Purifikasi --}}
<div class="card card-exec p-3 mb-4">
    <form method="GET" action="{{ route('purification.index') }}" class="row g-2 align-items-end">
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Kategori Temuan</label>
            <select name="issue_category" class="form-select form-select-sm">
                <option value="">Semua Kategori</option>
                <option value="duplicate" {{ request('issue_category') === 'duplicate' ? 'selected' : '' }}>Duplikasi</option>
                <option value="incomplete" {{ request('issue_category') === 'incomplete' ? 'selected' : '' }}>Ketidaklengkapan</option>
                <option value="holiday" {{ request('issue_category') === 'holiday' ? 'selected' : '' }}>SEP Hari Libur</option>
                <option value="clean" {{ request('issue_category') === 'clean' ? 'selected' : '' }}>Berkas Bersih</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Status Purifikasi</label>
            <select name="purification_status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                @foreach($statuses as $key => $label)
                    <option value="{{ $key }}" {{ request('purification_status') === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Tindak Lanjut</label>
            <select name="followup_status" class="form-select form-select-sm">
                <option value="">Semua</option>
                @foreach($followupStatuses as $key => $label)
                    <option value="{{ $key }}" {{ request('followup_status') === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Layanan</label>
            <select name="jenis_pelayanan" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="RI" {{ request('jenis_pelayanan') === 'RI' ? 'selected' : '' }}>Rawat Inap</option>
                <option value="RJ" {{ request('jenis_pelayanan') === 'RJ' ? 'selected' : '' }}>Rawat Jalan</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Cari SEP / Poli / ICD-10</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="No. SEP, Poli, DPJP...">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-search me-1"></i>Filter</button>
            <a href="{{ route('purification.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

{{-- Tabel Hasil Purifikasi --}}
<div class="card card-exec p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle small">
            <thead class="table-light">
                <tr>
                    <th>No. SEP &amp; Tgl Terbit</th>
                    <th>Layanan &amp; DPJP</th>
                    <th class="text-center">Skor</th>
                    <th>Parameter Kebersihan</th>
                    <th>Temuan &amp; Rekomendasi</th>
                    <th>Status &amp; Tindak Lanjut</th>
                </tr>
            </thead>
            <tbody>
                @forelse($purifications as $item)
                    @php
                        switch ($item->purification_status) {
                            case 'BERSIH':
                                $badgeColor = 'success';
                                break;
                            case 'PERLU_PERBAIKAN':
                                $badgeColor = 'warning text-dark';
                                break;
                            default:
                                $badgeColor = 'danger';
                                break;
                        }
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route('analysis.show', $item->claim_id) }}" class="fw-bold text-decoration-none">{{ $item->no_sep }}</a>
                            <div class="text-muted" style="font-size:0.76rem;">
                                Terbit: {{ optional($item->sep_issue_date)->format('d/m/Y') ?? '-' }}
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-{{ optional($item->claim)->jenis_pelayanan === 'RI' ? 'primary' : 'info' }}">{{ optional($item->claim)->jenis_pelayanan ?: '-' }}</span>
                            <span class="badge bg-dark-subtle text-dark">{{ optional($item->claim)->primary_icd10 ?: '-' }}</span>
                            <div class="text-muted" style="font-size:0.76rem;">
                                {{ optional($item->claim)->poli_name ?: '-' }} | {{ optional($item->claim)->dpjp_name ?: '-' }}
                            </div>
                        </td>
                        <td class="text-center">
                            <span class="fw-bold fs-6 {{ $item->cleanliness_score >= 90 ? 'text-success' : ($item->cleanliness_score >= 60 ? 'text-warning-emphasis' : 'text-danger') }}">
                                {{ $item->cleanliness_score }}
                            </span>
                        </td>
                        <td>
                            <div class="d-flex flex-column gap-1">
                                <span class="badge bg-{{ $item->is_duplicate ? 'danger' : 'success-subtle text-success' }}">
                                    {{ $item->is_duplicate ? 'DUPLIKASI' : 'Non-Duplikat' }}
                                </span>
                                <span class="badge bg-{{ $item->is_incomplete ? 'warning text-dark' : 'success-subtle text-success' }}">
                                    {{ $item->is_incomplete ? 'TIDAK LENGKAP' : 'Data Lengkap' }}
                                </span>
                                <span class="badge bg-{{ $item->is_holiday_sep ? 'danger' : 'success-subtle text-success' }}">
                                    {{ $item->is_holiday_sep ? 'SEP HARI LIBUR' : 'Hari Kerja' }}
                                </span>
                            </div>
                        </td>
                        <td style="max-width:340px;">
                            @if(!empty($item->issues))
                                <ul class="ps-3 mb-1 text-danger-emphasis">
                                    @foreach($item->issues as $iss)
                                        <li>{{ $iss }}</li>
                                    @endforeach
                                </ul>
                            @endif
                            @if(!empty($item->recommendations))
                                <div class="text-muted" style="font-size:0.77rem;">
                                    <i class="bi bi-lightbulb text-primary me-1"></i>{{ $item->recommendations[0] }}
                                </div>
                            @endif
                        </td>
                        <td style="min-width:210px;">
                            <div class="mb-2">
                                <span class="badge bg-{{ $badgeColor }}">{{ $statuses[$item->purification_status] ?? $item->purification_status }}</span>
                            </div>
                            @if(auth()->user()->hasRole(['admin', 'casemix', 'coder', 'verifikator']))
                            <form method="POST" action="{{ route('purification.followup', $item) }}" class="d-flex flex-column gap-1">
                                @csrf
                                @method('PATCH')
                                <select name="followup_status" class="form-select form-select-sm">
                                    @foreach($followupStatuses as $fKey => $fLabel)
                                        <option value="{{ $fKey }}" {{ $item->followup_status === $fKey ? 'selected' : '' }}>{{ $fLabel }}</option>
                                    @endforeach
                                </select>
                                <div class="input-group input-group-sm">
                                    <input type="text" name="verifier_notes" value="{{ $item->verifier_notes }}" class="form-control" placeholder="Catatan verifikator...">
                                    <button type="submit" class="btn btn-outline-primary">Simpan</button>
                                </div>
                            </form>
                            @else
                                <span class="badge bg-secondary-subtle text-dark">{{ $item->followup_status_label }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            Belum ada data klaim aktif untuk dilakukan purifikasi. Upload file TXT INA-CBG terlebih dahulu.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">
        {{ $purifications->links() }}
    </div>
</div>
@endsection
