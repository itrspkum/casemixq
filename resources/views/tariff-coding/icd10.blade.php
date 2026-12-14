@extends('layouts.app')

@section('title', 'Audit Koding ICD-10')
@section('page-title', 'Kesesuaian Tarif & Koding — Audit Koding ICD-10')
@section('page-subtitle', 'Pemeriksaan Kode Gabung (Combination Code), Urutan Diagnosis Utama vs Sekunder, dan Aturan Excludes')

@section('content')
@include('tariff-coding._nav')

@php $s = $data['summary']; @endphp
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-2">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="small text-muted fw-semibold">Klaim Diaudit</div>
            <div class="fs-3 fw-bold mt-1">{{ number_format($s['total_evaluated']) }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-success">
            <div class="small text-muted fw-semibold">Koding Sesuai</div>
            <div class="fs-3 fw-bold text-success mt-1">{{ number_format($s['sesuai']) }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-warning">
            <div class="small text-muted fw-semibold">Potensi Kode Gabung</div>
            <div class="fs-3 fw-bold text-warning-emphasis mt-1">{{ number_format($s['kode_gabung']) }}</div>
            <small class="text-muted">I10+N18/I50, DM komplikasi, K80+K81, J44.0</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-info">
            <div class="small text-muted fw-semibold">Urutan Diagnosis (Main Condition)</div>
            <div class="fs-3 fw-bold text-info-emphasis mt-1">{{ number_format($s['urutan_diagnosis']) }}</div>
            <small class="text-muted">Asterisk / gejala / komorbiditas jadi utama</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-danger">
            <div class="small text-muted fw-semibold">Aturan Excludes</div>
            <div class="fs-3 fw-bold text-danger mt-1">{{ number_format($s['excludes']) }}</div>
            <small class="text-muted">E10+E11, O80+O82, dll.</small>
        </div>
    </div>
</div>

<div class="card card-exec p-3">
    <h6 class="fw-bold mb-3"><i class="bi bi-list-check text-primary me-2"></i>Daftar Temuan Audit Koding ICD-10 ({{ number_format($s['issue_cases']) }} SEP)</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle small datatable">
            <thead class="table-light">
                <tr>
                    <th>No. SEP</th>
                    <th>Layanan &amp; DPJP</th>
                    <th>Diagnosis Utama</th>
                    <th>Diagnosis Sekunder</th>
                    <th>Kategori Audit</th>
                    <th>Temuan &amp; Rekomendasi Koding</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['cases'] as $row)
                    <tr>
                        <td>
                            <a href="{{ route('analysis.show', $row['claim']->id) }}" class="fw-bold text-decoration-none">{{ $row['claim']->no_sep }}</a>
                            <div class="text-muted" style="font-size:0.75rem;">{{ $row['claim']->inacbg_code ?: 'UNGROUPED' }}</div>
                        </td>
                        <td>
                            <span class="badge bg-{{ $row['claim']->jenis_pelayanan === 'RI' ? 'primary' : 'info' }}">{{ $row['claim']->jenis_pelayanan }}</span>
                            <div class="text-muted">{{ $row['claim']->dpjp_name ?: '-' }}</div>
                        </td>
                        <td><span class="badge bg-dark">{{ $row['primary'] }}</span></td>
                        <td>{{ !empty($row['secondary']) ? implode(', ', $row['secondary']) : '-' }}</td>
                        <td>
                            @if($row['has_combo'])<span class="badge bg-warning text-dark">Kode Gabung</span>@endif
                            @if($row['has_sequence'])<span class="badge bg-info text-dark">Urutan</span>@endif
                            @if($row['has_excludes'])<span class="badge bg-danger">Excludes</span>@endif
                        </td>
                        <td>
                            <ul class="ps-3 mb-0">
                                @foreach($row['findings'] as $f)
                                    <li><strong>{{ $f['type'] }}:</strong> {{ $f['msg'] }}</li>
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
