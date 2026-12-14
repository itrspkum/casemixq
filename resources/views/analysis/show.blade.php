@extends('layouts.app')

@section('title', 'Detail Analisis SEP ' . $claim->no_sep)
@section('page-title', 'Detail Analisis Klaim SEP: ' . $claim->no_sep)
@section('page-subtitle', ($claim->inacbg_code ?: 'UNGROUPED') . ' — ' . ($claim->inacbg_desc ?: 'Menunggu Grouping'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <a href="{{ route('analysis.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar
    </a>
    @if(!$claim->has_medical_record_attached && auth()->user()->hasRole(['admin', 'casemix', 'coder', 'verifikator']))
        <form method="POST" action="{{ route('analysis.verify-rm', $claim) }}">
            @csrf
            <button type="submit" class="btn btn-success btn-sm">
                <i class="bi bi-check2-circle me-1"></i>Tandai Sudah Diverifikasi Terhadap Rekam Medis
            </button>
        </form>
    @else
        <span class="badge bg-success fs-6"><i class="bi bi-shield-check me-1"></i>{{ optional($claim->riskAssessment)->verification_label ?? 'PERLU VERIFIKASI REKAM MEDIS' }}</span>
    @endif
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold border-bottom pb-2 mb-3">Identitas &amp; Layanan (Data TXT)</h6>
            <table class="table table-sm table-borderless small mb-0">
                <tr><td class="text-muted">Nomor SEP</td><td class="fw-bold">{{ $claim->no_sep }}</td></tr>
                <tr><td class="text-muted">Nama Pasien</td><td class="fw-semibold">{{ $claim->patient_name_masked ?: '-' }}</td></tr>
                <tr><td class="text-muted">No. RM / Kartu BPJS</td><td>{{ $claim->patient_mrn_masked ?: '-' }} / {{ $claim->no_peserta_masked ?: '-' }}</td></tr>
                <tr><td class="text-muted">Rumah Sakit</td><td>{{ $claim->hospital_name ?: ($claim->hospital_code ?: '-') }} @if($claim->hospital_code) ({{ $claim->hospital_code }}) @endif</td></tr>
                <tr><td class="text-muted">Jenis / Kelas</td><td>{{ $claim->jenis_pelayanan ?: '-' }} / Kelas {{ $claim->kelas_rawat ?: '-' }}</td></tr>
                <tr><td class="text-muted">Tgl Layanan / SEP</td><td>{{ optional($claim->service_date)->format('d/m/Y') ?? '-' }} (SEP: {{ optional($claim->sep_date)->format('d/m/Y') ?? '-' }})</td></tr>
                <tr><td class="text-muted">Tgl Masuk - Keluar</td><td>{{ optional($claim->admission_date)->format('d/m/Y') ?? '-' }} s/d {{ optional($claim->discharge_date)->format('d/m/Y') ?? '-' }} ({{ $claim->los_days }} hr)</td></tr>
                <tr><td class="text-muted">Poli / DPJP</td><td>{{ $claim->poli_name ?: '-' }} / {{ $claim->dpjp_name ?: '-' }}</td></tr>
                <tr><td class="text-muted">File Sumber TXT</td><td><small>{{ optional($claim->import)->original_filename ?? '-' }}</small></td></tr>
                <tr><td class="text-muted">Status Klaim TXT</td><td><span class="badge bg-secondary">{{ strtoupper($claim->claim_status) }}</span> @if($claim->pending_actual_reason) <small class="text-danger d-block">{{ $claim->pending_actual_reason }}</small> @endif</td></tr>
            </table>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold border-bottom pb-2 mb-3">Prediksi Risiko Pending AI</h6>
            @if($claim->riskAssessment)
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="fs-4 fw-bold">{{ $claim->riskAssessment->pending_risk_score }}/100</span>
                    <span class="badge badge-risk-{{ $claim->riskAssessment->risk_category }} fs-6">{{ $claim->riskAssessment->risk_category }}</span>
                </div>
                <div class="alert alert-light border small py-2 mb-2">
                    <strong>Status:</strong> {{ $claim->riskAssessment->is_actual_pending ? 'PENDING AKTUAL' : 'Prediksi AI (Belum tentu pending)' }}<br>
                    <strong>Verifikasi:</strong> <span class="text-danger fw-semibold">{{ $claim->riskAssessment->verification_label }}</span>
                </div>
                <div class="small fw-semibold mb-1">Faktor Risiko:</div>
                <ul class="small ps-3 mb-2">
                    @foreach(($claim->riskAssessment->risk_factors ?? []) as $f)
                        <li>{{ $f }}</li>
                    @endforeach
                </ul>
                <div class="small fw-semibold mb-1">Dokumen Wajib Diperiksa:</div>
                <div class="d-flex flex-wrap gap-1">
                    @foreach(($claim->riskAssessment->required_documents ?? []) as $doc)
                        <span class="badge bg-info-subtle text-info-emphasis">{{ $doc }}</span>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold border-bottom pb-2 mb-3">Analisis Finansial &amp; Untung/Rugi</h6>
            @php $tariffGap = (float) $claim->tarif_inacbg - (float) $claim->tarif_rs; @endphp
            @if($claim->financialAnalysis)
                @php $fin = $claim->financialAnalysis; @endphp
                <table class="table table-sm table-borderless small mb-2">
                    <tr><td class="text-muted">Tarif INA-CBG / Klaim</td><td class="text-end fw-bold">Rp {{ number_format($claim->tarif_inacbg, 0, ',', '.') }}</td></tr>
                    <tr><td class="text-muted">Billing Tarif RS</td><td class="text-end">Rp {{ number_format($claim->tarif_rs, 0, ',', '.') }}</td></tr>
                    <tr>
                        <td class="text-muted">Selisih (Untung / Rugi)</td>
                        <td class="text-end fw-bold {{ $tariffGap >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $tariffGap >= 0 ? '+' : '-' }}Rp {{ number_format(abs($tariffGap), 0, ',', '.') }}
                            <span class="badge {{ $tariffGap >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ $tariffGap >= 0 ? 'UNTUNG' : 'RUGI' }}</span>
                        </td>
                    </tr>
                    <tr><td class="text-muted">Potensi Kehilangan</td><td class="text-end text-danger fw-semibold">Rp {{ number_format($fin->potential_revenue_loss, 0, ',', '.') }}</td></tr>
                    <tr><td class="text-muted">Skenario Konservatif</td><td class="text-end text-success">Rp {{ number_format($fin->conservative_optimization, 0, ',', '.') }}</td></tr>
                    <tr><td class="text-muted">Skenario Moderat</td><td class="text-end text-success fw-semibold">Rp {{ number_format($fin->moderate_optimization, 0, ',', '.') }}</td></tr>
                    <tr><td class="text-muted">Potensi Setelah Verifikasi</td><td class="text-end text-primary fw-bold">Rp {{ number_format($fin->potential_after_verification, 0, ',', '.') }}</td></tr>
                </table>
                <div class="small bg-light p-2 rounded border">
                    <strong>Jenis Review:</strong> {{ $fin->recommended_review_type }}<br>
                    <span class="text-muted">{{ $fin->basis_notes }}</span>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Coding & Grouping -->
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-2">Diagnosis (ICD-10) & Prosedur (ICD-9-CM)</h6>
            <div class="small fw-semibold text-muted mb-1">Diagnosis:</div>
            <ul class="list-group list-group-flush small mb-3">
                @foreach($claim->diagnoses as $d)
                    <li class="list-group-item px-0 d-flex justify-content-between">
                        <span><strong>{{ $d->icd10_code }}</strong> — {{ $d->description ?: 'Kode terdeteksi dari TXT' }}</span>
                        <span class="badge bg-{{ $d->is_primary ? 'primary' : 'secondary' }}">{{ strtoupper($d->diagnosis_type) }}</span>
                    </li>
                @endforeach
            </ul>
            <div class="small fw-semibold text-muted mb-1">Prosedur Medis:</div>
            <ul class="list-group list-group-flush small mb-0">
                @forelse($claim->procedures as $p)
                    <li class="list-group-item px-0"><strong>{{ $p->icd9cm_code }}</strong> — {{ $p->description ?: 'Prosedur dari TXT' }}</li>
                @empty
                    <li class="list-group-item px-0 text-muted">Tidak ada kode prosedur ICD-9-CM pada TXT.</li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-2">Grouping INA-CBG & Referensi Tarif</h6>
            @if($claim->grouping)
                <table class="table table-sm small mb-0">
                    <tr><td class="text-muted">CMG</td><td>{{ $claim->grouping->cmg_code }} — {{ $claim->grouping->cmg_desc }}</td></tr>
                    <tr><td class="text-muted">Kode INA-CBG Saat Ini</td><td class="fw-bold">{{ $claim->grouping->inacbg_code ?: 'UNGROUPED' }} (Severity {{ $claim->grouping->severity_level }})</td></tr>
                    <tr><td class="text-muted">Status Grouping</td><td><span class="badge bg-{{ $claim->grouping->grouping_match_status === 'match' ? 'success' : 'warning text-dark' }}">{{ strtoupper($claim->grouping->grouping_match_status) }}</span></td></tr>
                    @if($claim->grouping->suggested_inacbg_code)
                        <tr><td class="text-muted">Saran Review Grouping</td><td class="fw-bold text-primary">{{ $claim->grouping->suggested_inacbg_code }} (Severity {{ $claim->grouping->suggested_severity_level }})</td></tr>
                    @endif
                    <tr><td class="text-muted">Catatan Grouper</td><td>{{ $claim->grouping->grouper_notes ?: '-' }}</td></tr>
                </table>
            @endif
        </div>
    </div>
</div>

<!-- Recommendations -->
<div class="card card-exec p-4">
    <h6 class="fw-bold mb-3"><i class="bi bi-list-check text-primary me-2"></i>Temuan & Rekomendasi AI per SEP ({{ $claim->recommendations->count() }})</h6>
    <div class="table-responsive">
        <table class="table table-hover align-middle small">
            <thead class="table-light">
                <tr>
                    <th>Jenis Masalah</th>
                    <th>Alasan Temuan & Data Sumber</th>
                    <th>Bukti Diperiksa & Rekomendasi</th>
                    <th class="text-end">Dampak Finansial</th>
                    <th>Confidence</th>
                    <th>Tindak Lanjut</th>
                </tr>
            </thead>
            <tbody>
                @forelse($claim->recommendations as $rec)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ strtoupper(str_replace('_', ' ', $rec->issue_type)) }}</div>
                            <small class="text-muted">Unit: {{ $rec->assigned_unit }}</small>
                        </td>
                        <td>
                            <div>{{ $rec->finding_reason }}</div>
                            <code class="d-block mt-1 text-muted" style="font-size:0.74rem;">{{ json_encode($rec->source_data) }}</code>
                        </td>
                        <td>
                            <div><strong>Periksa:</strong> {{ $rec->evidence_to_check }}</div>
                            <div class="text-primary mt-1"><strong>Saran:</strong> {{ $rec->recommendation }}</div>
                        </td>
                        <td class="text-end fw-semibold">
                            {{ $rec->financial_impact ? 'Rp '.number_format($rec->financial_impact, 0, ',', '.') : 'Non-nominal / Audit' }}
                        </td>
                        <td><span class="badge bg-info-subtle text-info-emphasis">{{ $rec->confidence_level }}%</span></td>
                        <td style="min-width:170px;">
                            @if(auth()->user()->hasRole(['admin', 'casemix', 'coder', 'verifikator']))
                                <form method="POST" action="{{ route('analysis.recommendation.status', $rec) }}" class="d-flex gap-1">
                                    @csrf @method('PATCH')
                                    <select name="followup_status" class="form-select form-select-sm" onchange="this.form.submit()">
                                        @foreach(['open' => 'Open', 'in_review' => 'Sedang Review', 'doctor_clarification' => 'Klarifikasi DPJP', 'coder_updated' => 'Re-coding Selesai', 'resolved' => 'Selesai', 'dismissed' => 'Diabaikan'] as $k => $lbl)
                                            <option value="{{ $k }}" {{ $rec->followup_status === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            @else
                                <span class="badge bg-secondary">{{ $rec->followup_status }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada temuan anomali mayor pada SEP ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Rincian Komponen Billing RS, iDRG, Status Lintas Modul & Raw TXT -->
@php
    $bgNonZero = array_filter($txtContext['billing_group'] ?? [], fn ($v) => (float) $v > 0);
    $idrg = $txtContext['idrg'] ?? [];
    $selisih = $txtContext['selisih_biaya'] ?? [];
    $rawRecord = $txtContext['raw_record'] ?? [];
@endphp

<div class="row g-3 mt-3">
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-receipt-cutoff text-primary me-2"></i>Rincian Komponen Tarif Billing RS (Dari Data TXT / C2)</h6>
            @if(! empty($bgNonZero))
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle small mb-0">
                        <thead class="table-light">
                            <tr><th>Komponen Biaya RS</th><th class="text-end">Nominal (Rp)</th></tr>
                        </thead>
                        <tbody>
                            @foreach($bgNonZero as $key => $amt)
                                <tr>
                                    <td>{{ $billingLabels[$key] ?? strtoupper(str_replace('_', ' ', $key)) }}</td>
                                    <td class="text-end fw-semibold">Rp {{ number_format((float) $amt, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th>Total Komponen / Tarif RS</th>
                                <th class="text-end text-primary">Rp {{ number_format((float) $claim->tarif_rs, 0, ',', '.') }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @else
                <div class="text-muted small">Rincian per komponen billing (C2/kolom tarif komponen) tidak tercantum atau bernilai 0 pada baris TXT ini. Total Tarif RS: <strong>Rp {{ number_format((float) $claim->tarif_rs, 0, ',', '.') }}</strong>.</div>
            @endif
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-diagram-3 text-info me-2"></i>Keterhubungan Modul &amp; Informasi iDRG E-Klaim</h6>
            <div class="mb-3">
                <div class="small fw-semibold text-muted mb-1">Status Lintas Modul untuk SEP Ini:</div>
                <div class="d-flex flex-wrap gap-2">
                    @if($claim->purification)
                        <a href="{{ route('purification.index', ['search' => $claim->no_sep]) }}" class="badge text-decoration-none {{ $claim->purification->purification_status === 'BERSIH' ? 'bg-success' : 'bg-warning text-dark' }}">
                            Purifikasi: {{ $claim->purification->purification_status }} ({{ $claim->purification->cleanliness_score }}/100)
                        </a>
                    @endif
                    @if($claim->fragmentationVisit)
                        <a href="{{ route('fragmentation.show', $claim->fragmentationVisit->episode_id) }}" class="badge text-decoration-none bg-{{ $claim->fragmentationVisit->status_color === 'red' ? 'danger' : ($claim->fragmentationVisit->status_color === 'yellow' ? 'warning text-dark' : 'success') }}">
                            Fragmentasi BPJS: {{ strtoupper($claim->fragmentationVisit->status_color) }} (Selisih {{ $claim->fragmentationVisit->days_from_previous ?? '-' }} hr)
                        </a>
                    @endif
                    @if(($txtContext['kantong_darah'] ?? 0) > 0)
                        <span class="badge bg-danger-subtle text-danger">Kantong Darah: {{ $txtContext['kantong_darah'] }} bag</span>
                    @endif
                </div>
            </div>

            @if(! empty($idrg))
                <table class="table table-sm small mb-0">
                    <tr><td class="text-muted">MDC iDRG</td><td>{{ $idrg['mdc_number'] ?? '-' }} — {{ $idrg['mdc_description'] ?? '-' }}</td></tr>
                    <tr><td class="text-muted">Kode &amp; Deskripsi DRG</td><td><strong>{{ $idrg['drg_code'] ?? '-' }}</strong> — {{ $idrg['drg_description'] ?? '-' }}</td></tr>
                    <tr><td class="text-muted">Cost Weight / NBR</td><td>CW: {{ $idrg['total_cost_weight'] ?? ($idrg['cost_weight'] ?? '-') }} | Tarif iDRG: <strong>Rp {{ number_format((float) ($idrg['total_tarif'] ?? 0), 0, ',', '.') }}</strong></td></tr>
                    @if(! empty($selisih['naik_kelas']) || (float) ($selisih['nilai'] ?? 0) > 0)
                        <tr><td class="text-muted">Naik Kelas / Selisih</td><td>{{ $selisih['naik_kelas'] ?? '-' }} (Rp {{ number_format((float) ($selisih['nilai'] ?? 0), 0, ',', '.') }})</td></tr>
                    @endif
                </table>
            @else
                <div class="text-muted small">Informasi blok iDRG C2 tidak tersedia pada format TXT ini.</div>
            @endif
        </div>
    </div>
</div>

@if(! empty($rawRecord))
<div class="card card-exec p-4 mt-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0"><i class="bi bi-file-earmark-code text-secondary me-2"></i>Data Mentah Lengkap Baris TXT Asli ({{ count($rawRecord) }} Kolom)</h6>
        <small class="text-muted">Sesuai persis dengan isi file TXT yang diupload</small>
    </div>
    <div class="table-responsive" style="max-height:360px; overflow-y:auto;">
        <table class="table table-sm table-bordered table-hover align-middle small mb-0">
            <thead class="table-light">
                <tr><th style="width:260px;">Nama Kolom TXT</th><th>Nilai Asli di File TXT</th></tr>
            </thead>
            <tbody>
                @foreach($rawRecord as $colName => $colVal)
                    @if($colVal !== null && $colVal !== '' && $colVal !== '-' && $colVal !== 'None')
                        <tr>
                            <td class="fw-semibold font-monospace">{{ $colName }}</td>
                            <td class="text-break">{{ is_array($colVal) ? json_encode($colVal, JSON_UNESCAPED_UNICODE) : $colVal }}</td>
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
