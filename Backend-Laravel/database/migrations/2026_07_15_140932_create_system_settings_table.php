<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('group')->default('general');
            $table->timestamps();
        });

        DB::table('system_settings')->insert([
            // General
            ['key' => 'app_name',                   'value' => 'Alumni Compass',                    'group' => 'general',       'created_at' => now(), 'updated_at' => now()],
            ['key' => 'site_name',                   'value' => 'Alumni Compass',                    'group' => 'general',       'created_at' => now(), 'updated_at' => now()],
            ['key' => 'site_description',            'value' => 'Connecting graduates with mentors', 'group' => 'general',       'created_at' => now(), 'updated_at' => now()],
            ['key' => 'platform_description',        'value' => 'Connecting graduates with mentors', 'group' => 'general',       'created_at' => now(), 'updated_at' => now()],
            ['key' => 'maintenance_mode',            'value' => '0',                                 'group' => 'general',       'created_at' => now(), 'updated_at' => now()],
            ['key' => 'allow_registrations',         'value' => '1',                                 'group' => 'general',       'created_at' => now(), 'updated_at' => now()],
            ['key' => 'max_mentees_per_mentor',      'value' => '5',                                 'group' => 'general',       'created_at' => now(), 'updated_at' => now()],
            ['key' => 'session_duration_minutes',    'value' => '60',                                'group' => 'general',       'created_at' => now(), 'updated_at' => now()],
            ['key' => 'enable_mentor_verification',  'value' => '1',                                 'group' => 'general',       'created_at' => now(), 'updated_at' => now()],
            // SMTP
            ['key' => 'smtp_host',                   'value' => 'smtp.mailtrap.io',                  'group' => 'email',         'created_at' => now(), 'updated_at' => now()],
            ['key' => 'smtp_port',                   'value' => '587',                               'group' => 'email',         'created_at' => now(), 'updated_at' => now()],
            ['key' => 'smtp_username',               'value' => '',                                  'group' => 'email',         'created_at' => now(), 'updated_at' => now()],
            ['key' => 'smtp_password',               'value' => '',                                  'group' => 'email',         'created_at' => now(), 'updated_at' => now()],
            ['key' => 'from_email',                  'value' => 'noreply@alumnicompass.app',          'group' => 'email',         'created_at' => now(), 'updated_at' => now()],
            ['key' => 'from_name',                   'value' => 'Alumni Compass',                    'group' => 'email',         'created_at' => now(), 'updated_at' => now()],
            // Notifications
            ['key' => 'email_notifications',         'value' => '1',                                 'group' => 'notifications', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'email_enabled',               'value' => '1',                                 'group' => 'notifications', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'push_notifications',          'value' => '0',                                 'group' => 'notifications', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'push_enabled',                'value' => '0',                                 'group' => 'notifications', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'frequency',                   'value' => 'realtime',                          'group' => 'notifications', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
};
