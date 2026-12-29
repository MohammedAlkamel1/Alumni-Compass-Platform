<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->string('metric_key', 100);
            $table->json('dimension')->nullable();
            $table->decimal('metric_value', 14, 2)->default(0);
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['metric_key', 'recorded_at'], 'analytics_metric_recorded_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_snapshots');
    }
};
