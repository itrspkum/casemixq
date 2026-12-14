@extends('layouts.app')

@section('title', 'SEP Terbit di Hari Libur')
@section('page-title', 'Purifikasi — Deteksi SEP Terbit di Hari Libur')
@section('page-subtitle', 'Audit penerbitan SEP pada hari Minggu, Hari Libur Nasional, dan hari libur khusus rumah sakit sebelum pengajuan klaim')

@section('content')
{{-- KPI SEP Hari Libur --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-danger">
            <div class="text-muted small fw-semibold">Total SEP Terbit Hari Libur</div>
            <div class="fs-3 fw-bold mt-1 text-danger">{{ number_format($holidayKpis['totalHolidaySeps']) }}</div>
            <small class="text-muted">Minggu / Libur Nasional / Libur RS</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-danger">
            <div class="text-muted small fw-semibold">SEP Rawat Jalan Hari Libur</div>
            <div class="fs-3 fw-bold mt-1 text-danger">{{ number_format($holidayKpis['rjHolidayCount']) }}</div>
            <small class="text-muted">Perlu cek poli reguler vs IGD</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-warning">
            <div class="text-muted small fw-semibold">SEP Rawat Inap Hari Libur</div>
            <div class="fs-3 fw-bold mt-1 text-warning-emphasis">{{ number_format($holidayKpis['riHolidayCount']) }}</div>
            <small class="text-muted">Pastikan bukti triase IGD / Cito</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-success">
            <div class="text-muted small fw-semibold">Sudah Verifikasi Siap Aju</div>
            <div class="fs-3 fw-bold mt-1 text-success">{{ number_format($holidayKpis['verifiedReadyCount']) }}</div>
            <small class="text-muted">Berkas pendukung terkonfirmasi</small>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        {{-- Filter SEP Hari Libur --}}
        <div class="card card-exec p-3 mb-3">
            <form method="GET" action="{{ route('purification.holidays') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Jenis Hari Libur</label>
                    <select name="holiday_type" class="form-select form-select-sm">
                        <option value="">Semua Hari Libur</option>
                        <option value="hari_libur_nasional" {{ request('holiday_type') === 'hari_libur_nasional' ? 'selected' : '' }}>Libur Nasional</option>
                        <option value="minggu" {{ request('holiday_type') === 'minggu' ? 'selected' : '' }}>Hari Minggu</option>
                        <option value="sabtu" {{ request('holiday_type') === 'sabtu' ? 'selected' : '' }}>Hari Sabtu</option>
                        <option value="hari_libur_khusus_rs" {{ request('holiday_type') === 'hari_libur_khusus_rs' ? 'selected' : '' }}>Libur Khusus RS</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Layanan</label>
                    <select name="jenis_pelayanan" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        <option value="RJ" {{ request('jenis_pelayanan') === 'RJ' ? 'selected' : '' }}>Rawat Jalan</option>
                        <option value="RI" {{ request('jenis_pelayanan') === 'RI' ? 'selected' : '' }}>Rawat Inap</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Status Tindak Lanjut</label>
                    <select name="followup_status" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        @foreach($followupStatuses as $k => $lbl)
                            <option value="{{ $k }}" {{ request('followup_status') === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Cari SEP / Poli</label>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="SEP, Poli...">
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
                    <a href="{{ route('purification.holidays') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>

        {{-- Tabel SEP Terbit Hari Libur --}}
        <div class="card card-exec p-3">
            <h6 class="fw-bold mb-3"><i class="bi bi-calendar-event text-danger me-2"></i>Daftar SEP yang Terbit di Hari Libur</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>No. SEP</th>
                            <th>Tanggal Terbit &amp; Hari Libur</th>
                            <th>Layanan, Poli &amp; DPJP</th>
                            <th>Rekomendasi Purifikasi</th>
                            <th>Tindak Lanjut</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($holidaySeps as $item)
                            <tr>
                                <td>
                                    <a href="{{ route('analysis.show', $item->claim_id) }}" class="fw-bold text-decoration-none">{{ $item->no_sep }}</a>
                                    <div class="text-muted" style="font-size:0.75rem;">ICD-10: {{ optional($item->claim)->primary_icd10 ?: '-' }}</div>
                                </td>
                                <td>
                                    <div class="fw-bold text-danger">{{ optional($item->sep_issue_date)->format('d/m/Y') ?? '-' }}</div>
                                    <span class="badge bg-danger-subtle text-danger">{{ $item->holiday_name ?: $item->holiday_type }}</span>
                                </td>
                                <td>
                                    <span class="badge bg-{{ optional($item->claim)->jenis_pelayanan === 'RI' ? 'primary' : 'info' }}">{{ optional($item->claim)->jenis_pelayanan ?: '-' }}</span>
                                    <div class="fw-semibold">{{ optional($item->claim)->poli_name ?: '-' }}</div>
                                    <small class="text-muted">{{ optional($item->claim)->dpjp_name ?: '-' }}</small>
                                </td>
                                <td style="max-width:260px;">
                                    @foreach(($item->recommendations ?? []) as $rec)
                                        <div class="text-muted mb-1"><i class="bi bi-check2 text-primary me-1"></i>{{ $rec }}</div>
                                    @endforeach
                                </td>
                                <td style="min-width:190px;">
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
                                            <input type="text" name="verifier_notes" value="{{ $item->verifier_notes }}" class="form-control" placeholder="Bukti IGD / catatan...">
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
                                <td colspan="5" class="text-center text-muted py-4">
                                    Tidak ditemukan SEP yang terbit di hari libur pada data aktif.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">
                {{ $holidaySeps->links() }}
            </div>
        </div>
    </div>

    {{-- Panel Pengelolaan Kalender Hari Libur --}}
    <div class="col-lg-4">
        <div class="card card-exec p-3 mb-3">
            <h6 class="fw-bold mb-2"><i class="bi bi-sliders text-primary me-2"></i>Aturan Akhir Pekan</h6>
            @if(auth()->user()->hasRole(['admin', 'casemix', 'coder', 'verifikator']))
            <form method="POST" action="{{ route('purification.holidays.saturday') }}">
                @csrf
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="saturday_holiday" value="1" id="satToggle" {{ $saturdayIsHoliday ? 'checked' : '' }}>
                    <label class="form-check-label small" for="satToggle">
                        Anggap <strong>Hari Sabtu</strong> sebagai hari libur layanan poliklinik
                    </label>
                </div>
                <button type="submit" class="btn btn-outline-primary btn-sm w-100">Simpan &amp; Evaluasi Ulang</button>
            </form>
            @else
                <div class="small text-muted">Status Hari Sabtu: <strong>{{ $saturdayIsHoliday ? 'Hari Libur Poli' : 'Hari Kerja' }}</strong></div>
            @endif
        </div>

        <div class="card card-exec p-3">
            <h6 class="fw-bold mb-3"><i class="bi bi-calendar-plus text-success me-2"></i>Kalender Hari Libur Nasional &amp; RS</h6>
            @if(auth()->user()->hasRole(['admin', 'casemix', 'coder', 'verifikator']))
            <form method="POST" action="{{ route('purification.holidays.store') }}" class="row g-2 mb-3 pb-3 border-bottom">
                @csrf
                <div class="col-12">
                    <label class="form-label small fw-semibold mb-1">Tanggal Libur</label>
                    <input type="date" name="holiday_date" class="form-control form-control-sm" required>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold mb-1">Nama Hari Libur / Cuti</label>
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="Contoh: Cuti Bersama / Libur Daerah" required>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold mb-1">Kategori</label>
                    <select name="category" class="form-select form-select-sm">
                        <option value="nasional">Hari Libur Nasional</option>
                        <option value="cuti_bersama">Cuti Bersama</option>
                        <option value="khusus_rs">Libur Khusus Rumah Sakit</option>
                    </select>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-success btn-sm w-100"><i class="bi bi-plus-circle me-1"></i>Tambah Tanggal Libur</button>
                </div>
            </form>
            @endif

            <div style="max-height:360px; overflow-y:auto;">
                <table class="table table-sm small mb-0">
                    <thead class="table-light">
                        <tr><th>Tanggal</th><th>Keterangan</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach($holidays as $h)
                            <tr>
                                <td class="text-nowrap fw-semibold">{{ $h->holiday_date->format('d/m/Y') }}</td>
                                <td>
                                    <div>{{ $h->name }}</div>
                                    <span class="badge bg-light text-muted border">{{ $h->category }}</span>
                                </td>
                                <td class="text-end">
                                    @if(auth()->user()->hasRole(['admin', 'casemix', 'coder', 'verifikator']))
                                    <form method="POST" action="{{ route('purification.holidays.destroy', $h) }}" onsubmit="return confirm('Hapus tanggal libur ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-link text-danger p-0 btn-sm"><i class="bi bi-trash"></i></button>
                                    </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
