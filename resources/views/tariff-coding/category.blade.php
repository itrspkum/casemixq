@extends('layouts.app')

@section('title', $pageHeading)
@section('page-title', 'Kesesuaian Tarif & Koding — ' . $pageHeading)
@section('page-subtitle', $pageSubheading)

@section('content')
@include('tariff-coding._nav')

@php $s = $data['summary']; @endphp
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="small text-muted fw-semibold">Total Kasus Terkait</div>
            <div class="fs-3 fw-bold mt-1">{{ number_format($s['total_relevant']) }}</div>
            <small class="text-muted">Total Komponen Tarif: Rp {{ number_format($s['total_component_amount'], 0, ',', '.') }}</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-success">
            <div class="small text-muted fw-semibold">Sesuai (Kode &amp; Tarif Selaras)</div>
            <div class="fs-3 fw-bold text-success mt-1">{{ number_format($s['sesuai']) }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-danger">
            <div class="small text-muted fw-semibold">Biaya Ada, Kode Tindakan Kosong</div>
            <div class="fs-3 fw-bold text-danger mt-1">{{ number_format($s['undercoding_tindakan']) }}</div>
            <small class="text-muted">Potensi undercoding prosedur</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-warning">
            <div class="small text-muted fw-semibold">Kode Ada, Komponen Tarif Rp 0</div>
            <div class="fs-3 fw-bold text-warning-emphasis mt-1">{{ number_format($s['billing_nol']) }}</div>
            <small class="text-muted">Cek mapping tarif / billing SIMRS</small>
        </div>
    </div>
</div>

<div class="card card-exec p-3">
    <h6 class="fw-bold mb-3"><i class="bi bi-table text-primary me-2"></i>Hasil Cross-Check: {{ $data['title'] }}</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle small datatable">
            <thead class="table-light">
                <tr>
                    <th>No. SEP</th>
                    <th>Layanan &amp; DPJP</th>
                    <th class="text-end">Komponen Biaya RS</th>
                    <th>Kode Tindakan Terkait</th>
                    <th>Status Cross-Check</th>
                    <th>Catatan Audit</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['rows'] as $row)
                    @php
                        switch ($row['status']) {
                            case 'SESUAI':
                                $badge = 'success';
                                break;
                            case 'UNDER_CODE':
                                $badge = 'danger';
                                break;
                            default:
                                $badge = 'warning text-dark';
                                break;
                        }
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route('analysis.show', $row['claim']->id) }}" class="fw-bold text-decoration-none">{{ $row['claim']->no_sep }}</a>
                            <div class="text-muted" style="font-size:0.75rem;">{{ $row['claim']->primary_icd10 ?: '-' }} | {{ $row['claim']->inacbg_code ?: '-' }}</div>
                        </td>
                        <td>
                            <span class="badge bg-{{ $row['claim']->jenis_pelayanan === 'RI' ? 'primary' : 'info' }}">{{ $row['claim']->jenis_pelayanan }}</span>
                            <div class="text-muted">{{ $row['claim']->dpjp_name ?: '-' }}</div>
                        </td>
                        <td class="text-end fw-bold">
                            Rp {{ number_format($row['billing_amount'], 0, ',', '.') }}
                            @if($row['extra_value'] > 0)
                                <div class="text-muted fw-normal" style="font-size:0.74rem;">{{ $row['extra_value'] }} kantong darah</div>
                            @endif
                        </td>
                        <td>
                            @if(!empty($row['matched_procs']))
                                <span class="badge bg-primary">{{ implode(', ', $row['matched_procs']) }}</span>
                            @else
                                <span class="badge bg-danger-subtle text-danger">Tidak ada kode</span>
                            @endif
                        </td>
                        <td><span class="badge bg-{{ $badge }}">{{ $row['status_label'] }}</span></td>
                        <td class="text-muted">{{ $row['note'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
