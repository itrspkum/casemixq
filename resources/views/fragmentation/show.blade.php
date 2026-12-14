@extends('layouts.app')

@section('title', 'Detail Riwayat Kunjungan & Fragmentasi')
@section('page-title', 'Detail Pasien & Timeline Kunjungan Rawat Jalan')
@section('page-subtitle', 'Episode ' . $episode->episode_code . ' — ' . $episode->detection_label)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <a href="{{ route('fragmentation.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar Fragmentasi
    </a>
    <div class="d-flex gap-2 align-items-center">
        @php
            switch ($episode->severity_status) {
                case 'red':
                    $sevBadge = 'bg-danger';
                    break;
                case 'yellow':
                    $sevBadge = 'bg-warning text-dark';
                    break;
                default:
                    $sevBadge = 'bg-success';
                    break;
            }
        @endphp
        <span class="badge {{ $sevBadge }} fs-6">{{ $episode->detection_label }}</span>
        <span class="badge bg-dark fs-6">{{ $episode->verification_status_label }}</span>
    </div>
</div>

{{-- 8. Identitas Pasien & Ringkasan Episode --}}
<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card card-exec p-4 h-100">
            <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="bi bi-person-vcard text-primary me-2"></i>Identitas Pasien & Fasilitas Kesehatan</h6>
            <table class="table table-sm table-borderless small mb-0">
                <tr><td class="text-muted" style="width:42%;">Nama Pasien</td><td class="fw-bold">{{ $episode->patient_name_encrypted ?: ($episode->patient_name_masked ?: '-') }}</td></tr>
                <tr><td class="text-muted">Nomor BPJS</td><td class="fw-semibold">{{ $episode->no_peserta_encrypted ?: ($episode->no_peserta_masked ?: '-') }} <small class="text-muted">({{ $episode->no_peserta_masked ?: '-' }})</small></td></tr>
                <tr><td class="text-muted">Nomor RM</td><td class="fw-semibold">{{ $episode->patient_mrn_masked ?: '-' }}</td></tr>
                @if($episode->patient_nik_masked)
                <tr><td class="text-muted">NIK</td><td>{{ $episode->patient_nik_masked }}</td></tr>
                @endif
                <tr><td class="text-muted">Rumah Sakit</td><td class="fw-semibold">{{ $episode->hospital_name ?: ($episode->hospital_code ?: 'Tidak Tersedia') }} <small class="text-muted">({{ $episode->hospital_code ?: '-' }})</small></td></tr>
                <tr><td class="text-muted">Diagnosis Utama Fokus</td><td><span class="badge bg-dark">{{ $episode->primary_icd10 ?: '-' }}</span> {{ $episode->primary_icd10_desc ?: '' }}</td></tr>
                <tr><td class="text-muted">Rentang Kunjungan</td><td>{{ optional($episode->first_visit_date)->format('d/m/Y') ?? '-' }} s/d {{ optional($episode->last_visit_date)->format('d/m/Y') ?? '-' }} ({{ $episode->visit_count }} kunjungan)</td></tr>
                <tr><td class="text-muted">Selisih Hari Antarkunjungan</td><td class="fw-bold text-danger">{{ $episode->min_gap_days !== null ? $episode->min_gap_days . ' hari' . ($episode->max_gap_days !== $episode->min_gap_days ? ' s/d ' . $episode->max_gap_days . ' hari' : '') : '-' }}</td></tr>
            </table>
        </div>
    </div>

    {{-- 9. Fitur AI Analisis Fragmentasi --}}
    <div class="col-lg-7">
        <div class="card card-exec p-4 h-100">
            <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-robot text-teal me-2"></i>AI Analisis Fragmentasi BPJS</h6>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-info-subtle text-info-emphasis">Engine: {{ $episode->ai_analysis['provider'] ?? 'clinical_rule_engine' }}</span>
                    @if(auth()->user()->hasRole(['admin', 'casemix', 'coder', 'verifikator']))
                    <form method="POST" action="{{ route('fragmentation.ai', $episode) }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-clockwise me-1"></i>Analisis Ulang</button>
                    </form>
                    @endif
                </div>
            </div>

            @php $ai = $episode->ai_analysis ?? []; @endphp
            <div class="mb-3">
                <div class="small fw-bold text-primary text-uppercase">TEMUAN SISTEM:</div>
                <p class="small mb-2">{{ $ai['temuan_sistem'] ?? '-' }}</p>

                <div class="small fw-bold text-danger text-uppercase">ANALISIS RISIKO:</div>
                <p class="small mb-2">{{ $ai['analisis_risiko'] ?? '-' }}</p>

                <div class="small fw-bold text-success text-uppercase">REKOMENDASI:</div>
                <ol class="small ps-3 mb-2">
                    @foreach(($ai['rekomendasi'] ?? []) as $rec)
                        <li>{{ $rec }}</li>
                    @endforeach
                </ol>
            </div>

            @if(!empty($ai['llm_narrative']))
                <div class="alert alert-light border small mb-2">
                    <strong>Catatan Tambahan AI Lokal:</strong><br>
                    {!! nl2br(e($ai['llm_narrative'])) !!}
                </div>
            @endif

            {{-- Ketentuan & Pengecualian BPJS --}}
            <div class="bg-light border rounded-3 p-2 small">
                <div class="fw-bold mb-1"><i class="bi bi-journal-check me-1"></i>Pemeriksaan Ketentuan & Pengecualian BPJS:</div>
                <ul class="mb-0 ps-3">
                    @foreach(($episode->bpjs_context['exceptions'] ?? []) as $exc)
                        <li class="text-warning-emphasis">{{ $exc }}</li>
                    @endforeach
                    @foreach(($episode->bpjs_context['regulations'] ?? []) as $reg)
                        <li class="text-muted">{{ $reg }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>

{{-- 8. Timeline Riwayat Kunjungan Rawat Jalan --}}
<div class="card card-exec p-4 mb-4">
    <h6 class="fw-bold border-bottom pb-2 mb-3">
        <i class="bi bi-clock-history text-primary me-2"></i>Timeline Seluruh Riwayat Kunjungan Rawat Jalan Pasien ({{ $allPatientVisits->count() }} Kunjungan)
    </h6>

    <div class="position-relative ps-4 border-start border-2 border-primary-subtle">
        @foreach($allPatientVisits as $index => $v)
            @php
                switch ($v->status_color) {
                    case 'red':
                        $dotBg = 'bg-danger';
                        break;
                    case 'yellow':
                        $dotBg = 'bg-warning';
                        break;
                    default:
                        $dotBg = 'bg-success';
                        break;
                }
                switch ($v->status_color) {
                    case 'red':
                        $cardBorder = 'border-danger';
                        break;
                    case 'yellow':
                        $cardBorder = 'border-warning';
                        break;
                    default:
                        $cardBorder = 'border-success';
                        break;
                }
            @endphp
            <div class="position-relative mb-3 pb-2">
                <span class="position-absolute translate-middle rounded-circle {{ $dotBg }}" style="width:14px;height:14px;left:-1.55rem;top:1.1rem;"></span>
                <div class="card border {{ $cardBorder }} shadow-sm p-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div>
                            <span class="badge bg-dark me-1">Kunjungan #{{ $index + 1 }}</span>
                            <span class="fw-bold text-primary">{{ optional($v->service_date)->format('d F Y') ?? 'Tanggal Tidak Tersedia' }}</span>
                            <span class="text-muted small ms-2">SEP: <strong>{{ $v->no_sep }}</strong></span>
                            @if($v->episode_id === $episode->id)
                                <span class="badge bg-info-subtle text-info-emphasis ms-1">Episode Ini</span>
                            @endif
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            @if($v->days_since_previous !== null)
                                <span class="badge {{ $v->days_since_previous <= 7 ? 'bg-danger' : 'bg-success' }}">
                                    Selisih: {{ $v->days_since_previous }} hari dari SEP {{ $v->previous_no_sep }}
                                </span>
                            @else
                                <span class="badge bg-secondary">Kunjungan Awal</span>
                            @endif
                            <span class="badge {{ $dotBg }} {{ $v->status_color === 'yellow' ? 'text-dark' : '' }}">
                                {{ strtoupper($v->status_color) }}
                            </span>
                        </div>
                    </div>

                    <div class="row g-2 small">
                        <div class="col-md-3">
                            <span class="text-muted">Poli:</span> <strong>{{ $v->poli_name ?: '-' }}</strong><br>
                            <span class="text-muted">Dokter (DPJP):</span> <strong>{{ $v->dpjp_name ?: '-' }}</strong>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted">Diagnosis Utama:</span>
                            <span class="badge bg-dark-subtle text-dark">{{ $v->primary_icd10 ?: 'KOSONG' }}</span>
                            <span class="text-muted">{{ $v->primary_icd10_desc ?: '' }}</span><br>
                            <span class="text-muted">Diagnosis Sekunder:</span>
                            {{ !empty($v->secondary_icd10_list) ? implode(', ', $v->secondary_icd10_list) : '-' }}
                        </div>
                        <div class="col-md-3">
                            <span class="text-muted">Status Klaim:</span> <span class="badge bg-secondary">{{ strtoupper($v->claim_status ?? 'submitted') }}</span><br>
                            <span class="text-muted">Nilai Klaim:</span> <strong>Rp {{ number_format($v->claim_value, 0, ',', '.') }}</strong>
                        </div>
                        <div class="col-md-2 text-md-end">
                            @if($v->claim_id)
                                <a href="{{ route('analysis.show', $v->claim_id) }}" class="btn btn-outline-secondary btn-sm">Detail Klaim</a>
                            @endif
                        </div>
                    </div>
                    @if($v->detection_reason)
                        <div class="small text-muted mt-2 pt-2 border-top">
                            <i class="bi bi-info-circle me-1"></i>{{ $v->detection_reason }}
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- 11. Fitur Tindak Lanjut Verifikasi & Riwayat Perubahan Status --}}
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card card-exec p-4 h-100">
            <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="bi bi-clipboard-check text-success me-2"></i>Tindak Lanjut Verifikasi Petugas Casemix</h6>
            <div class="alert alert-light border small py-2 mb-3">
                <i class="bi bi-shield-lock text-primary me-1"></i>
                Prinsip Kepatuhan: Sistem tidak menyediakan fitur otomatis untuk memecah, menggabungkan, mengubah diagnosis, atau menghapus klaim untuk menghindari deteksi.
            </div>

            @if(auth()->user()->hasRole(['admin', 'casemix', 'coder', 'verifikator']))
            <form method="POST" action="{{ route('fragmentation.followup', $episode) }}" enctype="multipart/form-data">
                @csrf
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Status Verifikasi</label>
                        <select name="verification_status" class="form-select form-select-sm" required>
                            @foreach($verificationStatuses as $key => $label)
                                <option value="{{ $key }}" {{ $episode->verification_status === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nama Petugas</label>
                        <input type="text" name="officer_name" value="{{ old('officer_name', $episode->verifier_name ?: auth()->user()->name) }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tanggal Pemeriksaan</label>
                        <input type="datetime-local" name="verified_at" value="{{ old('verified_at', ($episode->verified_at ?? now())->format('Y-m-d\TH:i')) }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Hasil Verifikasi</label>
                        <input type="text" name="verification_result" value="{{ old('verification_result', $episode->verification_result) }}" class="form-control form-control-sm" placeholder="Contoh: Sesuai Indikasi Medis / Perlu Konfirmasi DPJP">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Catatan Verifikator</label>
                        <textarea name="verifier_notes" rows="3" class="form-control form-control-sm" placeholder="Tuliskan bukti resume medis, klarifikasi DPJP, atau dasar verifikasi BPJS...">{{ old('verifier_notes', $episode->verifier_notes) }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Dokumen Pendukung (Resume Medis / Surat Kontrol / PDF / Gambar)</label>
                        <input type="file" name="supporting_document" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.txt">
                    </div>
                    <div class="col-12 mt-2">
                        <button type="submit" class="btn btn-success btn-sm w-100 fw-semibold">
                            <i class="bi bi-save me-1"></i>Simpan Hasil Verifikasi & Catat Audit Log
                        </button>
                    </div>
                </div>
            </form>
            @else
                <p class="small text-muted">Akun Anda memiliki akses baca (read-only) untuk tindak lanjut verifikasi.</p>
            @endif

            @if(!empty($episode->supporting_documents))
                <div class="mt-3 pt-3 border-top">
                    <div class="small fw-bold mb-2">Dokumen Pendukung Terlampir:</div>
                    <ul class="list-group list-group-flush small">
                        @foreach($episode->supporting_documents as $docIdx => $doc)
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-paperclip me-1"></i>{{ $doc['name'] }} <small class="text-muted">({{ $doc['uploaded_by'] ?? '-' }}, {{ $doc['uploaded_at'] ?? '-' }})</small></span>
                                <a href="{{ route('fragmentation.document.download', [$episode, $docIdx]) }}" class="btn btn-outline-primary btn-sm">Unduh</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-exec p-4 h-100">
            <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="bi bi-list-check text-info me-2"></i>Riwayat Perubahan Status Verifikasi</h6>
            @if($episode->statusLogs->isEmpty())
                <p class="small text-muted">Belum ada perubahan status verifikasi yang dicatat oleh petugas.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm small align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Waktu</th>
                                <th>Petugas</th>
                                <th>Perubahan Status</th>
                                <th>Hasil & Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($episode->statusLogs as $log)
                                <tr>
                                    <td>{{ $log->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="fw-semibold">{{ $log->officer_name }}</td>
                                    <td>
                                        <span class="badge bg-secondary">{{ $verificationStatuses[$log->old_status] ?? $log->old_status }}</span>
                                        <i class="bi bi-arrow-right mx-1"></i>
                                        <span class="badge bg-primary">{{ $verificationStatuses[$log->new_status] ?? $log->new_status }}</span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $log->verification_result ?: '-' }}</div>
                                        <div class="text-muted">{{ $log->notes ?: '-' }}</div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
