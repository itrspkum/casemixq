<?php

use App\Http\Controllers\ActionPlanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClaimAnalysisController;
use App\Http\Controllers\ClaimOptimizationController;
use App\Http\Controllers\ClaimRecapController;
use App\Http\Controllers\ClinicalConditionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExecutiveAnalyticsController;
use App\Http\Controllers\ExecutiveReportController;
use App\Http\Controllers\FinancialMetricsController;
use App\Http\Controllers\FragmentationController;
use App\Http\Controllers\ImportHistoryController;
use App\Http\Controllers\InacbgAnalysisController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\PendingPredictionController;
use App\Http\Controllers\PurificationController;
use App\Http\Controllers\RevenueAnalyzerController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TariffCodingAuditController;
use App\Http\Controllers\TxtUploadController;
use App\Http\Controllers\VisitLosAnalysisController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // 1. Dashboard Eksekutif
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // 2. Upload TXT Otomatis (Admin, Casemix, Coder)
    Route::middleware('role:casemix,coder,admin')->group(function () {
        Route::get('/upload-txt', [TxtUploadController::class, 'index'])->name('upload.index');
        Route::post('/upload-txt', [TxtUploadController::class, 'store'])->name('upload.store');
        Route::get('/upload-txt/{import}/preview', [TxtUploadController::class, 'preview'])->name('upload.preview');
        Route::post('/upload-txt/{import}/map', [TxtUploadController::class, 'applyMappingAndProcess'])->name('upload.map');
        Route::get('/upload-txt/{import}/progress', [TxtUploadController::class, 'progress'])->name('upload.progress');
    });

    // 3. Hasil Analisis AI
    Route::get('/analisis-klaim', [ClaimAnalysisController::class, 'index'])->name('analysis.index');
    Route::get('/analisis-klaim/{claim}', [ClaimAnalysisController::class, 'show'])->name('analysis.show');
    Route::middleware('role:casemix,coder,verifikator,admin')->group(function () {
        Route::patch('/rekomendasi/{recommendation}/status', [ClaimAnalysisController::class, 'updateRecommendationStatus'])->name('analysis.recommendation.status');
        Route::post('/analisis-klaim/{claim}/verify-rm', [ClaimAnalysisController::class, 'markMedicalRecordVerified'])->name('analysis.verify-rm');
    });

    // 4. Pending Prediction
    Route::get('/prediksi-pending', [PendingPredictionController::class, 'index'])->name('pending.index');

    // 5. Claim Optimization Strategy
    Route::get('/claim-optimization', [ClaimOptimizationController::class, 'index'])->name('optimization.index');

    // 6. Revenue Analyzer
    Route::get('/revenue-analyzer', [RevenueAnalyzerController::class, 'index'])->name('revenue.index');

    // 7. Analisis INA-CBG
    Route::get('/analisis-inacbg', [InacbgAnalysisController::class, 'index'])->name('inacbg.index');

    // 7b. Klaim Fragmentasi BPJS (<= 7 Hari Rawat Jalan)
    Route::get('/klaim-fragmentasi', [FragmentationController::class, 'index'])->name('fragmentation.index');
    Route::get('/klaim-fragmentasi/export/excel', [FragmentationController::class, 'exportExcel'])->name('fragmentation.export.excel');
    Route::get('/klaim-fragmentasi/export/pdf', [FragmentationController::class, 'exportPdf'])->name('fragmentation.export.pdf');
    Route::get('/klaim-fragmentasi/{episode}', [FragmentationController::class, 'show'])->name('fragmentation.show');
    Route::get('/klaim-fragmentasi/{episode}/dokumen/{docIndex}', [FragmentationController::class, 'downloadDocument'])->name('fragmentation.document.download');
    Route::middleware('role:casemix,coder,verifikator,admin')->group(function () {
        Route::post('/klaim-fragmentasi/{episode}/followup', [FragmentationController::class, 'updateFollowup'])->name('fragmentation.followup');
        Route::post('/klaim-fragmentasi/{episode}/regenerate-ai', [FragmentationController::class, 'regenerateAi'])->name('fragmentation.ai');
        Route::post('/klaim-fragmentasi/reanalyze-all', [FragmentationController::class, 'reanalyzeAll'])->name('fragmentation.reanalyze');
        Route::post('/klaim-fragmentasi/notifikasi/{notification}/baca', [FragmentationController::class, 'markNotificationRead'])->name('fragmentation.notification.read');
    });

    // 7c. Purifikasi Kebersihan Berkas & SEP Hari Libur
    Route::get('/purifikasi-klaim', [PurificationController::class, 'index'])->name('purification.index');
    Route::get('/purifikasi-hari-libur', [PurificationController::class, 'holidays'])->name('purification.holidays');
    Route::get('/purifikasi-klaim/export/excel', [PurificationController::class, 'exportExcel'])->name('purification.export.excel');
    Route::middleware('role:casemix,coder,verifikator,admin')->group(function () {
        Route::post('/purifikasi-klaim/jalankan', [PurificationController::class, 'runAll'])->name('purification.run');
        Route::patch('/purifikasi-klaim/{purification}/followup', [PurificationController::class, 'updateFollowup'])->name('purification.followup');
        Route::post('/purifikasi-hari-libur/libur', [PurificationController::class, 'storeHoliday'])->name('purification.holidays.store');
        Route::delete('/purifikasi-hari-libur/libur/{holiday}', [PurificationController::class, 'destroyHoliday'])->name('purification.holidays.destroy');
        Route::post('/purifikasi-hari-libur/sabtu', [PurificationController::class, 'toggleSaturday'])->name('purification.holidays.saturday');
    });

    // 7d. Metrik Keuangan (Tarif DPJP, ARPP/ARPV, INA-CBG, Potensi Top Up, Outlier, Naik Kelas, Sanding)
    Route::get('/metrik-keuangan/tarif-dpjp', [FinancialMetricsController::class, 'dpjp'])->name('financial-metrics.dpjp');
    Route::get('/metrik-keuangan/arpp-arpv', [FinancialMetricsController::class, 'arppArpv'])->name('financial-metrics.arpp-arpv');
    Route::get('/metrik-keuangan/kunjungan-inacbg', [FinancialMetricsController::class, 'inacbg'])->name('financial-metrics.inacbg');
    Route::get('/metrik-keuangan/potensi-topup', [FinancialMetricsController::class, 'topUp'])->name('financial-metrics.topup');
    Route::get('/metrik-keuangan/export/excel', [FinancialMetricsController::class, 'exportExcel'])->name('financial-metrics.export.excel');

    // 7e. Visualisasi Kondisi Spesifik & Validasi Frekuensi Prosedur
    Route::get('/kondisi-spesifik/amputasi-ulkus-dm', [ClinicalConditionController::class, 'dmAmputation'])->name('clinical-conditions.dm-amputation');
    Route::get('/kondisi-spesifik/neuropati-dm', [ClinicalConditionController::class, 'dmNeuropathy'])->name('clinical-conditions.dm-neuropathy');
    Route::get('/kondisi-spesifik/infeksi-nosokomial', [ClinicalConditionController::class, 'hai'])->name('clinical-conditions.hai');
    Route::get('/kondisi-spesifik/apendisitis', [ClinicalConditionController::class, 'appendicitis'])->name('clinical-conditions.appendicitis');
    Route::get('/kondisi-spesifik/validasi-frekuensi-prosedur', [ClinicalConditionController::class, 'procedureFrequency'])->name('clinical-conditions.procedure-frequency');

    // 7f. Kesesuaian Tarif & Koding
    Route::get('/kesesuaian-tarif-koding/audit-icd10', [TariffCodingAuditController::class, 'icd10'])->name('tariff-coding.icd10');
    Route::get('/kesesuaian-tarif-koding/bedah-operasi', [TariffCodingAuditController::class, 'surgery'])->name('tariff-coding.surgery');
    Route::get('/kesesuaian-tarif-koding/prosedur-non-bedah', [TariffCodingAuditController::class, 'nonSurgery'])->name('tariff-coding.non-surgery');
    Route::get('/kesesuaian-tarif-koding/pelayanan-darah', [TariffCodingAuditController::class, 'blood'])->name('tariff-coding.blood');
    Route::get('/kesesuaian-tarif-koding/crosscheck-tarif', [TariffCodingAuditController::class, 'crossCheck'])->name('tariff-coding.cross-check');
    Route::get('/kesesuaian-tarif-koding/export/excel', [TariffCodingAuditController::class, 'exportExcel'])->name('tariff-coding.export.excel');

    // 7g. Analisis Kunjungan & LOS
    Route::get('/analisis-kunjungan-los/radar-berisiko', [VisitLosAnalysisController::class, 'radar'])->name('visit-los.radar');
    Route::get('/analisis-kunjungan-los/keparahan-3-los-tinggi', [VisitLosAnalysisController::class, 'severityHighLos'])->name('visit-los.severity-high-los');
    Route::get('/analisis-kunjungan-los/keparahan-ringan-los-rendah', [VisitLosAnalysisController::class, 'mildLowLos'])->name('visit-los.mild-low-los');
    Route::get('/analisis-kunjungan-los/ranap-1-hari-terapi', [VisitLosAnalysisController::class, 'oneDayTherapy'])->name('visit-los.one-day-therapy');
    Route::get('/analisis-kunjungan-los/export/excel', [VisitLosAnalysisController::class, 'exportExcel'])->name('visit-los.export.excel');

    // 7h. Rekap & Ringkasan Klaim
    Route::get('/rekap-klaim/ringkasan-data', [ClaimRecapController::class, 'summary'])->name('claim-recap.summary');
    Route::get('/rekap-klaim/pasien-per-cmg', [ClaimRecapController::class, 'cmg'])->name('claim-recap.cmg');
    Route::get('/rekap-klaim/rekap-pengajuan', [ClaimRecapController::class, 'submissions'])->name('claim-recap.submissions');
    Route::get('/rekap-klaim/jelajah-data', [ClaimRecapController::class, 'explore'])->name('claim-recap.explore');
    Route::get('/rekap-klaim/export/excel', [ClaimRecapController::class, 'exportExcel'])->name('claim-recap.export.excel');

    // 7i. Analisis Eksekutif (Peluang & Risiko Rp, Kinerja Keuangan/DPJP/Okupansi, Pola LOS, Pola Diagnosis/Prosedur)
    Route::get('/analisis-eksekutif/peluang-risiko', [ExecutiveAnalyticsController::class, 'opportunitiesRisks'])->name('executive.opportunities-risks');
    Route::get('/analisis-eksekutif/kinerja-keuangan', [ExecutiveAnalyticsController::class, 'financialPerformance'])->name('executive.financial-performance');
    Route::get('/analisis-eksekutif/pola-los', [ExecutiveAnalyticsController::class, 'losPatterns'])->name('executive.los-patterns');
    Route::get('/analisis-eksekutif/pola-diagnosis', [ExecutiveAnalyticsController::class, 'diagnosisPatterns'])->name('executive.diagnosis-patterns');
    Route::get('/analisis-eksekutif/export/excel', [ExecutiveAnalyticsController::class, 'exportExcel'])->name('executive.export.excel');
    Route::middleware('role:casemix,coder,verifikator,direksi,admin')->group(function () {
        Route::post('/analisis-eksekutif/kapasitas-tt', [ExecutiveAnalyticsController::class, 'updateBedCapacity'])->name('executive.bed-capacity.update');
    });

    // 8. Action Plan (Casemix Improvement Plan)
    Route::get('/action-plan', [ActionPlanController::class, 'index'])->name('action-plans.index');
    Route::middleware('role:casemix,coder,verifikator,direksi,admin')->group(function () {
        Route::post('/action-plan', [ActionPlanController::class, 'store'])->name('action-plans.store');
        Route::patch('/action-plan/{actionPlan}/status', [ActionPlanController::class, 'updateStatus'])->name('action-plans.status');
    });

    // 9. Laporan Direksi (12-Page PDF & Excel)
    Route::get('/laporan-direksi', [ExecutiveReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan-direksi/pdf', [ExecutiveReportController::class, 'exportPdf'])->name('reports.pdf');
    Route::get('/laporan-direksi/excel', [ExecutiveReportController::class, 'exportExcel'])->name('reports.excel');

    // 10. Riwayat Analisis
    Route::get('/riwayat-analisis', [ImportHistoryController::class, 'index'])->name('history.index');
    Route::middleware('role:casemix,admin')->group(function () {
        Route::post('/riwayat-analisis/{import}/reanalyze', [ImportHistoryController::class, 'reanalyze'])->name('history.reanalyze');
        Route::delete('/riwayat-analisis/{import}', [ImportHistoryController::class, 'destroy'])->name('history.destroy');
    });

    // 11. Master Data
    Route::get('/master-data', [MasterDataController::class, 'index'])->name('master.index');
    Route::middleware('role:casemix,coder,admin')->group(function () {
        Route::post('/master-data/coding', [MasterDataController::class, 'storeCoding'])->name('master.coding.store');
        Route::post('/master-data/tariff', [MasterDataController::class, 'storeTariff'])->name('master.tariff.store');
    });
    Route::middleware('role:admin,casemix')->group(function () {
        Route::post('/master-data/users', [MasterDataController::class, 'storeUser'])->name('master.users.store');
        Route::patch('/master-data/users/{user}', [MasterDataController::class, 'updateUser'])->name('master.users.update');
        Route::delete('/master-data/users/{user}', [MasterDataController::class, 'destroyUser'])->name('master.users.destroy');
    });

    // 12. Pengaturan (Admin & Casemix view, Admin write)
    Route::middleware('role:admin,casemix')->group(function () {
        Route::get('/pengaturan', [SettingsController::class, 'index'])->name('settings.index');
    });
    Route::middleware('role:admin')->group(function () {
        Route::post('/pengaturan', [SettingsController::class, 'updateSettings'])->name('settings.update');
        Route::post('/pengaturan/users', [SettingsController::class, 'storeUser'])->name('settings.users.store');
        Route::post('/pengaturan/backup', [SettingsController::class, 'backupDatabase'])->name('settings.backup');
    });
});
