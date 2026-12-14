<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <ul class="nav nav-pills flex-wrap gap-1">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('tariff-coding.icd10') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('tariff-coding.icd10', request()->query()) }}">
                <i class="bi bi-file-earmark-medical me-1"></i>Audit Koding ICD-10
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('tariff-coding.surgery') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('tariff-coding.surgery', request()->query()) }}">
                <i class="bi bi-heart-pulse me-1"></i>Bedah / Operasi
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('tariff-coding.non-surgery') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('tariff-coding.non-surgery', request()->query()) }}">
                <i class="bi bi-clipboard2-pulse me-1"></i>Prosedur Non-Bedah
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('tariff-coding.blood') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('tariff-coding.blood', request()->query()) }}">
                <i class="bi bi-droplet-half me-1"></i>Pelayanan Darah
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('tariff-coding.cross-check') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('tariff-coding.cross-check', request()->query()) }}">
                <i class="bi bi-intersect me-1"></i>Radiologi, Sewa Alat &amp; Cross-Check
            </a>
        </li>
    </ul>
    <a href="{{ route('tariff-coding.export.excel', request()->query()) }}" class="btn btn-success btn-sm">
        <i class="bi bi-file-earmark-excel me-1"></i>Export Excel Audit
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
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control form-control-sm" placeholder="No. SEP, ICD-10, INA-CBG...">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-funnel me-1"></i>Filter</button>
            <a href="{{ url()->current() }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>
