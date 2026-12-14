@extends('layouts.app')

@section('title', 'Analisis Untung/Rugi & Revenue')
@section('page-title', 'Analisis Untung/Rugi Klaim & Revenue Optimization')
@section('page-subtitle', 'Evaluasi selisih Tarif INA-CBG vs Tarif RS per Dokter DPJP (Untung / Rugi) dan skenario optimalisasi legal')

@section('content')
{{-- Filter per Dokter DPJP & Status Untung/Rugi --}}
<div class="card card-exec p-3 mb-4">
    <h6 class="fw-bold mb-3"><i class="bi bi-funnel text-primary me-2"></i>Filter Dokter DPJP &amp; Status Untung / Rugi</h6>
    <form method="GET" action="{{ route('revenue.index') }}" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Dokter (DPJP)</label>
            <select name="dpjp_name" class="form-select form-select-sm">
                <option value="">Semua Dokter DPJP</option>
                @foreach($dpjpOptions as $doc)
                    <option value="{{ $doc }}" {{ $selectedDpjp === $doc ? 'selected' : '' }}>{{ $doc }}</option>
                @endforeach
                @if($hasEmptyDpjp)
                    <option value="__EMPTY__" {{ $selectedDpjp === '__EMPTY__' ? 'selected' : '' }}>Tanpa Nama DPJP</option>
                @endif
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Status Untung / Rugi</label>
            <select name="profit_status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                <option value="untung" {{ $profitStatus === 'untung' ? 'selected' : '' }}>Untung (Surplus)</option>
                <option value="rugi" {{ $profitStatus === 'rugi' ? 'selected' : '' }}>Rugi (Defisit)</option>
                <option value="impas" {{ $profitStatus === 'impas' ? 'selected' : '' }}>Impas (0)</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Jenis Pelayanan</label>
            <select name="jenis_pelayanan" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="RI" {{ $jenisPelayanan === 'RI' ? 'selected' : '' }}>Rawat Inap (RI)</option>
                <option value="RJ" {{ $jenisPelayanan === 'RJ' ? 'selected' : '' }}>Rawat Jalan (RJ)</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Cari SEP / Poli / ICD-10</label>
            <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="SEP, Poli, ICD-10...">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-search me-1"></i>Filter</button>
            <a href="{{ route('revenue.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

{{-- Ringkasan Untung / Rugi Sesuai Filter --}}
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-{{ $totals['net_profit_loss'] >= 0 ? 'success' : 'danger' }}">
            <div class="small text-muted fw-semibold">Status Bersih ({{ $selectedDpjp !== '' ? ($selectedDpjp === '__EMPTY__' ? 'Tanpa DPJP' : $selectedDpjp) : 'Semua DPJP' }})</div>
            <div class="fs-5 fw-bold mt-1 {{ $totals['net_profit_loss'] >= 0 ? 'text-success' : 'text-danger' }}">
                {{ $totals['net_profit_loss'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($totals['net_profit_loss']), 0, ',', '.') }}
            </div>
            <div class="mt-1">
                @if($totals['net_profit_loss'] > 0)
                    <span class="badge bg-success">UNTUNG (INA-CBG &gt; Tarif RS)</span>
                @elseif($totals['net_profit_loss'] < 0)
                    <span class="badge bg-danger">RUGI (Tarif RS &gt; INA-CBG)</span>
                @else
                    <span class="badge bg-secondary">IMPAS</span>
                @endif
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card kpi-card p-3 h-100">
            <div class="small text-muted">Tarif INA-CBG vs Tarif RS</div>
            <div class="small fw-bold text-primary mt-1">INA-CBG: Rp {{ number_format($totals['total_tarif_inacbg'], 0, ',', '.') }}</div>
            <div class="small fw-bold text-dark">Tarif RS: Rp {{ number_format($totals['total_tarif_rs'], 0, ',', '.') }}</div>
            <small class="text-muted">{{ number_format($totals['total_claims']) }} SEP terfilter</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="small text-muted">Sebaran Klaim Untung vs Rugi</div>
            <div class="small fw-bold text-success mt-1">
                Untung: {{ number_format($totals['profit_count']) }} SEP (+Rp {{ number_format($totals['profit_amount'], 0, ',', '.') }})
            </div>
            <div class="small fw-bold text-danger">
                Rugi: {{ number_format($totals['loss_count']) }} SEP (-Rp {{ number_format(abs($totals['loss_amount']), 0, ',', '.') }})
            </div>
            <small class="text-muted">Impas: {{ number_format($totals['breakeven_count']) }} SEP</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-success">
            <div class="small text-muted">3 Skenario Optimalisasi Legal</div>
            <div class="small mt-1">Konservatif: <strong class="text-success">Rp {{ number_format($totals['conservative_optimization'], 0, ',', '.') }}</strong></div>
            <div class="small">Moderat: <strong class="text-primary">Rp {{ number_format($totals['moderate_optimization'], 0, ',', '.') }}</strong></div>
            <div class="small">Setelah Verifikasi: <strong class="text-dark">Rp {{ number_format($totals['potential_after_verification'], 0, ',', '.') }}</strong></div>
        </div>
    </div>
