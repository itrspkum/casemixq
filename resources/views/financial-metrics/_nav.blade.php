<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <ul class="nav nav-pills gap-1">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('financial-metrics.dpjp') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('financial-metrics.dpjp', request()->query()) }}">
                <i class="bi bi-person-vcard me-1"></i>Tarif per DPJP
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('financial-metrics.arpp-arpv') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('financial-metrics.arpp-arpv', request()->query()) }}">
                <i class="bi bi-cash-coin me-1"></i>ARPP &amp; ARPV
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('financial-metrics.inacbg') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('financial-metrics.inacbg', request()->query()) }}">
                <i class="bi bi-bar-chart-line me-1"></i>Kunjungan &amp; Biaya INA-CBG
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('financial-metrics.topup') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('financial-metrics.topup', request()->query()) }}">
                <i class="bi bi-graph-up me-1"></i>Potensi Top Up, Outlier &amp; Sanding
            </a>
        </li>
    </ul>
    <a href="{{ route('financial-metrics.export.excel', request()->query()) }}" class="btn btn-success btn-sm">
        <i class="bi bi-file-earmark-excel me-1"></i>Export Excel Metrik Keuangan
    </a>
</div>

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
            <label class="form-label small fw-semibold mb-1">Filter Dokter DPJP</label>
            <select name="dpjp_name" class="form-select form-select-sm">
                <option value="">Semua Dokter DPJP</option>
                @foreach($dpjpOptions as $doc)
                    <option value="{{ $doc }}" {{ ($filters['dpjp_name'] ?? '') === $doc ? 'selected' : '' }}>{{ $doc }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Cari SEP / INA-CBG / ICD-10 / Poli</label>
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control form-control-sm" placeholder="Contoh: J-4-16-I atau dr. ...">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-funnel me-1"></i>Filter</button>
            <a href="{{ url()->current() }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>
