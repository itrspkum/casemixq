<ul class="nav nav-pills flex-wrap gap-1 mb-3">
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('clinical-conditions.dm-amputation') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('clinical-conditions.dm-amputation', request()->query()) }}">
            <i class="bi bi-bandaid me-1"></i>Amputasi Ulkus DM
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('clinical-conditions.dm-neuropathy') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('clinical-conditions.dm-neuropathy', request()->query()) }}">
            <i class="bi bi-activity me-1"></i>Neuropati DM (PNPK)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('clinical-conditions.hai') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('clinical-conditions.hai', request()->query()) }}">
            <i class="bi bi-virus me-1"></i>Infeksi Nosokomial (HAI)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('clinical-conditions.appendicitis') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('clinical-conditions.appendicitis', request()->query()) }}">
            <i class="bi bi-scissors me-1"></i>Apendisitis (K35–K37)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('clinical-conditions.procedure-frequency') ? 'active' : 'bg-white border text-dark' }}" href="{{ route('clinical-conditions.procedure-frequency', request()->query()) }}">
            <i class="bi bi-list-ol me-1"></i>Validasi Frekuensi Prosedur
        </a>
    </li>
</ul>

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
            <label class="form-label small fw-semibold mb-1">Cari SEP / ICD-10 / Poli</label>
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control form-control-sm" placeholder="No. SEP, ICD-10, Poli...">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-funnel me-1"></i>Filter</button>
            <a href="{{ url()->current() }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>