</div>

{{-- Rekap Untung/Rugi per Dokter DPJP --}}
<div class="card card-exec p-3 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h6 class="fw-bold mb-0"><i class="bi bi-person-badge text-primary me-2"></i>Rekapitulasi Untung / Rugi per Dokter (DPJP)</h6>
        <small class="text-muted">Klik dokter untuk memfilter rincian klaim DPJP tersebut</small>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th>Dokter DPJP</th>
                    <th class="text-center">Total SEP</th>
                    <th class="text-center">Klaim Untung</th>
                    <th class="text-center">Klaim Rugi</th>
                    <th class="text-end">Total Tarif INA-CBG</th>
                    <th class="text-end">Total Tarif RS</th>
                    <th class="text-end">Selisih Bersih</th>
                    <th class="text-center">Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($dpjpSummary as $row)
                    @php $net = (float) $row->net_diff; @endphp
                    <tr class="{{ $selectedDpjp === $row->dpjp_key ? 'table-primary' : '' }}">
                        <td class="fw-semibold">{{ $row->dpjp_label }}</td>
                        <td class="text-center">{{ number_format($row->total_claims) }}</td>
                        <td class="text-center"><span class="badge bg-success-subtle text-success">{{ number_format($row->profit_count) }}</span></td>
                        <td class="text-center"><span class="badge bg-danger-subtle text-danger">{{ number_format($row->loss_count) }}</span></td>
                        <td class="text-end">Rp {{ number_format($row->total_tarif_inacbg, 0, ',', '.') }}</td>
                        <td class="text-end">Rp {{ number_format($row->total_tarif_rs, 0, ',', '.') }}</td>
                        <td class="text-end fw-bold {{ $net > 0 ? 'text-success' : ($net < 0 ? 'text-danger' : 'text-secondary') }}">
                            {{ $net > 0 ? '+' : ($net < 0 ? '-' : '') }}Rp {{ number_format(abs($net), 0, ',', '.') }}
                        </td>
                        <td class="text-center">
                            @if($net > 0)
                                <span class="badge bg-success">UNTUNG</span>
                            @elseif($net < 0)
                                <span class="badge bg-danger">RUGI</span>
                            @else
                                <span class="badge bg-secondary">IMPAS</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('revenue.index', array_merge(request()->except('page'), ['dpjp_name' => $row->dpjp_key])) }}" class="btn btn-outline-primary btn-sm">
                                Pilih DPJP
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-3">Tidak ada data klaim sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Review Action Buckets & Methodology -->
<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3">Distribusi Rekomendasi Unit Review</h6>
            <div class="list-group list-group-flush small">
                @forelse($reviewBuckets as $b)
                    <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-check2-circle text-primary me-1"></i>{{ $b->recommended_review_type ?: 'Verifikasi Standar' }}</span>
                        <span class="fw-semibold">{{ $b->total }} klaim | Rp {{ number_format($b->potential, 0, ',', '.') }}</span>
                    </div>
                @empty
                    <div class="text-muted">Belum ada data.</div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-2">Dasar Metodologi Perhitungan Untung/Rugi &amp; Optimalisasi Legal</h6>
            <p class="small text-muted mb-2">
                Status <strong>Untung / Rugi</strong> dihitung dari selisih langsung <code>Tarif INA-CBG - Tarif RS</code>. Sistem <strong>tidak</strong> menganggap seluruh selisih rugi (Tarif RS &gt; INA-CBG) sebagai potensi pendapatan yang dapat diklaim; estimasi optimalisasi hanya dihitung dari:
            </p>
            <ul class="small text-muted mb-0">
                <li>Selisih tarif resmi PMK No. 3/2023 terhadap level severity/grouping yang terindikasi dari kode CC/MCC pada data TXT.</li>
                <li>Pemulihan klaim pending aktual setelah kelengkapan dokumen penunjang dipenuhi.</li>
                <li>Tiga tingkat realisasi: <strong>Konservatif</strong> (35%-50%), <strong>Moderat</strong> (65%-75%), dan <strong>Potensial Setelah Verifikasi</strong> (100% bila rekam medis mengonfirmasi).</li>
            </ul>
        </div>
    </div>
