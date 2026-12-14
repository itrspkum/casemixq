<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <ul class="nav nav-pills flex-wrap gap-1">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('executive.opportunities-risks') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('executive.opportunities-risks', request()->only(['jenis_pelayanan', 'dpjp_name', 'search'])) }}">
                <i class="bi bi-bullseye me-1"></i>Ikhtisar Peluang &amp; Risiko (Rp)
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('executive.financial-performance') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('executive.financial-performance', request()->only(['jenis_pelayanan', 'dpjp_name', 'search'])) }}">
                <i class="bi bi-graph-up-arrow me-1"></i>Kinerja Keuangan, DPJP &amp; Okupansi
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('executive.los-patterns') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('executive.los-patterns', request()->only(['jenis_pelayanan', 'dpjp_name', 'search'])) }}">
                <i class="bi bi-calendar2-week me-1"></i>Analisis Pola LOS
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('executive.diagnosis-patterns') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('executive.diagnosis-patterns', request()->only(['jenis_pelayanan', 'dpjp_name', 'search'])) }}">
                <i class="bi bi-clipboard2-pulse me-1"></i>Pola Diagnosis &amp; Prosedur
            </a>
        </li>
    </ul>
    <a href="{{ route('executive.export.excel', request()->only(['jenis_pelayanan', 'dpjp_name', 'search'])) }}" class="btn btn-success btn-sm">
        <i class="bi bi-file-earmark-excel me-1"></i>Export Excel Eksekutif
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
