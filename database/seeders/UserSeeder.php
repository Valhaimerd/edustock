<?php

namespace Database\Seeders;

use App\Models\LoginLog;
use App\Models\Role;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Predictable demo accounts are required for role-based presentation and QA.
        $accounts = [
            ['Administrator', 'admin', 'admin@edustock.local', Role::ADMIN],
            ['Inventory Staff', 'staff', 'staff@edustock.local', Role::INVENTORY_STAFF],
            ['Borrower User', 'borrower', 'borrower@edustock.local', Role::BORROWER],
            ['Auditor Viewer', 'auditor', 'auditor@edustock.local', Role::AUDITOR],
        ];

        foreach ($accounts as [$name, $username, $email, $roleCode]) {
            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'username' => $username,
                    'email_verified_at' => now(),
                    'password' => Hash::make('Password123!'),
                    'status' => User::STATUS_ACTIVE,
                    'primary_role_code' => $roleCode,
                    'failed_login_count' => 0,
                    'mfa_enabled' => $roleCode === Role::ADMIN,
                    'row_version' => 1,
                ]
            );

            $role = Role::where('code', $roleCode)->firstOrFail();
            $user->roles()->syncWithoutDetaching([
                $role->id => ['assigned_at' => now()],
            ]);

            LoginLog::create([
                'user_id' => $user->id,
                'email_attempted' => $email,
                'status' => 'success',
                'ip_address' => '127.0.0.1',
                'user_agent' => 'EduStock Seeder',
                'reason' => 'Seeded demo login history',
            ]);

            UserSession::create([
                'user_id' => $user->id,
                'session_id' => 'seeded-'.Str::slug($username).'-session',
                'ip_address' => '127.0.0.1',
                'user_agent' => 'EduStock Seeder',
                'last_activity_at' => now(),
                'metadata_json' => ['purpose' => 'demo session tracking'],
            ]);
        }
    }
}
