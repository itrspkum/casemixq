<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <ul class="nav nav-pills flex-wrap gap-1">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('visit-los.radar') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('visit-los.radar', request()->query()) }}">
                <i class="bi bi-radar me-1"></i>Radar Berisiko, Readmisi, KNS &amp; PRB
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('visit-los.severity-high-los') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('visit-los.severity-high-los', request()->query()) }}">
                <i class="bi bi-thermometer-high me-1"></i>Tingkat Keparahan 3 (Berat) &amp; LOS Tinggi
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('visit-los.mild-low-los') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('visit-los.mild-low-los', request()->query()) }}">
                <i class="bi bi-speedometer me-1"></i>Keparahan Ringan, LOS Rendah &amp; Berat
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('visit-los.one-day-therapy') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('visit-los.one-day-therapy', request()->query()) }}">
                <i class="bi bi-calendar2-day me-1"></i>Rawat Inap 1 Hari &amp; Sesi Terapi
            </a>
        </li>
    </ul>
    <a href="{{ route('visit-los.export.excel', request()->query()) }}" class="btn btn-success btn-sm">
        <i class="bi bi-file-earmark-excel me-1"></i>Export Excel Kunjungan &amp; LOS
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