</div>

{{-- Daftar Rincian Klaim Untung / Rugi --}}
<div class="card card-exec p-3">
    <h6 class="fw-bold mb-3">Daftar Rincian Klaim (Status Untung / Rugi &amp; Optimalisasi)</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle small">
            <thead class="table-light">
                <tr>
                    <th>No. SEP</th>
                    <th>Dokter DPJP &amp; Poli</th>
                    <th>Layanan &amp; ICD-10</th>
                    <th class="text-end">Tarif INA-CBG</th>
                    <th class="text-end">Tarif RS</th>
                    <th class="text-end">Selisih (Untung/Rugi)</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Potensi Setelah Verifikasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($claims as $claim)
                    @php
                        $diff = (float) $claim->tarif_inacbg - (float) $claim->tarif_rs;
                        $fin = $claim->financialAnalysis;
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route('analysis.show', $claim) }}" class="fw-bold text-decoration-none">{{ $claim->no_sep }}</a>
                            <div class="text-muted" style="font-size:0.76rem;">{{ strtoupper($claim->claim_status) }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $claim->dpjp_name ?: 'Tanpa DPJP' }}</div>
                            <small class="text-muted">{{ $claim->poli_name ?: '-' }}</small>
                        </td>
                        <td>
                            <span class="badge bg-{{ $claim->jenis_pelayanan === 'RI' ? 'primary' : 'info' }}">{{ $claim->jenis_pelayanan ?: '-' }}</span>
                            <span class="badge bg-dark-subtle text-dark">{{ $claim->primary_icd10 ?: '-' }}</span>
                            <div class="text-muted" style="font-size:0.75rem;">{{ $claim->inacbg_code ?: 'UNGROUPED' }}</div>
                        </td>
                        <td class="text-end">Rp {{ number_format($claim->tarif_inacbg, 0, ',', '.') }}</td>
                        <td class="text-end">Rp {{ number_format($claim->tarif_rs, 0, ',', '.') }}</td>
                        <td class="text-end fw-bold {{ $diff > 0 ? 'text-success' : ($diff < 0 ? 'text-danger' : 'text-secondary') }}">
                            {{ $diff > 0 ? '+' : ($diff < 0 ? '-' : '') }}Rp {{ number_format(abs($diff), 0, ',', '.') }}
                        </td>
                        <td class="text-center">
                            @if($diff > 0)
                                <span class="badge bg-success">UNTUNG</span>
                            @elseif($diff < 0)
                                <span class="badge bg-danger">RUGI</span>
                            @else
                                <span class="badge bg-secondary">IMPAS</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="fw-bold text-primary">Rp {{ number_format(optional($fin)->potential_after_verification ?? 0, 0, ',', '.') }}</div>
                            <small class="text-muted">{{ optional($fin)->recommended_review_type ?? '-' }}</small>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada klaim yang sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">
        {{ $claims->links() }}
    </div>
</div>
@endsection
