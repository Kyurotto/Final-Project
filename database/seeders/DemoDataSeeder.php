<?php

namespace Database\Seeders;

use App\Actions\Teams\CreateTeam;
use App\Enums\SystemRole;
use App\Models\AuditLog;
use App\Models\ConsentRecord;
use App\Models\DataRecord;
use App\Models\PrivacyIncident;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    /**
     * Seed the five demo accounts and sample EthicsGuard records.
     */
    public function run(CreateTeam $createTeam): void
    {
        $demoAccounts = [
            [
                'name' => 'Elena Reyes',
                'email' => 'admin@ethicsguard.test',
                'role' => SystemRole::SystemAdmin,
            ],
            [
                'name' => 'Marco Santos',
                'email' => 'dpo@ethicsguard.test',
                'role' => SystemRole::Dpo,
            ],
            [
                'name' => 'Carlo Mendoza',
                'email' => 'security@ethicsguard.test',
                'role' => SystemRole::SecurityOfficer,
            ],
            [
                'name' => 'Ana Villanueva',
                'email' => 'staff@ethicsguard.test',
                'role' => SystemRole::Staff,
            ],
            [
                'name' => 'Juan Dela Cruz',
                'email' => 'user@ethicsguard.test',
                'role' => SystemRole::RegularUser,
            ],
        ];

        $usersByRole = [];

        foreach ($demoAccounts as $account) {
            $user = User::query()->updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => 'password',
                    'email_verified_at' => now(),
                ],
            );

            if (! $user->currentTeam) {
                $createTeam->handle($user, 'EthicsGuard Workspace', isPersonal: true);
            }

            $user->syncSystemRoles([$account['role']]);
            $usersByRole[$account['role']->value] = $user;
        }

        if (DataRecord::query()->count() === 0) {
            DataRecord::query()->insert([
                [
                    'title' => 'Student & Employee Directory',
                    'data_category' => 'Personal Information',
                    'classification' => 'confidential',
                    'legal_basis' => 'contract',
                    'purpose' => 'Institutional identity verification and directory administration.',
                    'responsible_department' => 'Human Resources & Registrar',
                    'retention_period' => '5 years after separation',
                    'owner_id' => $usersByRole[SystemRole::Staff->value]->id,
                    'status' => 'active',
                    'created_at' => now()->subDays(10),
                    'updated_at' => now()->subDays(10),
                ],
                [
                    'title' => 'User Consent & Privacy Preferences',
                    'data_category' => 'Consent Metadata',
                    'classification' => 'internal',
                    'legal_basis' => 'legal_obligation',
                    'purpose' => 'Maintain auditable RA 10173 consent history and withdrawal timestamps.',
                    'responsible_department' => 'Data Protection Office',
                    'retention_period' => '7 years',
                    'owner_id' => $usersByRole[SystemRole::Dpo->value]->id,
                    'status' => 'active',
                    'created_at' => now()->subDays(8),
                    'updated_at' => now()->subDays(8),
                ],
                [
                    'title' => 'Health & Medical Accommodation Records',
                    'data_category' => 'Sensitive Personal Information',
                    'classification' => 'sensitive_personal',
                    'legal_basis' => 'consent',
                    'purpose' => 'Support accessibility and medical leave requests under strict access control.',
                    'responsible_department' => 'Wellness & Compliance Unit',
                    'retention_period' => '3 years after resolution',
                    'owner_id' => $usersByRole[SystemRole::Dpo->value]->id,
                    'status' => 'active',
                    'created_at' => now()->subDays(5),
                    'updated_at' => now()->subDays(5),
                ],
            ]);
        }

        if (ConsentRecord::query()->count() === 0) {
            ConsentRecord::query()->insert([
                [
                    'user_id' => $usersByRole[SystemRole::RegularUser->value]->id,
                    'purpose' => 'Account Processing & Service Notifications',
                    'legal_basis' => 'consent',
                    'status' => 'granted',
                    'privacy_notice_version' => 'v1.0',
                    'consented_at' => now()->subDays(6),
                    'withdrawn_at' => null,
                    'ip_address' => '127.0.0.1',
                    'notes' => 'Initial consent provided during onboarding.',
                    'created_at' => now()->subDays(6),
                    'updated_at' => now()->subDays(6),
                ],
                [
                    'user_id' => $usersByRole[SystemRole::RegularUser->value]->id,
                    'purpose' => 'Optional Research & Analytics',
                    'legal_basis' => 'consent',
                    'status' => 'withdrawn',
                    'privacy_notice_version' => 'v1.0',
                    'consented_at' => now()->subDays(6),
                    'withdrawn_at' => now()->subDays(2),
                    'ip_address' => '127.0.0.1',
                    'notes' => 'User opted out of optional analytics.',
                    'created_at' => now()->subDays(2),
                    'updated_at' => now()->subDays(2),
                ],
                [
                    'user_id' => $usersByRole[SystemRole::Staff->value]->id,
                    'purpose' => 'Internal Governance Communications',
                    'legal_basis' => 'legitimate_interest',
                    'status' => 'granted',
                    'privacy_notice_version' => 'v1.0',
                    'consented_at' => now()->subDays(9),
                    'withdrawn_at' => null,
                    'ip_address' => '127.0.0.1',
                    'notes' => 'Acknowledged staff privacy notice.',
                    'created_at' => now()->subDays(9),
                    'updated_at' => now()->subDays(9),
                ],
            ]);
        }

        if (PrivacyIncident::query()->count() === 0) {
            PrivacyIncident::query()->insert([
                [
                    'reporter_id' => $usersByRole[SystemRole::RegularUser->value]->id,
                    'assigned_to' => $usersByRole[SystemRole::Dpo->value]->id,
                    'title' => 'Unrecognized Export Request Alert',
                    'category' => 'unauthorized_access',
                    'severity' => 'high',
                    'status' => 'investigating',
                    'description' => 'Sample report: A regular user noticed an unexpected data export notification and requested DPO review.',
                    'resolution_notes' => 'IT/Security Officer reviewing session logs.',
                    'occurred_at' => now()->subDays(3),
                    'resolved_at' => null,
                    'created_at' => now()->subDays(3),
                    'updated_at' => now()->subDays(1),
                ],
                [
                    'reporter_id' => $usersByRole[SystemRole::Staff->value]->id,
                    'assigned_to' => $usersByRole[SystemRole::SecurityOfficer->value]->id,
                    'title' => 'Misdirected Internal Email Attachment',
                    'category' => 'data_breach',
                    'severity' => 'medium',
                    'status' => 'resolved',
                    'description' => 'Sample report: Fictional roster file was sent to an internal colleague without encryption.',
                    'resolution_notes' => 'Recipient confirmed deletion; encryption policy reminder issued.',
                    'occurred_at' => now()->subDays(7),
                    'resolved_at' => now()->subDays(5),
                    'created_at' => now()->subDays(7),
                    'updated_at' => now()->subDays(5),
                ],
            ]);
        }

        if (AuditLog::query()->count() === 0) {
            AuditLog::query()->insert([
                [
                    'user_id' => $usersByRole[SystemRole::SystemAdmin->value]->id,
                    'action' => 'roles_initialized',
                    'module' => 'Access Control',
                    'subject_type' => null,
                    'subject_id' => null,
                    'description' => 'Initialized 5 EthicsGuard system roles and role-based permissions.',
                    'ip_address' => '127.0.0.1',
                    'metadata' => json_encode(['roles_count' => 5]),
                    'created_at' => now()->subDays(10),
                    'updated_at' => now()->subDays(10),
                ],
                [
                    'user_id' => $usersByRole[SystemRole::RegularUser->value]->id,
                    'action' => 'consent_withdrawn',
                    'module' => 'Consent Management',
                    'subject_type' => null,
                    'subject_id' => null,
                    'description' => 'Regular User withdrew consent for Optional Research & Analytics.',
                    'ip_address' => '127.0.0.1',
                    'metadata' => json_encode(['purpose' => 'Optional Research & Analytics']),
                    'created_at' => now()->subDays(2),
                    'updated_at' => now()->subDays(2),
                ],
                [
                    'user_id' => $usersByRole[SystemRole::Dpo->value]->id,
                    'action' => 'incident_assigned',
                    'module' => 'Privacy Incidents',
                    'subject_type' => null,
                    'subject_id' => null,
                    'description' => 'DPO opened investigation on Unrecognized Export Request Alert.',
                    'ip_address' => '127.0.0.1',
                    'metadata' => json_encode(['severity' => 'high']),
                    'created_at' => now()->subDays(1),
                    'updated_at' => now()->subDays(1),
                ],
            ]);
        }
    }
}
