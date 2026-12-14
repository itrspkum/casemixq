<?php

namespace App\Http\Controllers;

use App\Models\ClaimOptimizationStrategy;
use Illuminate\View\View;

class ClaimOptimizationController extends Controller
{
    public function index(): View
    {
        $strategies = ClaimOptimizationStrategy::orderByRaw("FIELD(priority, 'KRITIS', 'TINGGI', 'SEDANG', 'RENDAH')")
            ->get();

        $dimensionLabels = [
            'pola_diagnosis' => '1. Pola Diagnosis',
            'severity_level' => '2. Severity Level',
            'undercoding' => '3. Potensi Undercoding',
            'dokumentasi_medis' => '4. Dokumentasi Medis',
            'pola_tarif' => '5. Pola Tarif INA-CBG',
            'pola_pending' => '6. Pola Pending',
            'analisis_poli' => '7. Analisis Antar-Poli',
            'analisis_dokter' => '8. Analisis Dokter (DPJP)',
            'analisis_rawat_inap' => '9. Analisis Rawat Inap',
            'analisis_rawat_jalan' => '10. Analisis Rawat Jalan',
        ];

        return view('optimization.index', compact('strategies', 'dimensionLabels'));
    }
}
