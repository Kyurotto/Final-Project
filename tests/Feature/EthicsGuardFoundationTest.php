<?php

namespace Tests\Feature;

use App\Enums\SystemPermission;
use App\Enums\SystemRole;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EthicsGuardFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_roles_permissions_and_five_demo_accounts_are_seeded(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@ethicsguard.test')->firstOrFail();
        $dpo = User::query()->where('email', 'dpo@ethicsguard.test')->firstOrFail();
        $security = User::query()->where('email', 'security@ethicsguard.test')->firstOrFail();
        $staff = User::query()->where('email', 'staff@ethicsguard.test')->firstOrFail();
        $regular = User::query()->where('email', 'user@ethicsguard.test')->firstOrFail();

        $this->assertTrue($admin->hasRole(SystemRole::SystemAdmin));
        $this->assertTrue($admin->hasPermission(SystemPermission::ManageUsers));

        $this->assertTrue($dpo->hasRole(SystemRole::Dpo));
        $this->assertTrue($dpo->hasPermission(SystemPermission::ViewAllConsents));
        $this->assertFalse($dpo->hasPermission(SystemPermission::ManageUsers));

        $this->assertTrue($security->hasRole(SystemRole::SecurityOfficer));
        $this->assertTrue($security->hasPermission(SystemPermission::ViewAccessLogs));
        $this->assertFalse($security->hasPermission(SystemPermission::ManageDataGovernance));

        $this->assertTrue($staff->hasRole(SystemRole::Staff));
        $this->assertTrue($staff->hasPermission(SystemPermission::ManageDataGovernance));
        $this->assertFalse($staff->hasPermission(SystemPermission::ViewAllIncidents));

        $this->assertTrue($regular->hasRole(SystemRole::RegularUser));
        $this->assertTrue($regular->hasPermission(SystemPermission::ManageOwnConsent));
        $this->assertFalse($regular->hasPermission(SystemPermission::ViewAllConsents));
        $this->assertFalse($regular->hasPermission(SystemPermission::ViewAuditLogs));
    }

    public function test_newly_registered_user_receives_regular_user_role_and_audit_log(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->post('/register', [
            'name' => 'Maria Clara',
            'email' => 'maria@example.com',
            'password' => 'Yt6!eR4@uK8#sP2xN',
            'password_confirmation' => 'Yt6!eR4@uK8#sP2xN',
        ]);

        $response->assertRedirect();

        $user = User::query()->where('email', 'maria@example.com')->firstOrFail();

        $this->assertTrue($user->hasRole(SystemRole::RegularUser));
        $this->assertDatabaseHas(AuditLog::class, [
            'user_id' => $user->id,
            'action' => 'user_registered',
            'module' => 'Authentication',
        ]);
    }

    public function test_authenticated_user_can_view_ethicsguard_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);

        $dpo = User::query()->where('email', 'dpo@ethicsguard.test')->firstOrFail();

        $response = $this->actingAs($dpo)->get(route('dashboard', ['current_team' => $dpo->currentTeam->slug]));

        $response->assertOk()
            ->assertSee('EthicsGuard Dashboard')
            ->assertSee('Data Protection Officer')
            ->assertSee('Recent System Activities');
    }
}
