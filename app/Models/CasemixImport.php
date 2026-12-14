<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CasemixImport extends Model
{
    protected $fillable = [
        'user_id',
        'parser_profile_id',
        'batch_code',
        'original_filename',
        'stored_path',
        'file_hash',
        'file_size',
        'detected_encoding',
        'detected_delimiter',
        'detected_format',
        'detected_version',
        'record_structure',
        'header_columns',
        'preview_rows',
        'mapping_override',
        'status',
        'progress_percent',
        'total_rows',
        'processed_rows',
        'failed_rows',
        'error_summary',
        'ai_executive_summary',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'header_columns' => 'array',
            'preview_rows' => 'array',
            'mapping_override' => 'array',
            'error_summary' => 'array',
            'ai_executive_summary' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parserProfile(): BelongsTo
    {
        return $this->belongsTo(ParserProfile::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(CasemixClaim::class, 'import_id');
    }

    public function riskAssessments(): HasMany
    {
        return $this->hasMany(ClaimRiskAssessment::class, 'import_id');
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(ClaimRecommendation::class, 'import_id');
    }

    public function financialAnalyses(): HasMany
    {
        return $this->hasMany(ClaimFinancialAnalysis::class, 'import_id');
    }

    public function optimizationStrategies(): HasMany
    {
        return $this->hasMany(ClaimOptimizationStrategy::class, 'import_id');
    }

    public function actionPlans(): HasMany
    {
        return $this->hasMany(ClaimActionPlan::class, 'import_id');
    }

    /**
     * Ringkasan dataset TXT aktif lintas seluruh modul untuk banner navigasi dan preview upload.
     *
     * @return array<string, mixed>
     */
    public static function activeModuleStats(): array
    {
        $imports = static::with(['user', 'parserProfile'])
            ->withCount('claims')
            ->orderBy('id')
            ->get();

        $totalClaims = CasemixClaim::count();
        $riCount = CasemixClaim::where('jenis_pelayanan', 'RI')->count();
        $rjCount = CasemixClaim::where('jenis_pelayanan', 'RJ')->count();
        $totalInacbg = (float) CasemixClaim::sum('tarif_inacbg');
        $totalRs = (float) CasemixClaim::sum('tarif_rs');

        return [
            'imports' => $imports,
            'filenames' => $imports->pluck('original_filename')->filter()->implode(', '),
            'total_claims' => $totalClaims,
            'ri_count' => $riCount,
            'rj_count' => $rjCount,
            'total_inacbg' => $totalInacbg,
            'total_rs' => $totalRs,
            'net_diff' => $totalInacbg - $totalRs,
            'recommendations_count' => ClaimRecommendation::count(),
            'risk_high_count' => ClaimRiskAssessment::whereIn('risk_category', ['TINGGI', 'SANGAT_TINGGI'])->count(),
            'frag_red_count' => FragmentationVisit::where('status_color', 'red')->count(),
            'purif_issues' => ClaimPurification::where('purification_status', '!=', 'BERSIH')->count(),
            'purif_holidays' => ClaimPurification::where('is_holiday_sep', true)->count(),
            'dpjp_count' => CasemixClaim::whereNotNull('dpjp_name')->where('dpjp_name', '!=', '')->distinct('dpjp_name')->count('dpjp_name'),
        ];
    }
}
