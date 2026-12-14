<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <ul class="nav nav-pills flex-wrap gap-1">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('claim-recap.summary') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('claim-recap.summary', request()->only(['jenis_pelayanan', 'dpjp_name', 'search'])) }}">
                <i class="bi bi-pie-chart-fill me-1"></i>Ringkasan Data &amp; Tren Multi-Bulan
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('claim-recap.cmg') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('claim-recap.cmg', request()->only(['jenis_pelayanan', 'dpjp_name', 'search'])) }}">
                <i class="bi bi-people-fill me-1"></i>Pasien per Kasus CMG
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('claim-recap.submissions') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('claim-recap.submissions', request()->only(['jenis_pelayanan', 'dpjp_name', 'search'])) }}">
                <i class="bi bi-box2-heart me-1"></i>Rekap Pengajuan (Alkes, Ambulans, Darah, Obat)
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('claim-recap.explore') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('claim-recap.explore', request()->only(['jenis_pelayanan', 'dpjp_name', 'search'])) }}">
                <i class="bi bi-search me-1"></i>Jelajah Data
            </a>
        </li>
    </ul>
    <a href="{{ route('claim-recap.export.excel', request()->only(['jenis_pelayanan', 'dpjp_name', 'search'])) }}" class="btn btn-success btn-sm">
        <i class="bi bi-file-earmark-excel me-1"></i>Export Excel Rekap
    </a>
</div>

@if(! request()->routeIs('claim-recap.explore'))
<div class="card card-exec p-3 mb-4">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Jenis Pelayanan</label>
            <select name="jenis_pelayanan" class="form-select form-select-sm">
                <option value="">Semua (RI &amp; RJ)</option>
                <option value="RI" {{ ($filters['jenis_pelayanan'] ?? '') === 'RI' ? 'selected' : '' }}>Rawat Inap (RI)</option>
                <option value="RJ" {{ ($filters['jenis_pelayanan'] ?? '') === 'RJ' ? 'selected' : '' }}>Rawat Jalan (RJ)</option>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Dokter DPJP</label>
            <select name="dpjp_name" class="form-select form-select-sm">
                <option value="">Semua Dokter DPJP</option>
                @foreach($dpjpOptions as $doc)
                    <option value="{{ $doc }}" {{ ($filters['dpjp_name'] ?? '') === $doc ? 'selected' : '' }}>{{ $doc }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Cari SEP / ICD-10 / INA-CBG / Poli</label>
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control form-control-sm" placeholder="No. SEP, ICD-10, Poli...">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-funnel me-1"></i>Filter</button>
            <a href="{{ url()->current() }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>
@endif
