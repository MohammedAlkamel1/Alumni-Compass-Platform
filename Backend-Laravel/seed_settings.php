<?php

use Illuminate\Support\Facades\DB;

$settings = [
    ['key' => 'app_name',                  'value' => 'Alumni Compass',                    'group' => 'general'],
    ['key' => 'platform_description',      'value' => 'Connecting graduates with mentors', 'group' => 'general'],
    ['key' => 'max_mentees_per_mentor',    'value' => '5',                                 'group' => 'general'],
    ['key' => 'session_duration_minutes',  'value' => '60',                                'group' => 'general'],
    ['key' => 'enable_mentor_verification', 'value' => '1',                                 'group' => 'general'],
    ['key' => 'smtp_host',                 'value' => 'smtp.mailtrap.io',                  'group' => 'email'],
    ['key' => 'smtp_port',                 'value' => '587',                               'group' => 'email'],
    ['key' => 'smtp_username',             'value' => '',                                  'group' => 'email'],
    ['key' => 'smtp_password',             'value' => '',                                  'group' => 'email'],
    ['key' => 'from_email',                'value' => 'noreply@alumnicompass.app',          'group' => 'email'],
    ['key' => 'from_name',                 'value' => 'Alumni Compass',                    'group' => 'email'],
    ['key' => 'email_enabled',             'value' => '1',                                 'group' => 'notifications'],
    ['key' => 'push_enabled',              'value' => '0',                                 'group' => 'notifications'],
    ['key' => 'frequency',                 'value' => 'realtime',                          'group' => 'notifications'],
];

foreach ($settings as $setting) {
    DB::table('system_settings')->updateOrInsert(
        ['key' => $setting['key']],
        array_merge($setting, ['created_at' => now(), 'updated_at' => now()])
    );
}

echo "Settings seeded successfully.\n";
