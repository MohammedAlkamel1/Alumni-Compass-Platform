<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AdminAuditLog;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class AuditSeeder extends Seeder
{
    public function run(): void
    {
        $admins = Role::where('slug', 'admin')->first()->users;
        $student = Role::where('slug', 'student')->first()->users->first();
        $mentor = Role::where('slug', 'mentor')->first()->users->first();

        $actionsPool = [
            ['action' => 'login', 'target_type' => null, 'target_id' => null, 'note' => 'Admin login success'],
            ['action' => 'approve_mentor', 'target_type' => 'user', 'target_id' => $mentor->id, 'note' => 'Approved mentor application'],
            ['action' => 'reject_mentor', 'target_type' => 'user', 'target_id' => $mentor->id, 'note' => 'Rejected mentor application'],
            ['action' => 'delete_user', 'target_type' => 'user', 'target_id' => $student->id, 'note' => 'Deleted inactive user profile'],
            ['action' => 'update_settings', 'target_type' => 'system_setting', 'target_id' => null, 'note' => 'Updated global SMTP configurations'],
            ['action' => 'view_reports', 'target_type' => 'report', 'target_id' => null, 'note' => 'Generated student-mentor engagement reports'],
            ['action' => 'purge_cache', 'target_type' => 'system', 'target_id' => null, 'note' => 'Cleared application cache'],
        ];

        foreach ($admins as $index => $admin) {
            for ($a = 0; $a < 10; $a++) {
                $action = $actionsPool[($index + $a) % count($actionsPool)];
                $dayOffset = 180 - (($index * 20 + $a * 15) % 180);
                $createdAt = Carbon::now()->subDays($dayOffset)->subMinutes(rand(1, 1440));

                AdminAuditLog::create([
                    'actor_user_id' => $admin->id,
                    'action' => $action['action'],
                    'target_type' => $action['target_type'],
                    'target_id' => $action['target_id'],
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                    'metadata' => ['note' => $action['note'], 'sequence' => $a],
                    'created_at' => $createdAt,
                ]);
            }
        }
    }
}
