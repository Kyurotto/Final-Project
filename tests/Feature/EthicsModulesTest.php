<?php

namespace Tests\Feature;

use App\Models\AiDecisionRecord;
use App\Models\AuditLog;
use App\Models\FairnessReview;
use App\Models\IntellectualProperty;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EthicsModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_ai_fairness_access_and_dpo_review_workflow(): void
    {
        $this->seed(DatabaseSeeder::class);

        $regular = User::query()->where('email', 'user@ethicsguard.test')->firstOrFail();
        $dpo = User::query()->where('email', 'dpo@ethicsguard.test')->firstOrFail();

        $this->actingAs($regular)
            ->get(route('ethicsguard.ai-fairness', ['current_team' => $regular->currentTeam->slug]))
            ->assertForbidden();

        $this->actingAs($dpo)
            ->get(route('ethicsguard.ai-fairness', ['current_team' => $dpo->currentTeam->slug]))
            ->assertOk()
            ->assertSee('AI Bias & Accountability');

        $decision = AiDecisionRecord::query()->firstOrFail();

        Livewire::test('pages::ethicsguard.ai-fairness')
            ->set('selectedDecisionId', $decision->id)
            ->set('assessmentStatus', 'needs_mitigation')
            ->set('biasCategory', 'Sampling Bias')
            ->set('findings', 'Observed lower approval rate for rural applicants.')
            ->set('mitigationPlan', 'Rebalance training sample and require human sign-off.')
            ->call('submitReview')
            ->assertHasNoErrors();

        $this->assertDatabaseHas(FairnessReview::class, [
            'ai_decision_record_id' => $decision->id,
            'reviewer_id' => $dpo->id,
            'assessment_status' => 'needs_mitigation',
        ]);

        $this->assertDatabaseHas(AuditLog::class, [
            'action' => 'ai_fairness_reviewed',
            'module' => 'AI Fairness',
        ]);
    }

    public function test_intellectual_property_access_and_staff_creation(): void
    {
        $this->seed(DatabaseSeeder::class);

        $regular = User::query()->where('email', 'user@ethicsguard.test')->firstOrFail();
        $staff = User::query()->where('email', 'staff@ethicsguard.test')->firstOrFail();

        $this->actingAs($regular)
            ->get(route('ethicsguard.ip', ['current_team' => $regular->currentTeam->slug]))
            ->assertForbidden();

        $this->actingAs($staff)
            ->get(route('ethicsguard.ip', ['current_team' => $staff->currentTeam->slug]))
            ->assertOk()
            ->assertSee('Intellectual Property Management');

        Livewire::test('pages::ethicsguard.intellectual-property')
            ->set('title', 'Campus Privacy Training Slides')
            ->set('assetType', 'media')
            ->set('creatorName', 'EthicsGuard Team')
            ->set('ownerDepartment', 'Information Systems')
            ->set('licenseType', 'CC BY 4.0')
            ->set('copyrightStatus', 'open_license')
            ->set('permittedUsage', 'Internal and academic seminar presentations.')
            ->set('attributionRequirement', 'Credit EthicsGuard Team')
            ->call('createAsset')
            ->assertHasNoErrors();

        $this->assertDatabaseHas(IntellectualProperty::class, [
            'title' => 'Campus Privacy Training Slides',
            'asset_type' => 'media',
        ]);
    }
}
