<?php

namespace App\Services\Casemix;

use App\Models\CasemixClaim;
use App\Models\ClaimFinancialAnalysis;
use App\Models\TariffReference;
use Illuminate\Support\Collection;

class RevenueOptimizationEngine
{
    public function analyzeClaim(
        CasemixClaim $claim,
        array $analysisResult,
        Collection $tariffLookup
    ): ClaimFinancialAnalysis {
        $currentClaimValue = (float) $claim->claim_value;
        if ($currentClaimValue <= 0) {
            $currentClaimValue = (float) $claim->tarif_inacbg;
        }

        $approvedValue = $claim->claim_status === 'approved'
            ? ((float) $claim->approved_value > 0 ? (float) $claim->approved_value : $currentClaimValue)
            : (float) $claim->approved_value;

        $actualPendingValue = $claim->claim_status === 'pending_actual' ? $currentClaimValue : 0.0;
        $rejectedValue = $claim->claim_status === 'rejected' ? $currentClaimValue : 0.0;

        // Calculate official verified potential only from reference tariffs / documented recommendations
        $potentialAfterVerification = 0.0;
        $basisNotes = [];
        $reviewType = 'Verifikasi Standar';

        $recs = $claim->recommendations()->get();
        $maxVerifiedImpact = (float) ($recs->max('financial_impact') ?? 0);

        if ($maxVerifiedImpact > 0) {
            $potentialAfterVerification = $maxVerifiedImpact;
            $basisNotes[] = 'Selisih tarif resmi INA-CBG terhadap level severity/grouping yang terindikasi di data TXT (wajib konfirmasi rekam medis).';
        }

        // Check if actual pending / disputed can be recovered after document completion
        $recoverablePending = $actualPendingValue > 0 ? $actualPendingValue : 0.0;
        $potentialRevenueLoss = $actualPendingValue + $rejectedValue;

        if ($claim->claim_status === 'submitted' && $claim->riskAssessment && $claim->riskAssessment->pending_risk_score >= 61) {
            $potentialRevenueLoss += round($currentClaimValue * 0.25, 2);
            $basisNotes[] = 'Estimasi eksposur risiko pending tinggi (25% nilai klaim) apabila berkas penunjang tidak dilengkapi.';
        }

        if ($potentialAfterVerification > 0) {
            $potentialRevenueLoss += $potentialAfterVerification;
        }

        // Determine specific review type
        $issueTypes = $recs->pluck('issue_type')->implode(' ');
        if (str_contains($issueTypes, 'prosedur')) {
            $reviewType = 'Laporan Operasi & Tindakan';
        } elseif (str_contains($issueTypes, 'severity') || str_contains($issueTypes, 'grouping')) {
            $reviewType = 'Re-Grouping INA-CBG & Coder';
        } elseif (str_contains($issueTypes, 'undercoding') || str_contains($issueTypes, 'komplikasi')) {
            $reviewType = 'Klarifikasi Dokter (DPJP) & Lab';
        } elseif (str_contains($issueTypes, 'resume')) {
            $reviewType = 'Kelengkapan Resume Medis';
        } elseif ((float) $claim->tarif_rs > (float) $claim->tarif_inacbg * 1.3 && (float) $claim->tarif_inacbg > 0) {
            $reviewType = 'Review Coder, Lab & Radiologi';
        }

        // 3 Scenarios (do NOT blindly treat RS tariff gap as recoverable revenue!)
        $conservative = round(($potentialAfterVerification * 0.35) + ($recoverablePending * 0.50), 2);
        $moderate = round(($potentialAfterVerification * 0.65) + ($recoverablePending * 0.75), 2);
        $potentialVerified = round($potentialAfterVerification + $recoverablePending, 2);

        $tariffGap = (float) $claim->tarif_inacbg - (float) $claim->tarif_rs;

        if (empty($basisNotes)) {
            $basisNotes[] = 'Berdasarkan tarif INA-CBG resmi pada TXT dan referensi PMK 3/2023. Selisih tarif RS tidak dihitung otomatis sebagai potensi kenaikan klaim.';
        }

        return ClaimFinancialAnalysis::create([
            'claim_id' => $claim->id,
            'import_id' => $claim->import_id,
            'current_claim_value' => $currentClaimValue,
            'approved_value' => $approvedValue,
            'actual_pending_value' => $actualPendingValue,
            'rejected_value' => $rejectedValue,
            'potential_revenue_loss' => round($potentialRevenueLoss, 2),
            'conservative_optimization' => $conservative,
            'moderate_optimization' => $moderate,
            'potential_after_verification' => $potentialVerified,
            'tariff_gap' => round($tariffGap, 2),
            'recommended_review_type' => $reviewType,
            'basis_notes' => implode(' ', $basisNotes),
        ]);
    }
}
