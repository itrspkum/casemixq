@extends('layouts.app')

@section('title', 'Hasil Analisis AI Klaim')
@section('page-title', 'AI Claim Analyzer — Daftar Analisis per SEP')
@section('page-subtitle', 'Audit kesesuaian ICD-10, ICD-9-CM, grouping INA-CBG, severity, dan potensi undercoding/overcoding')

@section('content')
<div class="card card-exec p-3 mb-4">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Dokter (DPJP)</label>
            <select name="dpjp_name" class="form-select form-select-sm">
                <option value="">Semua Dokter DPJP</option>
                @foreach($dpjpOptions as $doc)
                    <option value="{{ $doc }}" {{ request('dpjp_name') === $doc ? 'selected' : '' }}>{{ $doc }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Untung / Rugi</label>
            <select name="profit_status" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="untung" {{ request('profit_status') === 'untung' ? 'selected' : '' }}>Untung</option>
                <option value="rugi" {{ request('profit_status') === 'rugi' ? 'selected' : '' }}>Rugi</option>
                <option value="impas" {{ request('profit_status') === 'impas' ? 'selected' : '' }}>Impas</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Jenis Pelayanan</label>
            <select name="jenis_pelayanan" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="RI" {{ request('jenis_pelayanan') === 'RI' ? 'selected' : '' }}>Rawat Inap</option>
                <option value="RJ" {{ request('jenis_pelayanan') === 'RJ' ? 'selected' : '' }}>Rawat Jalan</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Status Klaim</label>
            <select name="claim_status" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="submitted" {{ request('claim_status') === 'submitted' ? 'selected' : '' }}>Diajukan</option>
                <option value="approved" {{ request('claim_status') === 'approved' ? 'selected' : '' }}>Disetujui</option>
                <option value="pending_actual" {{ request('claim_status') === 'pending_actual' ? 'selected' : '' }}>Pending Aktual</option>
                <option value="rejected" {{ request('claim_status') === 'rejected' ? 'selected' : '' }}>Ditolak</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Cari SEP / ICD-10</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="J18.9 atau 0123R...">
        </div>
        <div class="col-md-1">
            <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-search"></i></button>
        </div>
    </form>
</div>

<div class="card card-exec p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle small">
            <thead class="table-light">
                <tr>
                    <th>Nomor SEP</th>
                    <th>Layanan & LOS</th>
                    <th>ICD-10 Utama / Sekunder</th>
                    <th>INA-CBG & Sev</th>
                    <th class="text-end">Tarif INA-CBG / RS</th>
                    <th>Risiko Pending</th>
                    <th class="text-center">Temuan AI</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($claims as $claim)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $claim->no_sep }}</div>
                            <div class="small fw-semibold text-dark">{{ $claim->patient_name_masked ?: '-' }} <span class="text-muted fw-normal">({{ $claim->patient_mrn_masked ?: '-' }})</span></div>
                            <small class="text-muted">{{ $claim->dpjp_name ?: '-' }}{{ $claim->poli_name ? ' | '.$claim->poli_name : '' }}</small>
                        </td>
                        <td>
                            <span class="badge bg-{{ $claim->jenis_pelayanan === 'RI' ? 'primary' : 'info' }}">{{ $claim->jenis_pelayanan ?: '-' }}</span>
                            <span class="text-muted">Kls {{ $claim->kelas_rawat }} | {{ $claim->los_days }} hr</span>
                            <div class="text-muted" style="font-size:0.75rem;">{{ optional($claim->service_date)->format('d/m/Y') ?? '-' }}</div>
                        </td>
                        <td>
                            <span class="badge bg-dark-subtle text-dark">{{ $claim->primary_icd10 ?: '-' }}</span>
                            @if(!empty($claim->secondary_icd10_list))
                                <div class="text-muted mt-1">{{ implode(', ', $claim->secondary_icd10_list) }}</div>
                            @endif
                            @if(!empty($claim->icd9cm_list))
                                <div class="text-primary mt-1" style="font-size:0.74rem;">Proc: {{ implode(', ', $claim->icd9cm_list) }}</div>
                            @endif
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $claim->inacbg_code ?: 'UNGROUPED' }}</div>
                            <small class="text-muted">Sev {{ $claim->severity_level }}</small>
                        </td>
                        <td class="text-end">
                            @php $gap = (float) $claim->tarif_inacbg - (float) $claim->tarif_rs; @endphp
                            <div class="fw-semibold">Rp {{ number_format($claim->tarif_inacbg, 0, ',', '.') }}</div>
                            <small class="text-muted d-block">RS: Rp {{ number_format($claim->tarif_rs, 0, ',', '.') }}</small>
                            @if($gap > 0)
                                <span class="badge bg-success-subtle text-success">Untung +Rp {{ number_format($gap, 0, ',', '.') }}</span>
                            @elseif($gap < 0)
                                <span class="badge bg-danger-subtle text-danger">Rugi -Rp {{ number_format(abs($gap), 0, ',', '.') }}</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary">Impas</span>
                            @endif
                        </td>
                        <td>
                            @if($claim->riskAssessment)
                                <span class="badge badge-risk-{{ $claim->riskAssessment->risk_category }}">
                                    {{ $claim->riskAssessment->pending_risk_score }}/100 ({{ $claim->riskAssessment->risk_category }})
                                </span>
                                @if($claim->riskAssessment->is_actual_pending)
                                    <div class="badge bg-danger mt-1">PENDING AKTUAL</div>
                                @endif
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="badge bg-{{ $claim->recommendations_count > 0 ? 'warning text-dark' : 'success-subtle text-success' }}">
                                {{ $claim->recommendations_count }} temuan
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('analysis.show', $claim) }}" class="btn btn-sm btn-outline-primary">Detail SEP</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data klaim.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $claims->links() }}
</div>
@endsection
