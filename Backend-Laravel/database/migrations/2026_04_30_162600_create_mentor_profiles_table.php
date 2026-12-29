<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mentor_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('years_experience')->default(0);
            $table->unsignedInteger('hourly_rate_cents')->nullable();
            $table->char('currency', 3)->default('USD');
            $table->unsignedTinyInteger('max_mentees')->default(0);
            $table->boolean('accepting_new_mentees')->default(false);
            $table->string('approval_status', 30)->default('pending');
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['accepting_new_mentees', 'approval_status'], 'mentor_profiles_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mentor_profiles');
    }
};
