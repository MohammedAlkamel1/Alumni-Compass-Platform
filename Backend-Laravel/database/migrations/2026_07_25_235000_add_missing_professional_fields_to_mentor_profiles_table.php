<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mentor_profiles', function (Blueprint $table): void {
            $table->string('industry', 150)->nullable()->after('rating');
            $table->json('specializations')->nullable()->after('industry');
            $table->json('certificates')->nullable()->after('specializations');
            $table->json('session_types')->nullable()->after('certificates');
            $table->unsignedInteger('meeting_duration')->nullable()->after('session_types');
            $table->json('mentoring_topics')->nullable()->after('meeting_duration');
            $table->string('preferred_communication', 100)->nullable()->after('mentoring_topics');
        });
    }

    public function down(): void
    {
        Schema::table('mentor_profiles', function (Blueprint $table): void {
            $table->dropColumn([
                'industry',
                'specializations',
                'certificates',
                'session_types',
                'meeting_duration',
                'mentoring_topics',
                'preferred_communication'
            ]);
        });
    }
};
