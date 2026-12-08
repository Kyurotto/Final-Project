<?php

namespace Database\Seeders;

use App\Models\AccessLog;
use App\Models\User;
use Illuminate\Database\Seeder;

class SecurityModulesSeeder extends Seeder
{
    /**
     * Seed sample access log entries for the IT/Security Officer view.
     */
    public function run(): void
    {
        if (AccessLog::query()->count() > 0) {
            return;
        }

        $admin = User::query()->where('email', 'admin@ethicsguard.test')->first();
        $dpo = User::query()->where('email', 'dpo@ethicsguard.test')->first();
        $security = User::query()->where('email', 'security@ethicsguard.test')->first();
        $regular = User::query()->where('email', 'user@ethicsguard.test')->first();

        AccessLog::query()->insert([
            [
                'user_id' => $admin?->id,
                'resource' => 'User & Access Management',
                'action' => 'view',
                'outcome' => 'allowed',
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
                'created_at' => now()->subDays(2),
                'updated_at' => now()->subDays(2),
            ],
            [
                'user_id' => $dpo?->id,
                'resource' => 'Consent History Registry',
                'action' => 'view',
                'outcome' => 'allowed',
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
                'created_at' => now()->subDay(),
                'updated_at' => now()->subDay(),
            ],
            [
                'user_id' => $regular?->id,
                'resource' => 'Data Governance Registry',
                'action' => 'access_attempt',
                'outcome' => 'denied',
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Mozilla/5.0 (Linux; Android 14)',
                'created_at' => now()->subHours(12),
                'updated_at' => now()->subHours(12),
            ],
            [
                'user_id' => $security?->id,
                'resource' => 'Security & Access Logs',
                'action' => 'view',
                'outcome' => 'allowed',
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
                'created_at' => now()->subHours(4),
                'updated_at' => now()->subHours(4),
            ],
        ]);
    }
}
