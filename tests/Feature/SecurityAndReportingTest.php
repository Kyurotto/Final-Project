<?php

namespace Tests\Feature;

use App\Models\AccessLog;
use App\Models\AuditLog;
use App\Models\PrivacyIncident;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityAndReportingTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_user_can_submit_incident_and_cannot_investigate(): void
    {
        $this->seed(DatabaseSeeder::class);

        $regular = User::query()->where('email', 'user@ethicsguard.test')->firstOrFail();

        $this->actingAs($regular)
            ->get(route('ethicsguard.incidents', ['current_team' => $regular->currentTeam->slug]))
            ->assertOk()
            ->assertSee('Privacy Incident Reporting');

        Livewire::test('pages::ethicsguard.incidents')
            ->set('title', 'Unexpected Profile Visibility')
            ->set('category', 'unauthorized_access')
            ->set('severity', 'high')
            ->set('description', 'Sample complaint submitted by regular user.')
            ->call('submitIncident')
            ->assertHasNoErrors();

        $incident = PrivacyIncident::query()->where('title', 'Unexpected Profile Visibility')->firstOrFail();

        $this->assertSame($regular->id, $incident->reporter_id);
        $this->assertSame('pending', $incident->status);

        Livewire::test('pages::ethicsguard.incidents')
            ->set("incidentStatuses.{$incident->id}", 'resolved')
            ->call('updateIncident', $incident->id)
            ->assertForbidden();
    }

    public function test_security_officer_can_investigate_incident_and_view_access_logs(): void
    {
        $this->seed(DatabaseSeeder::class);

        $security = User::query()->where('email', 'security@ethicsguard.test')->firstOrFail();
        $incident = PrivacyIncident::query()->firstOrFail();

        $this->actingAs($security);

        Livewire::test('pages::ethicsguard.incidents')
            ->set("incidentStatuses.{$incident->id}", 'resolved')
            ->set("resolutionNotes.{$incident->id}", 'Verified session logs and closed incident.')
            ->call('updateIncident', $incident->id)
            ->assertHasNoErrors();

        $this->assertSame('resolved', $incident->fresh()->status);
        $this->assertDatabaseHas(AuditLog::class, [
            'action' => 'incident_updated',
            'module' => 'Privacy Incidents',
        ]);

        $this->get(route('ethicsguard.reports', ['current_team' => $security->currentTeam->slug]))
            ->assertOk()
            ->assertSee('Reports & Audit Logs');
    }

    public function test_unauthorized_access_attempt_is_logged_in_access_logs(): void
    {
        $this->seed(DatabaseSeeder::class);

        $regular = User::query()->where('email', 'user@ethicsguard.test')->firstOrFail();

        $this->actingAs($regular)
            ->get(route('ethicsguard.reports', ['current_team' => $regular->currentTeam->slug]))
            ->assertForbidden();

        $this->assertDatabaseHas(AccessLog::class, [
            'user_id' => $regular->id,
            'outcome' => 'denied',
        ]);
    }
}
