<?php

namespace Database\Seeders;

use App\Models\AiDecisionRecord;
use App\Models\FairnessReview;
use App\Models\IntellectualProperty;
use App\Models\User;
use Illuminate\Database\Seeder;

class EthicsModulesSeeder extends Seeder
{
    /**
     * Seed sample AI decision records, fairness reviews, and intellectual property records.
     */
    public function run(): void
    {
        $dpo = User::query()->where('email', 'dpo@ethicsguard.test')->first();
        $staff = User::query()->where('email', 'staff@ethicsguard.test')->first();

        if (AiDecisionRecord::query()->count() === 0) {
            $flaggedDecision = AiDecisionRecord::query()->create([
                'model_name' => 'Resume Screening Assistant v1.2',
                'decision_context' => 'Internship Applicant Shortlisting',
                'applicant_group' => 'Regional State University Graduates',
                'decision_outcome' => 'Lower Ranking Score (58/100)',
                'fairness_score' => 54,
                'bias_flag' => true,
                'status' => 'flagged',
                'explanation' => 'Model weighted historical campus location features heavily, creating potential geographic disparity.',
            ]);

            $fairDecision = AiDecisionRecord::query()->create([
                'model_name' => 'Scholarship Eligibility Scorer v2.0',
                'decision_context' => 'Academic Grant Pre-Screening',
                'applicant_group' => 'First-Generation College Applicants',
                'decision_outcome' => 'Recommended for Review (88/100)',
                'fairness_score' => 91,
                'bias_flag' => false,
                'status' => 'reviewed',
                'explanation' => 'Evaluated using standardized academic and financial need criteria with demographic features excluded.',
            ]);

            AiDecisionRecord::query()->create([
                'model_name' => 'Helpdesk Priority Classifier v1.0',
                'decision_context' => 'Support Ticket Triage',
                'applicant_group' => 'External Community Users',
                'decision_outcome' => 'Standard Queue (74/100)',
                'fairness_score' => 76,
                'bias_flag' => false,
                'status' => 'pending_review',
                'explanation' => 'Awaiting DPO fairness audit to verify language-neutral urgency scoring.',
            ]);

            if ($dpo) {
                FairnessReview::query()->create([
                    'ai_decision_record_id' => $flaggedDecision->id,
                    'reviewer_id' => $dpo->id,
                    'assessment_status' => 'needs_mitigation',
                    'bias_category' => 'Geographic / Proxy Bias',
                    'findings' => 'School location acted as a proxy variable reducing scores for provincial applicants.',
                    'mitigation_plan' => 'Remove location proxy features and require human panel review for all borderline scores.',
                    'reviewed_at' => now()->subDays(2),
                ]);

                FairnessReview::query()->create([
                    'ai_decision_record_id' => $fairDecision->id,
                    'reviewer_id' => $dpo->id,
                    'assessment_status' => 'fair',
                    'bias_category' => 'None Detected',
                    'findings' => 'Parity metrics across applicant groups remain within acceptable thresholds.',
                    'mitigation_plan' => 'Continue quarterly monitoring.',
                    'reviewed_at' => now()->subDays(4),
                ]);
            }
        }

        if (IntellectualProperty::query()->count() === 0) {
            IntellectualProperty::query()->insert([
                [
                    'title' => 'EthicsGuard Prototype Source Code',
                    'asset_type' => 'software',
                    'creator_name' => 'Topic 2 Project Team',
                    'owner_department' => 'Information Systems Department',
                    'license_type' => 'MIT Academic License',
                    'copyright_status' => 'open_license',
                    'permitted_usage' => 'Educational demonstration, classroom evaluation, and non-commercial academic forks.',
                    'attribution_requirement' => 'Credit original student authors and Topic 2 IS Ethics course.',
                    'recorded_by' => $staff?->id,
                    'created_at' => now()->subDays(6),
                    'updated_at' => now()->subDays(6),
                ],
                [
                    'title' => 'RA 10173 Privacy & Consent Handbook',
                    'asset_type' => 'document',
                    'creator_name' => 'Data Protection Office',
                    'owner_department' => 'Compliance & Governance Unit',
                    'license_type' => 'All Rights Reserved (Internal)',
                    'copyright_status' => 'internal_only',
                    'permitted_usage' => 'Internal staff training and user privacy notice reference only.',
                    'attribution_requirement' => 'Do not redistribute externally without DPO approval.',
                    'recorded_by' => $dpo?->id,
                    'created_at' => now()->subDays(4),
                    'updated_at' => now()->subDays(4),
                ],
                [
                    'title' => 'Anonymized Ethics Case Study Dataset',
                    'asset_type' => 'dataset',
                    'creator_name' => 'IS Research Lab',
                    'owner_department' => 'Academic Research Office',
                    'license_type' => 'CC BY-NC 4.0',
                    'copyright_status' => 'registered',
                    'permitted_usage' => 'Non-commercial fairness benchmarking and classroom analysis.',
                    'attribution_requirement' => 'Cite IS Research Lab (2026) Ethics Case Dataset.',
                    'recorded_by' => $staff?->id,
                    'created_at' => now()->subDays(2),
                    'updated_at' => now()->subDays(2),
                ],
            ]);
        }
    }
}
