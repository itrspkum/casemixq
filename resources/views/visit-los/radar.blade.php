@extends('layouts.app')

@section('title', 'Analisis Kunjungan & LOS — Radar Berisiko')
@section('page-title', 'Analisis Kunjungan & LOS — Radar Berkas Berisiko & Kajian Klaim')
@section('page-subtitle', 'Fragmentasi, Readmisi ≤ 30 Hari, Konsul Internal, Kontrol Pasca Rawat Inap, KNS, PRB, Radar Berisiko, dan Kajian Ketidaksesuaian Klaim')

@section('content')
@include('visit-los._nav')

@php $s = $data['summary']; @endphp
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-danger">
            <div class="small text-muted fw-semibold">Radar Berkas Berisiko</div>
            <div class="fs-3 fw-bold text-danger mt-1">{{ number_format($s['radar_total_count']) }}</div>
            <small class="text-muted">Risiko tinggi (&ge;70): {{ $s['radar_high_count'] }} | Fragmentasi: {{ $s['fragmentation_count'] }}</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-warning">
            <div class="small text-muted fw-semibold">Readmisi &amp; Kontrol Pasca RI</div>
            <div class="small fw-bold text-danger mt-1">Readmisi RI (&le; 30 hr): {{ number_format($s['readmission_count']) }}</div>
            <div class="small fw-bold text-warning-emphasis">Kontrol Pasca RI (&le; 14 hr): {{ number_format($s['post_ri_control_count']) }}</div>
            <small class="text-muted">Konsul Internal RJ: {{ number_format($s['internal_consult_count']) }}</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-info">
            <div class="small text-muted fw-semibold">KNS &amp; Kandidat PRB</div>
            <div class="small fw-bold text-info-emphasis mt-1">KNS (Non-Spesifik): {{ number_format($s['kns_count']) }}</div>
            <div class="small fw-bold text-success">Kandidat PRB (RJ Kronis): {{ number_format($s['prb_count']) }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-dark">
            <div class="small text-muted fw-semibold">Kajian Ketidaksesuaian Klaim</div>
            <div class="fs-3 fw-bold mt-1">{{ number_format($s['mismatch_count']) }}</div>
            <small class="text-muted">Grouping, koding, &amp; purifikasi</small>
        </div>
    </div>
</div>

{{-- Radar Berkas Berisiko --}}
<div class="card card-exec p-3 mb-4">
    <h6 class="fw-bold mb-3"><i class="bi bi-radar text-danger me-2"></i>Radar Berkas Berisiko (Multi-Sinyal Audit)</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle small datatable">
            <thead class="table-light">
                <tr>
                    <th>No. SEP</th>
                    <th>Layanan &amp; DPJP</th>
                    <th>ICD-10 &amp; LOS</th>
                    <th class="text-center">Skor Radar</th>
                    <th>Sinyal Risiko Terdeteksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['radar_rows'] as $row)
                    <tr>
                        <td><a href="{{ route('analysis.show', $row['claim']->id) }}" class="fw-bold text-decoration-none">{{ $row['claim']->no_sep }}</a></td>
                        <td>
                            <span class="badge bg-{{ $row['claim']->jenis_pelayanan === 'RI' ? 'primary' : 'info' }}">{{ $row['claim']->jenis_pelayanan }}</span>
                            <div class="text-muted">{{ $row['claim']->dpjp_name ?: '-' }}</div>
                        </td>
                        <td>
                            <span class="badge bg-dark-subtle text-dark">{{ $row['claim']->primary_icd10 ?: '-' }}</span>
                            <span class="text-muted ms-1">LOS {{ $row['claim']->los_days }} hr | Sev {{ $row['claim']->severity_level }}</span>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-{{ $row['radar_score'] >= 70 ? 'danger' : 'warning text-dark' }} fs-6">{{ $row['radar_score'] }}</span>
                        </td>
                        <td>
                            @foreach($row['signals'] as $sig)
                                <span class="badge bg-danger-subtle text-danger me-1 mb-1">{{ $sig }}</span>
                            @endforeach
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Readmisi, Konsul Internal, Kontrol Pasca RI --}}
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-arrow-counterclockwise text-danger me-2"></i>Readmisi Rawat Inap (&le; 30 Hari) &amp; Kontrol Pasca RI (&le; 14 Hari)</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle small datatable">
                    <thead class="table-light">
                        <tr><th>Pola</th><th>SEP Sekarang</th><th>SEP Sebelumnya</th><th>Selisih</th><th>ICD-10</th></tr>
                    </thead>
                    <tbody>
                        @foreach($data['readmissions'] as $r)
                            <tr>
                                <td><span class="badge bg-danger">Readmisi RI</span></td>
                                <td><a href="{{ route('analysis.show', $r['claim']->id) }}" class="fw-bold text-decoration-none">{{ $r['claim']->no_sep }}</a></td>
                                <td>{{ $r['prev_claim']->no_sep }}</td>
                                <td class="fw-bold text-danger">{{ $r['gap_days'] }} hr</td>
                                <td>{{ $r['claim']->primary_icd10 }} {{ $r['same_dx'] ? '(Dx Sama)' : '' }}</td>
                            </tr>
                        @endforeach
                        @foreach($data['post_inpatient_controls'] as $p)
                            <tr>
                                <td><span class="badge bg-warning text-dark">Kontrol Pasca RI</span></td>
                                <td><a href="{{ route('analysis.show', $p['claim']->id) }}" class="fw-bold text-decoration-none">{{ $p['claim']->no_sep }}</a></td>
                                <td>{{ $p['ri_claim']->no_sep }}</td>
                                <td class="fw-bold text-warning-emphasis">{{ $p['gap_days'] }} hr</td>
                                <td>{{ $p['claim']->primary_icd10 }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-signpost-split text-info me-2"></i>Konsul Internal RJ, KNS &amp; Kandidat PRB</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle small datatable">
                    <thead class="table-light">
                        <tr><th>Kategori</th><th>No. SEP</th><th>Poli / ICD-10</th><th>Keterangan</th></tr>
                    </thead>
                    <tbody>
                        @foreach($data['internal_consults'] as $ic)
                            <tr>
                                <td><span class="badge bg-info text-dark">Konsul Internal</span></td>
                                <td><a href="{{ route('analysis.show', $ic['claim']->id) }}" class="fw-bold text-decoration-none">{{ $ic['claim']->no_sep }}</a></td>
                                <td>{{ $ic['claim']->poli_name }} ({{ $ic['claim']->primary_icd10 }})</td>
                                <td>Poli berbeda dari {{ $ic['prev_claim']->poli_name }} ({{ $ic['gap_days'] }} hr)</td>
                            </tr>
                        @endforeach
                        @foreach($data['kns_cases'] as $kns)
                            <tr>
                                <td><span class="badge bg-secondary">KNS</span></td>
                                <td><a href="{{ route('analysis.show', $kns['claim']->id) }}" class="fw-bold text-decoration-none">{{ $kns['claim']->no_sep }}</a></td>
                                <td>{{ $kns['claim']->primary_icd10 }}</td>
                                <td>{{ $kns['reason'] }}</td>
                            </tr>
                        @endforeach
                        @foreach($data['prb_candidates'] as $prb)
                            <tr>
                                <td><span class="badge bg-success">Kandidat PRB</span></td>
                                <td><a href="{{ route('analysis.show', $prb['claim']->id) }}" class="fw-bold text-decoration-none">{{ $prb['claim']->no_sep }}</a></td>
                                <td>{{ $prb['claim']->primary_icd10 }}</td>
                                <td>{{ $prb['condition_name'] }} — evaluasi kelayakan rujuk balik FKTP</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Kajian Ketidaksesuaian Klaim --}}
<div class="card card-exec p-3">
    <h6 class="fw-bold mb-3"><i class="bi bi-journal-x text-warning me-2"></i>Kajian Ketidaksesuaian Klaim</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle small datatable">
            <thead class="table-light">
                <tr><th>No. SEP</th><th>Layanan &amp; DPJP</th><th>INA-CBG &amp; Sev</th><th>Rincian Ketidaksesuaian</th></tr>
            </thead>
            <tbody>
                @foreach($data['mismatch_cases'] as $m)
                    <tr>
                        <td><a href="{{ route('analysis.show', $m['claim']->id) }}" class="fw-bold text-decoration-none">{{ $m['claim']->no_sep }}</a></td>
                        <td>{{ $m['claim']->jenis_pelayanan }} | {{ $m['claim']->dpjp_name ?: '-' }}</td>
                        <td>{{ $m['claim']->inacbg_code ?: 'UNGROUPED' }} (Sev {{ $m['claim']->severity_level }})</td>
                        <td>
                            <ul class="ps-3 mb-0">
                                @foreach($m['mismatches'] as $msg)
                                    <li>{{ $msg }}</li>
                                @endforeach
                            </ul>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
