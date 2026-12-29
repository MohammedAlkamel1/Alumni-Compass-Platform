<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skills', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('mentor_skill', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('mentor_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('proficiency')->nullable();
            $table->timestamps();

            $table->unique(['mentor_user_id', 'skill_id']);
            $table->index(['skill_id', 'mentor_user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mentor_skill');
        Schema::dropIfExists('skills');
    }
};
