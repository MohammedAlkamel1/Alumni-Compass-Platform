<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('headline', 150)->nullable();
            $table->text('bio')->nullable();
            $table->string('university', 150)->nullable();
            $table->unsignedSmallInteger('graduation_year')->nullable();
            $table->string('current_company', 150)->nullable();
            $table->string('current_role', 150)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('timezone', 64)->nullable();
            $table->string('avatar_url')->nullable();
            $table->string('linkedin_url')->nullable();
            $table->string('github_url')->nullable();
            $table->string('website_url')->nullable();
            $table->string('faculty', 150)->nullable();
            $table->string('department', 150)->nullable();
            $table->text('career_goal')->nullable();
            $table->string('target_job', 150)->nullable();
            $table->json('skills')->nullable();
            $table->string('languages', 255)->nullable();
            $table->string('preferred_meeting_type', 50)->nullable();
            $table->boolean('is_public')->default(true);
            $table->unsignedTinyInteger('completion_score')->default(0);
            $table->timestamps();

            $table->index(['country', 'city']);
            $table->index('is_public');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
