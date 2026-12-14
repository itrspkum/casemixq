<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — AI CASEMIX RS PKU Muhammadiyah Pamotan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        :root {
            --sidebar-width: 265px;
            --navy-900: #0b1324;
            --navy-800: #13203b;
            --teal-600: #0d9488;
            --blue-600: #2563eb;
            --bg-canvas: #f1f5f9;
        }
        body {
            background-color: var(--bg-canvas);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: #1e293b;
            font-size: 0.92rem;
        }
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            height: 100dvh;
            bottom: 0;
            background: linear-gradient(180deg, var(--navy-900) 0%, var(--navy-800) 100%);
            color: #cbd5e1;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1030;
            transition: transform 0.25s ease;
            overflow-y: auto;
            overflow-x: hidden;
            overscroll-behavior: contain;
            scrollbar-width: thin;
            scrollbar-color: rgba(148, 163, 184, 0.45) transparent;
        }
        .sidebar::-webkit-scrollbar {
            width: 6px;
        }
        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.45);
            border-radius: 3px;
        }
        .sidebar::-webkit-scrollbar-track {
            background: transparent;
        }
        .sidebar-brand {
            padding: 1.2rem 1.25rem;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        .sidebar .nav-link {
            color: #cbd5e1;
            padding: 0.62rem 1.15rem;
            border-radius: 0.5rem;
            margin: 0.15rem 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            font-weight: 500;
            font-size: 0.875rem;
        }
        .sidebar .nav-link:hover {
            background: rgba(255,255,255,0.08);
            color: #ffffff;
        }
        .sidebar .nav-link.active {
            background: linear-gradient(90deg, #0d9488 0%, #2563eb 100%);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(13, 148, 136, 0.28);
        }
        .sidebar-section {
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
            padding: 0.9rem 1.25rem 0.3rem;
            font-weight: 700;
        }
        .main-wrapper {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: margin-left 0.25s ease;
        }
        body.sidebar-collapsed .sidebar {
            transform: translateX(-100%);
        }
        body.sidebar-collapsed .main-wrapper {
            margin-left: 0;
        }
        .sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.45);
            z-index: 1025;
        }
        .sidebar-backdrop.show {
            display: block;
        }
        .topbar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 0.75rem 1.5rem;
            position: sticky;
            top: 0;
            z-index: 1020;
        }
        .kpi-card {
            border: 0;
            border-radius: 0.85rem;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
            transition: transform 0.15s ease;
        }
        .kpi-card:hover {
            transform: translateY(-2px);
        }
        .card-exec {
            border: 1px solid #e2e8f0;
            border-radius: 0.85rem;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
            background: #ffffff;
        }
        .badge-risk-RENDAH { background-color: #dcfce7; color: #166534; }
        .badge-risk-SEDANG { background-color: #fef9c3; color: #854d0e; }
        .badge-risk-TINGGI { background-color: #fed7aa; color: #9a3412; }
        .badge-risk-SANGAT_TINGGI { background-color: #fee2e2; color: #991b1b; }
        @media (max-width: 991.98px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.show { transform: translateX(0); }
            .main-wrapper { margin-left: 0; }
        }
    </style>
    @stack('styles')
</head>
<body>
    <script>
        if (window.innerWidth >= 992 && localStorage.getItem('casemix_sidebar_collapsed') === '1') {
            document.body.classList.add('sidebar-collapsed');
        }
    </script>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
    <aside class="sidebar" id="appSidebar">
        <div class="sidebar-brand d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:38px;height:38px;background:linear-gradient(135deg,#14b8a6,#2563eb);">
                    <i class="bi bi-hospital text-white fs-5"></i>
                </div>
                <div>
                    <div class="fw-bold text-white lh-1" style="font-size:0.95rem;">AI CASEMIX</div>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-outline-light" id="sidebarCloseBtn" title="Tutup Sidebar">
                <i class="bi bi-chevron-left"></i>
            </button>
        </div>

        <div class="sidebar-section">CASEMIX</div>
        <nav class="nav flex-column">
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                <i class="bi bi-speedometer2"></i> Dashboard Casemix
            </a>
            @if(auth()->user()->hasRole(['admin', 'casemix', 'coder']))
            <a class="nav-link {{ request()->routeIs('upload.*') ? 'active' : '' }}" href="{{ route('upload.index') }}">
                <i class="bi bi-cloud-arrow-up"></i> Upload TXT INA-CBG
            </a>
            @endif
            <a class="nav-link {{ request()->routeIs('analysis.*') ? 'active' : '' }}" href="{{ route('analysis.index') }}">
                <i class="bi bi-cpu"></i> Analisis Klaim
            </a>
            <a class="nav-link {{ request()->routeIs('pending.*') ? 'active' : '' }}" href="{{ route('pending.index') }}">
                <i class="bi bi-shield-exclamation"></i> Deteksi Pending
            </a>
            <a class="nav-link {{ request()->routeIs('revenue.*') ? 'active' : '' }}" href="{{ route('revenue.index') }}">
                <i class="bi bi-graph-up-arrow"></i> Analisis Untung/Rugi
            </a>
            @php
                $fragAlertCount = \App\Models\FragmentationVisit::where('status_color', 'red')->count();
            @endphp
            <a class="nav-link {{ request()->routeIs('fragmentation.*') ? 'active' : '' }} justify-content-between" href="{{ route('fragmentation.index') }}">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-layers-half"></i> Klaim Fragmentasi BPJS</span>
                @if($fragAlertCount > 0)
                    <span class="badge rounded-pill bg-danger">{{ $fragAlertCount }}</span>
                @endif
            </a>
            <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}">
                <i class="bi bi-file-earmark-richtext"></i> Laporan Klaim
            </a>
        </nav>

        <div class="sidebar-section">Purifikasi</div>
        <nav class="nav flex-column">
            @php
                $purifyIssueCount = \App\Models\ClaimPurification::where('purification_status', '!=', 'BERSIH')->count();
                $holidaySepCount = \App\Models\ClaimPurification::where('is_holiday_sep', true)->count();
            @endphp
            <a class="nav-link {{ request()->routeIs('purification.index') ? 'active' : '' }} justify-content-between" href="{{ route('purification.index') }}">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-funnel-fill"></i> Purifikasi Klaim</span>
                @if($purifyIssueCount > 0)
                    <span class="badge rounded-pill bg-warning text-dark">{{ $purifyIssueCount }}</span>
                @endif
            </a>
            <a class="nav-link {{ request()->routeIs('purification.holidays') ? 'active' : '' }} justify-content-between" href="{{ route('purification.holidays') }}">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-calendar-x"></i> SEP Terbit di Hari Libur</span>
                @if($holidaySepCount > 0)
                    <span class="badge rounded-pill bg-danger">{{ $holidaySepCount }}</span>
                @endif
            </a>
        </nav>

        <div class="sidebar-section">Metrik Keuangan</div>
        <nav class="nav flex-column">
            <a class="nav-link {{ request()->routeIs('financial-metrics.dpjp') ? 'active' : '' }}" href="{{ route('financial-metrics.dpjp') }}">
                <i class="bi bi-person-vcard"></i> Tarif per DPJP
            </a>
            <a class="nav-link {{ request()->routeIs('financial-metrics.arpp-arpv') ? 'active' : '' }}" href="{{ route('financial-metrics.arpp-arpv') }}">
                <i class="bi bi-cash-coin"></i> ARPP &amp; ARPV
            </a>
            <a class="nav-link {{ request()->routeIs('financial-metrics.inacbg') ? 'active' : '' }}" href="{{ route('financial-metrics.inacbg') }}">
                <i class="bi bi-bar-chart-line"></i> Kunjungan &amp; Biaya INA-CBG
            </a>
            <a class="nav-link {{ request()->routeIs('financial-metrics.topup') ? 'active' : '' }}" href="{{ route('financial-metrics.topup') }}">
                <i class="bi bi-graph-up"></i> Potensi Top Up
            </a>
        </nav>

        <div class="sidebar-section">Visualisasi Kondisi Spesifik</div>
        <nav class="nav flex-column">
            <a class="nav-link {{ request()->routeIs('clinical-conditions.dm-amputation') ? 'active' : '' }}" href="{{ route('clinical-conditions.dm-amputation') }}">
                <i class="bi bi-bandaid"></i> Amputasi pada Ulkus DM
            </a>
            <a class="nav-link {{ request()->routeIs('clinical-conditions.dm-neuropathy') ? 'active' : '' }}" href="{{ route('clinical-conditions.dm-neuropathy') }}">
                <i class="bi bi-activity"></i> Neuropati DM - PNPK
            </a>
            <a class="nav-link {{ request()->routeIs('clinical-conditions.hai') ? 'active' : '' }}" href="{{ route('clinical-conditions.hai') }}">
                <i class="bi bi-virus"></i> Infeksi Nosokomial (HAI)
            </a>
            <a class="nav-link {{ request()->routeIs('clinical-conditions.appendicitis') ? 'active' : '' }}" href="{{ route('clinical-conditions.appendicitis') }}">
                <i class="bi bi-scissors"></i> Apendisitis (K35–K37)
            </a>
            <a class="nav-link {{ request()->routeIs('clinical-conditions.procedure-frequency') ? 'active' : '' }}" href="{{ route('clinical-conditions.procedure-frequency') }}">
                <i class="bi bi-list-ol"></i> Validasi Frekuensi Prosedur
            </a>
        </nav>

        <div class="sidebar-section">Kesesuaian Tarif &amp; Koding</div>
        <nav class="nav flex-column">
            <a class="nav-link {{ request()->routeIs('tariff-coding.icd10') ? 'active' : '' }}" href="{{ route('tariff-coding.icd10') }}">
                <i class="bi bi-file-earmark-medical"></i> Audit Koding ICD-10
            </a>
            <a class="nav-link {{ request()->routeIs('tariff-coding.surgery') ? 'active' : '' }}" href="{{ route('tariff-coding.surgery') }}">
                <i class="bi bi-heart-pulse"></i> Bedah / Operasi
            </a>
            <a class="nav-link {{ request()->routeIs('tariff-coding.non-surgery') ? 'active' : '' }}" href="{{ route('tariff-coding.non-surgery') }}">
                <i class="bi bi-clipboard2-pulse"></i> Prosedur Non-Bedah
            </a>
            <a class="nav-link {{ request()->routeIs('tariff-coding.blood') ? 'active' : '' }}" href="{{ route('tariff-coding.blood') }}">
                <i class="bi bi-droplet-half"></i> Pelayanan Darah
            </a>
            <a class="nav-link {{ request()->routeIs('tariff-coding.cross-check') ? 'active' : '' }}" href="{{ route('tariff-coding.cross-check') }}">
                <i class="bi bi-intersect"></i> Radiologi, Sewa Alat &amp; Cross-Check
            </a>
        </nav>

        <div class="sidebar-section">Analisis Kunjungan &amp; LOS</div>
        <nav class="nav flex-column">
            <a class="nav-link {{ request()->routeIs('visit-los.radar') ? 'active' : '' }}" href="{{ route('visit-los.radar') }}">
                <i class="bi bi-radar"></i> Radar Berisiko &amp; Kajian Klaim
            </a>
            <a class="nav-link {{ request()->routeIs('visit-los.severity-high-los') ? 'active' : '' }}" href="{{ route('visit-los.severity-high-los') }}">
                <i class="bi bi-thermometer-high"></i> Keparahan 3 (Berat) &amp; LOS Tinggi
            </a>
            <a class="nav-link {{ request()->routeIs('visit-los.mild-low-los') ? 'active' : '' }}" href="{{ route('visit-los.mild-low-los') }}">
                <i class="bi bi-speedometer"></i> Keparahan Ringan &amp; LOS Rendah
            </a>
            <a class="nav-link {{ request()->routeIs('visit-los.one-day-therapy') ? 'active' : '' }}" href="{{ route('visit-los.one-day-therapy') }}">
                <i class="bi bi-calendar2-day"></i> Ranap 1 Hari &amp; Sesi Terapi
            </a>
        </nav>

        <div class="sidebar-section">Rekap &amp; Ringkasan Klaim</div>
        <nav class="nav flex-column">
            <a class="nav-link {{ request()->routeIs('claim-recap.summary') ? 'active' : '' }}" href="{{ route('claim-recap.summary') }}">
                <i class="bi bi-pie-chart-fill"></i> Ringkasan Data
            </a>
            <a class="nav-link {{ request()->routeIs('claim-recap.cmg') ? 'active' : '' }}" href="{{ route('claim-recap.cmg') }}">
                <i class="bi bi-people-fill"></i> Pasien per Kasus CMG
            </a>
            <a class="nav-link {{ request()->routeIs('claim-recap.submissions') ? 'active' : '' }}" href="{{ route('claim-recap.submissions') }}">
                <i class="bi bi-box2-heart"></i> Rekap Pengajuan (Alkes/Darah/Obat)
            </a>
            <a class="nav-link {{ request()->routeIs('claim-recap.explore') ? 'active' : '' }}" href="{{ route('claim-recap.explore') }}">
                <i class="bi bi-search"></i> Jelajah Data
            </a>
        </nav>

        <div class="sidebar-section">Analisis Eksekutif</div>
        <nav class="nav flex-column">
            <a class="nav-link {{ request()->routeIs('executive.opportunities-risks') ? 'active' : '' }}" href="{{ route('executive.opportunities-risks') }}">
                <i class="bi bi-bullseye"></i> Peluang &amp; Risiko (Rp)
            </a>
            <a class="nav-link {{ request()->routeIs('executive.financial-performance') ? 'active' : '' }}" href="{{ route('executive.financial-performance') }}">
                <i class="bi bi-graph-up-arrow"></i> Kinerja Keuangan &amp; Okupansi
            </a>
            <a class="nav-link {{ request()->routeIs('executive.los-patterns') ? 'active' : '' }}" href="{{ route('executive.los-patterns') }}">
                <i class="bi bi-calendar2-week"></i> Analisis Pola LOS
            </a>
            <a class="nav-link {{ request()->routeIs('executive.diagnosis-patterns') ? 'active' : '' }}" href="{{ route('executive.diagnosis-patterns') }}">
                <i class="bi bi-clipboard2-pulse"></i> Analisis Pola Diagnosis
            </a>
        </nav>

        <div class="sidebar-section">Optimasi & Tata Kelola</div>
        <nav class="nav flex-column pb-4">
            <a class="nav-link {{ request()->routeIs('optimization.*') ? 'active' : '' }}" href="{{ route('optimization.index') }}">
                <i class="bi bi-lightbulb"></i> Claim Optimization
            </a>
            <a class="nav-link {{ request()->routeIs('inacbg.*') ? 'active' : '' }}" href="{{ route('inacbg.index') }}">
                <i class="bi bi-diagram-3"></i> Analisis INA-CBG
            </a>
            <a class="nav-link {{ request()->routeIs('action-plans.*') ? 'active' : '' }}" href="{{ route('action-plans.index') }}">
                <i class="bi bi-check2-square"></i> Action Plan
            </a>
            <a class="nav-link {{ request()->routeIs('history.*') ? 'active' : '' }}" href="{{ route('history.index') }}">
                <i class="bi bi-clock-history"></i> Riwayat Analisis
            </a>
            <a class="nav-link {{ request()->routeIs('master.*') && request('tab') !== 'users' ? 'active' : '' }}" href="{{ route('master.index') }}">
                <i class="bi bi-database"></i> Master Data
            </a>
            <a class="nav-link {{ request()->routeIs('master.*') && request('tab') === 'users' ? 'active' : '' }}" href="{{ route('master.index', ['tab' => 'users']) }}">
                <i class="bi bi-people"></i> Master Data User
            </a>
            @if(auth()->user()->hasRole(['admin', 'casemix']))
            <a class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.index') }}">
                <i class="bi bi-gear"></i> Pengaturan
            </a>
            @endif
        </nav>
    </aside>

    <div class="main-wrapper">
        <header class="topbar d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="sidebarToggleBtn" title="Buka / Tutup Sidebar">
                    <i class="bi bi-list fs-5 lh-1"></i>
                </button>
                <div>
                    <h5 class="mb-0 fw-bold text-dark">@yield('page-title', 'AI CASEMIX RS PKU Muhammadiyah Pamotan')</h5>
                    <small class="text-muted">@yield('page-subtitle', 'BPJS Claim Analysis, Pending Prediction & Revenue Optimization System')</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                @if(auth()->user()->hasRole(['admin', 'casemix', 'coder']))
                <a href="{{ route('upload.index') }}" class="btn btn-primary btn-sm d-none d-md-inline-flex align-items-center gap-1">
                    <i class="bi bi-upload"></i> Upload TXT E-Klaim
                </a>
                @endif
                <div class="dropdown">
                    <button class="btn btn-light border btn-sm dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle text-primary"></i>
                        <span class="d-none d-sm-inline">{{ auth()->user()->name }}</span>
                        <span class="badge bg-primary-subtle text-primary">{{ optional(auth()->user()->role)->display_name ?? 'User' }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-semibold">{{ auth()->user()->name }}</div>
                            <small class="text-muted">{{ auth()->user()->unit_kerja }}</small>
                        </li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="p-3 p-lg-4 flex-grow-1">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('warning') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <i class="bi bi-x-octagon-fill me-2"></i>
                    <strong>Terjadi kesalahan:</strong>
                    <ul class="mb-0 mt-1">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if(isset($activeTxtBundle) && ! request()->routeIs('upload.*') && ! request()->routeIs('dashboard'))
                @if(($activeTxtBundle['total_claims'] ?? 0) > 0)
                    <div class="alert alert-light border shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 mb-3 small">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="badge bg-success-subtle text-success"><i class="bi bi-link-45deg me-1"></i>TXT Terhubung</span>
                            <strong>{{ $activeTxtBundle['filenames'] }}</strong>
                            <span class="text-muted">
                                ({{ number_format($activeTxtBundle['total_claims']) }} SEP:
                                {{ number_format($activeTxtBundle['ri_count']) }} RI / {{ number_format($activeTxtBundle['rj_count']) }} RJ
                                | INA-CBG: Rp {{ number_format($activeTxtBundle['total_inacbg'], 0, ',', '.') }}
                                | Tarif RS: Rp {{ number_format($activeTxtBundle['total_rs'], 0, ',', '.') }})
                            </span>
                        </div>
                        <div class="d-flex gap-1">
                            @if(($activeTxtBundle['imports'] ?? collect())->isNotEmpty())
                                <a href="{{ route('upload.preview', $activeTxtBundle['imports']->last()) }}" class="btn btn-outline-secondary btn-sm py-0 px-2">Detail Parsing</a>
                            @endif
                            @if(auth()->user()->hasRole(['admin', 'casemix', 'coder']))
                                <a href="{{ route('upload.index') }}" class="btn btn-outline-primary btn-sm py-0 px-2">Ganti TXT</a>
                            @endif
                        </div>
                    </div>
                @elseif(! request()->routeIs('dashboard') && ! request()->routeIs('master.*') && ! request()->routeIs('settings.*'))
                    <div class="alert alert-warning border-0 border-start border-4 border-warning shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 mb-3 small">
                        <div>
                            <i class="bi bi-info-circle-fill me-1"></i>
                            <strong>Belum ada file TXT E-Klaim aktif.</strong> Upload file TXT di menu <em>Upload TXT INA-CBG</em> agar data otomatis tampil dan tersambung ke menu ini.
                        </div>
                        @if(auth()->user()->hasRole(['admin', 'casemix', 'coder']))
                            <a href="{{ route('upload.index') }}" class="btn btn-primary btn-sm">Upload TXT Sekarang</a>
                        @endif
                    </div>
                @endif
            @endif

            @yield('content')
        </main>

        <footer class="bg-white border-top px-4 py-2 text-muted small d-flex justify-content-between">
            <span>&copy; {{ date('Y') }} TIM IT &bull; RS PKU Muhammadiyah Pamotan</span>
        </footer>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
    <script>
        (function() {
            const sidebar = document.getElementById('appSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            const toggleBtn = document.getElementById('sidebarToggleBtn');
            const closeBtn = document.getElementById('sidebarCloseBtn');

            function toggleSidebar() {
                if (window.innerWidth < 992) {
                    const isOpen = sidebar.classList.toggle('show');
                    backdrop?.classList.toggle('show', isOpen);
                } else {
                    const collapsed = document.body.classList.toggle('sidebar-collapsed');
                    localStorage.setItem('casemix_sidebar_collapsed', collapsed ? '1' : '0');
                }
            }

            function closeSidebar() {
                if (window.innerWidth < 992) {
                    sidebar.classList.remove('show');
                    backdrop?.classList.remove('show');
                } else {
                    document.body.classList.add('sidebar-collapsed');
                    localStorage.setItem('casemix_sidebar_collapsed', '1');
                }
            }

            toggleBtn?.addEventListener('click', toggleSidebar);
            closeBtn?.addEventListener('click', closeSidebar);
            backdrop?.addEventListener('click', closeSidebar);
        })();

        $(document).ready(function() {
            $('.datatable').each(function() {
                const $tbl = $(this);
                const headerCols = $tbl.find('thead tr:first th').length;
                $tbl.find('tbody tr').each(function() {
                    const $cells = $(this).children('td');
                    if ($cells.length === 1 && Number($cells.first().attr('colspan') || 1) > 1 && headerCols > 1) {
                        $(this).remove();
                    }
                });
                $tbl.DataTable({
                    language: {
                        search: "Cari:",
                        lengthMenu: "Tampilkan _MENU_ baris",
                        info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                        infoEmpty: "Menampilkan 0 data",
                        emptyTable: "Tidak ada data yang tersedia",
                        paginate: { previous: "Sebelumnya", next: "Berikutnya" },
                        zeroRecords: "Tidak ada data yang sesuai"
                    },
                    pageLength: 15
                });
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
