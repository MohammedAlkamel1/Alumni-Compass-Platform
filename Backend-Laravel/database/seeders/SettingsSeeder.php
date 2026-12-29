<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'app_name' => 'Alumni Compass',
            'site_name' => 'Alumni Compass',
            'site_description' => 'Connecting graduates with mentors.',
            'platform_description' => 'Connecting graduates with mentors and career advisors.',
            'maintenance_mode' => '0',
            'allow_registrations' => '1',
            'max_mentees_per_mentor' => '5',
            'session_duration_minutes' => '60',
            'enable_mentor_verification' => '1',
            'smtp_host' => 'smtp.mailtrap.io',
            'smtp_port' => '587',
            'smtp_username' => '',
            'smtp_password' => '',
            'from_email' => 'noreply@alumnicompass.app',
            'from_name' => 'Alumni Compass',
            'email_notifications' => '1',
            'email_enabled' => '1',
            'push_notifications' => '0',
            'push_enabled' => '0',
            'frequency' => 'realtime',
        ];

        foreach ($settings as $key => $value) {
            SystemSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => $this->groupForKey($key)]
            );
        }
    }

    private function groupForKey(string $key): string
    {
        return match (true) {
            str_starts_with($key, 'smtp_') => 'email',
            str_starts_with($key, 'from_') => 'email',
            in_array($key, ['email_notifications', 'email_enabled', 'push_notifications', 'push_enabled', 'frequency'], true) => 'notifications',
            default => 'general',
        };
    }
}
