<?php

namespace Database\Seeders;

use App\Models\CodingReference;
use App\Models\TariffReference;
use Illuminate\Database\Seeder;

class CodingAndTariffReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $codingRefs = [
            // ICD-10 Primary & Common Diagnoses
            ['code_system' => 'ICD10', 'code' => 'J18.9', 'description_id' => 'Pneumonia, tidak spesifik', 'chapter' => 'Respirasi', 'is_cc' => false, 'is_mcc' => false, 'severity_hint' => 1, 'typical_procedures' => ['87.44', '93.96'], 'pending_risk_notes' => 'Perlu foto thorax, leukosit/CRP, dan catatan terapi antibiotik di resume medis.'],
            ['code_system' => 'ICD10', 'code' => 'J18.0', 'description_id' => 'Bronkopneumonia, tidak spesifik', 'chapter' => 'Respirasi', 'is_cc' => false, 'is_mcc' => false, 'severity_hint' => 1, 'typical_procedures' => ['87.44'], 'pending_risk_notes' => 'Pastikan hasil radiologi thorax terdokumentasi.'],
            ['code_system' => 'ICD10', 'code' => 'I63.9', 'description_id' => 'Infark serebral, tidak spesifik', 'chapter' => 'Sirkulasi', 'is_cc' => false, 'is_mcc' => false, 'severity_hint' => 2, 'typical_procedures' => ['87.03'], 'pending_risk_notes' => 'Wajib melampirkan hasil CT-Scan kepala & skor NIHSS/defisit neurologis.'],
            ['code_system' => 'ICD10', 'code' => 'E11.9', 'description_id' => 'Diabetes melitus tipe 2 tanpa komplikasi', 'chapter' => 'Endokrin', 'is_cc' => false, 'is_mcc' => false, 'severity_hint' => 1, 'typical_procedures' => ['90.59'], 'pending_risk_notes' => 'Jika pasien dirawat inap dengan GDS tinggi/komplikasi, verifikasi apakah sebenarnya E11.0-E11.8.'],
            ['code_system' => 'ICD10', 'code' => 'E11.6', 'description_id' => 'Diabetes melitus tipe 2 dengan komplikasi spesifik lain', 'chapter' => 'Endokrin', 'is_cc' => true, 'is_mcc' => false, 'severity_hint' => 2, 'typical_procedures' => ['90.59'], 'pending_risk_notes' => 'Dokumentasikan jenis komplikasi dan hasil GDS/HbA1c.'],
            ['code_system' => 'ICD10', 'code' => 'O82.9', 'description_id' => 'Persalinan dengan sectio caesarea, tidak spesifik', 'chapter' => 'Obstetri', 'is_cc' => false, 'is_mcc' => false, 'severity_hint' => 1, 'typical_procedures' => ['74.1'], 'pending_risk_notes' => 'Wajib indikasi medis SC (CPD, riwayat SC, gawat janin) dan laporan operasi.'],
            ['code_system' => 'ICD10', 'code' => 'K35.8', 'description_id' => 'Apendisitis akut lainnya dan tidak spesifik', 'chapter' => 'Digestif', 'is_cc' => false, 'is_mcc' => false, 'severity_hint' => 1, 'typical_procedures' => ['47.09'], 'pending_risk_notes' => 'Perlu laporan operasi apendektomi dan hasil PA/USG bila ada.'],
            ['code_system' => 'ICD10', 'code' => 'N18.5', 'description_id' => 'Penyakit ginjal kronis stadium 5', 'chapter' => 'Genitourinari', 'is_cc' => true, 'is_mcc' => false, 'severity_hint' => 2, 'typical_procedures' => ['39.95'], 'pending_risk_notes' => 'Wajib hasil ureum/kreatinin/eGFR dan laporan hemodialisis bila tindakan 39.95 dikode.'],
            ['code_system' => 'ICD10', 'code' => 'A91', 'description_id' => 'Demam berdarah dengue', 'chapter' => 'Infeksi', 'is_cc' => false, 'is_mcc' => false, 'severity_hint' => 1, 'typical_procedures' => ['90.59'], 'pending_risk_notes' => 'Wajib bukti trombositopenia (<100.000), hemokonsentrasi, atau serologi NS1/IgM.'],
            ['code_system' => 'ICD10', 'code' => 'I21.9', 'description_id' => 'Infark miokard akut, tidak spesifik', 'chapter' => 'Sirkulasi', 'is_cc' => false, 'is_mcc' => true, 'severity_hint' => 3, 'typical_procedures' => ['89.52'], 'pending_risk_notes' => 'Wajib EKG serial dan enzim jantung (Troponin/CKMB).'],
            ['code_system' => 'ICD10', 'code' => 'J44.1', 'description_id' => 'PPOK dengan eksaserbasi akut', 'chapter' => 'Respirasi', 'is_cc' => true, 'is_mcc' => false, 'severity_hint' => 2, 'typical_procedures' => ['87.44', '93.94'], 'pending_risk_notes' => 'Periksa hasil AGD/spirometri/foto thorax dan terapi nebulisasi/steroid.'],
            // CC / MCC Secondary Codes
            ['code_system' => 'ICD10', 'code' => 'I10', 'description_id' => 'Hipertensi esensial (primer)', 'chapter' => 'Sirkulasi', 'is_cc' => false, 'is_mcc' => false, 'severity_hint' => 1, 'typical_procedures' => [], 'pending_risk_notes' => 'Catat tekanan darah dan terapi antihipertensi yang diberikan selama rawat.'],
            ['code_system' => 'ICD10', 'code' => 'E87.6', 'description_id' => 'Hipokalemia', 'chapter' => 'Endokrin', 'is_cc' => true, 'is_mcc' => false, 'severity_hint' => 2, 'typical_procedures' => [], 'pending_risk_notes' => 'Harus ada hasil lab elektrolit (<3.5 mmol/L) dan terapi koreksi KCl di resume.'],
            ['code_system' => 'ICD10', 'code' => 'D64.9', 'description_id' => 'Anemia, tidak spesifik', 'chapter' => 'Hematologi', 'is_cc' => true, 'is_mcc' => false, 'severity_hint' => 2, 'typical_procedures' => ['99.04'], 'pending_risk_notes' => 'Sertakan hasil Hb dan terapi (transfusi/Fe) sesuai aturan kaidah koding BPJS.'],
            ['code_system' => 'ICD10', 'code' => 'N17.9', 'description_id' => 'Gagal ginjal akut (AKI), tidak spesifik', 'chapter' => 'Genitourinari', 'is_cc' => true, 'is_mcc' => false, 'severity_hint' => 2, 'typical_procedures' => [], 'pending_risk_notes' => 'Perlu tren peningkatan kreatinin/oliguria dan tatalaksana di catatan dokter.'],
            ['code_system' => 'ICD10', 'code' => 'J96.0', 'description_id' => 'Gagal napas akut', 'chapter' => 'Respirasi', 'is_cc' => false, 'is_mcc' => true, 'severity_hint' => 3, 'typical_procedures' => ['96.71'], 'pending_risk_notes' => 'Wajib hasil Analisa Gas Darah (AGD) dan dokumentasi oksigenasi/ventilator.'],
            ['code_system' => 'ICD10', 'code' => 'A41.9', 'description_id' => 'Sepsis, tidak spesifik', 'chapter' => 'Infeksi', 'is_cc' => false, 'is_mcc' => true, 'severity_hint' => 3, 'typical_procedures' => [], 'pending_risk_notes' => 'Risiko pending tinggi bila tidak disertai skor SOFA/qSOFA, kultur darah, atau laktat.'],
            ['code_system' => 'ICD10', 'code' => 'I50.0', 'description_id' => 'Gagal jantung kongestif', 'chapter' => 'Sirkulasi', 'is_cc' => true, 'is_mcc' => false, 'severity_hint' => 2, 'typical_procedures' => ['88.72'], 'pending_risk_notes' => 'Sertakan temuan klinis/ekokardiografi atau foto thorax kardiomegali/edema paru.'],
            // ICD-9-CM Procedures
            ['code_system' => 'ICD9CM', 'code' => '74.1', 'description_id' => 'Sectio caesarea servikalis rendah', 'chapter' => 'Obstetri', 'is_cc' => false, 'is_mcc' => false, 'severity_hint' => null, 'typical_procedures' => null, 'pending_risk_notes' => 'Wajib laporan operasi ditandatangani DPJP.'],
            ['code_system' => 'ICD9CM', 'code' => '47.09', 'description_id' => 'Apendektomi lainnya', 'chapter' => 'Digestif', 'is_cc' => false, 'is_mcc' => false, 'severity_hint' => null, 'typical_procedures' => null, 'pending_risk_notes' => 'Wajib laporan operasi dan catatan anestesi.'],
            ['code_system' => 'ICD9CM', 'code' => '39.95', 'description_id' => 'Hemodialisis', 'chapter' => 'Kardiovaskular', 'is_cc' => false, 'is_mcc' => false, 'severity_hint' => null, 'typical_procedures' => null, 'pending_risk_notes' => 'Wajib lembar monitoring tindakan HD.'],
            ['code_system' => 'ICD9CM', 'code' => '96.71', 'description_id' => 'Ventilasi mekanik invasif kontinu <96 jam', 'chapter' => 'Respirasi', 'is_cc' => false, 'is_mcc' => true, 'severity_hint' => 3, 'typical_procedures' => null, 'pending_risk_notes' => 'Wajib lembar ICU/ventilator dengan jam pasang & lepas.'],
            ['code_system' => 'ICD9CM', 'code' => '87.03', 'description_id' => 'CT Scan kepala', 'chapter' => 'Diagnostik', 'is_cc' => false, 'is_mcc' => false, 'severity_hint' => null, 'typical_procedures' => null, 'pending_risk_notes' => 'Wajib hasil expertise radiologi.'],
            ['code_system' => 'ICD9CM', 'code' => '87.44', 'description_id' => 'Foto rontgen dada rutin', 'chapter' => 'Diagnostik', 'is_cc' => false, 'is_mcc' => false, 'severity_hint' => null, 'typical_procedures' => null, 'pending_risk_notes' => 'Wajib bacaan radiologi.'],
            ['code_system' => 'ICD9CM', 'code' => '99.04', 'description_id' => 'Transfusi packed red cells (PRC)', 'chapter' => 'Terapeutik', 'is_cc' => false, 'is_mcc' => false, 'severity_hint' => null, 'typical_procedures' => null, 'pending_risk_notes' => 'Wajib bukti kantong darah/PMI dan hasil Hb pra-transfusi.'],
            ['code_system' => 'ICD9CM', 'code' => '88.76', 'description_id' => 'USG abdomen', 'chapter' => 'Diagnostik', 'is_cc' => false, 'is_mcc' => false, 'severity_hint' => null, 'typical_procedures' => null, 'pending_risk_notes' => 'Wajib hasil print/expertise USG.'],
        ];

        foreach ($codingRefs as $ref) {
            CodingReference::updateOrCreate(
                ['code_system' => $ref['code_system'], 'code' => $ref['code']],
                $ref
            );
        }

        // Representative INA-CBG Tariff References (Permenkes 3/2023 Regional 1 RS Kelas C)
        $tariffs = [
            // Pneumonia J-4-16
            ['J-4-16-I', 'Pneumonia & Pertusis Ringan', 'RI', '3', 1, 3850000],
            ['J-4-16-II', 'Pneumonia & Pertusis Sedang', 'RI', '3', 2, 5420000],
            ['J-4-16-III', 'Pneumonia & Pertusis Berat', 'RI', '3', 3, 7890000],
            ['J-4-16-I', 'Pneumonia & Pertusis Ringan', 'RI', '2', 1, 4620000],
            ['J-4-16-II', 'Pneumonia & Pertusis Sedang', 'RI', '2', 2, 6504000],
            ['J-4-16-I', 'Pneumonia & Pertusis Ringan', 'RI', '1', 1, 5390000],
            ['J-4-16-II', 'Pneumonia & Pertusis Sedang', 'RI', '1', 2, 7588000],
            // Stroke Infark I-4-10
            ['I-4-10-I', 'Penyakit Serebrovaskular Iskemik Ringan', 'RI', '3', 1, 4950000],
            ['I-4-10-II', 'Penyakit Serebrovaskular Iskemik Sedang', 'RI', '3', 2, 7120000],
            ['I-4-10-III', 'Penyakit Serebrovaskular Iskemik Berat', 'RI', '3', 3, 10850000],
            ['I-4-10-I', 'Penyakit Serebrovaskular Iskemik Ringan', 'RI', '2', 1, 5940000],
            ['I-4-10-II', 'Penyakit Serebrovaskular Iskemik Sedang', 'RI', '2', 2, 8544000],
            ['I-4-10-III', 'Penyakit Serebrovaskular Iskemik Berat', 'RI', '1', 3, 15190000],
            // Sectio Caesarea O-6-10
            ['O-6-10-I', 'Operasi Pembedahan Caesar Ringan', 'RI', '3', 1, 5650000],
            ['O-6-10-II', 'Operasi Pembedahan Caesar Sedang', 'RI', '3', 2, 6980000],
            ['O-6-10-III', 'Operasi Pembedahan Caesar Berat', 'RI', '3', 3, 9240000],
            ['O-6-10-I', 'Operasi Pembedahan Caesar Ringan', 'RI', '2', 1, 6780000],
            ['O-6-10-I', 'Operasi Pembedahan Caesar Ringan', 'RI', '1', 1, 7910000],
            // Appendectomy K-1-13
            ['K-1-13-I', 'Prosedur Apendiks Ringan', 'RI', '3', 1, 4820000],
            ['K-1-13-II', 'Prosedur Apendiks Sedang', 'RI', '3', 2, 6450000],
            ['K-1-13-III', 'Prosedur Apendiks Berat', 'RI', '3', 3, 9120000],
            // Diabetes E-4-10
            ['E-4-10-I', 'Gangguan Endokrin & Nutrisi Ringan', 'RI', '3', 1, 3250000],
            ['E-4-10-II', 'Gangguan Endokrin & Nutrisi Sedang', 'RI', '3', 2, 4780000],
            ['E-4-10-III', 'Gangguan Endokrin & Nutrisi Berat', 'RI', '3', 3, 6950000],
            // DBD A-4-14
            ['A-4-14-I', 'Infeksi Virus & Non-Bakteri Lain Ringan', 'RI', '3', 1, 2480000],
            ['A-4-14-II', 'Infeksi Virus & Non-Bakteri Lain Sedang', 'RI', '3', 2, 3690000],
            ['A-4-14-III', 'Infeksi Virus & Non-Bakteri Lain Berat', 'RI', '3', 3, 5410000],
            // Gagal Jantung / Infark Miokard I-4-12
            ['I-4-12-I', 'Gagal Jantung & Shock Ringan', 'RI', '3', 1, 4120000],
            ['I-4-12-II', 'Gagal Jantung & Shock Sedang', 'RI', '3', 2, 5890000],
            ['I-4-12-III', 'Gagal Jantung & Shock Berat', 'RI', '3', 3, 8640000],
            // Rawat Jalan
            ['Q-5-44-0', 'Penyakit Kronis Kecil Lain-Lain (RJ)', 'RJ', '0', 0, 195000],
            ['Q-5-25-0', 'Prosedur Diagnostik Radiologi / Pencitraan (RJ)', 'RJ', '0', 0, 425000],
            ['N-3-15-0', 'Hemodialisis Rawat Jalan', 'RJ', '0', 0, 980000],
            ['Q-5-18-0', 'Konsultasi & Pemeriksaan Spesialis Rawat Jalan', 'RJ', '0', 0, 185000],
        ];

        foreach ($tariffs as [$code, $desc, $svc, $kelas, $sev, $amount]) {
            TariffReference::updateOrCreate(
                [
                    'inacbg_code' => $code,
                    'service_type' => $svc,
                    'hospital_class' => 'C',
                    'regional' => 1,
                    'kelas_rawat' => $kelas,
                    'severity_level' => $sev,
                ],
                [
                    'description' => $desc,
                    'tariff_amount' => $amount,
                    'effective_year' => 2024,
                    'source_regulation' => 'PMK No. 3 Tahun 2023 (Referensi Lokal)',
                    'is_active' => true,
                ]
            );
        }
    }
}
