<?php

namespace Tests\Feature;

use App\Enums\SystemRole;
use App\Models\AuditLog;
use App\Models\ConsentRecord;
use App\Models\DataRecord;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CorePrivacyModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_system_admin_can_access_user_and_access_management(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@ethicsguard.test')->firstOrFail();
        $regular = User::query()->where('email', 'user@ethicsguard.test')->firstOrFail();

        $this->actingAs($regular)
            ->get(route('ethicsguard.users', ['current_team' => $regular->currentTeam->slug]))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('ethicsguard.users', ['current_team' => $admin->currentTeam->slug]))
            ->assertOk()
            ->assertSee('User & Access Management');
    }

    public function test_system_admin_can_reassign_user_role_and_audit_log_is_created(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@ethicsguard.test')->firstOrFail();
        $regular = User::query()->where('email', 'user@ethicsguard.test')->firstOrFail();

        $this->actingAs($admin);

        Livewire::test('pages::ethicsguard.users')
            ->set("selectedRoles.{$regular->id}", SystemRole::Staff->value)
            ->call('updateUserRole', $regular->id)
            ->assertHasNoErrors();

        $this->assertTrue($regular->fresh()->hasRole(SystemRole::Staff));
        $this->assertDatabaseHas(AuditLog::class, [
            'action' => 'role_updated',
            'module' => 'Access Control',
            'subject_id' => $regular->id,
        ]);
    }

    public function test_regular_user_can_record_and_withdraw_consent_without_overwriting_history(): void
    {
        $this->seed(DatabaseSeeder::class);

        $regular = User::query()->where('email', 'user@ethicsguard.test')->firstOrFail();
        $this->actingAs($regular);

        Livewire::test('pages::ethicsguard.consents')
            ->set('purpose', 'Accessibility & Medical Accommodation')
            ->set('legalBasis', 'consent')
            ->set('decision', 'granted')
            ->set('notes', 'Testing consent grant')
            ->call('submitConsent')
            ->assertHasNoErrors();

        $granted = ConsentRecord::query()
            ->where('user_id', $regular->id)
            ->where('purpose', 'Accessibility & Medical Accommodation')
            ->where('status', 'granted')
            ->firstOrFail();

        Livewire::test('pages::ethicsguard.consents')
            ->call('withdrawConsent', $granted->id);

        $this->assertDatabaseHas(ConsentRecord::class, [
            'id' => $granted->id,
            'status' => 'granted',
        ]);

        $this->assertDatabaseHas(ConsentRecord::class, [
            'user_id' => $regular->id,
            'purpose' => 'Accessibility & Medical Accommodation',
            'status' => 'withdrawn',
        ]);
    }

    public function test_data_governance_is_restricted_from_regular_user_and_writable_by_staff(): void
    {
        $this->seed(DatabaseSeeder::class);

        $regular = User::query()->where('email', 'user@ethicsguard.test')->firstOrFail();
        $staff = User::query()->where('email', 'staff@ethicsguard.test')->firstOrFail();

        $this->actingAs($regular)
            ->get(route('ethicsguard.data-governance', ['current_team' => $regular->currentTeam->slug]))
            ->assertForbidden();

        $this->actingAs($staff)
            ->get(route('ethicsguard.data-governance', ['current_team' => $staff->currentTeam->slug]))
            ->assertOk()
            ->assertSee('Governed Data Records');

        Livewire::test('pages::ethicsguard.data-governance')
            ->set('title', 'Alumni Contact Registry')
            ->set('dataCategory', 'Personal Information')
            ->set('classification', 'confidential')
            ->set('legalBasis', 'legitimate_interest')
            ->set('responsibleDepartment', 'Alumni Relations')
            ->set('retentionPeriod', '5 years')
            ->set('purpose', 'Institutional alumni engagement and announcements.')
            ->call('createRecord')
            ->assertHasNoErrors();

        $this->assertDatabaseHas(DataRecord::class, [
            'title' => 'Alumni Contact Registry',
            'classification' => 'confidential',
        ]);
    }
}
