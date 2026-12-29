<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('mentor_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('mentee_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reschedule_of_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 30)->default('pending');
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('meeting_provider', 50)->nullable();
            $table->text('meeting_link')->nullable();
            $table->text('agenda')->nullable();
            $table->text('mentor_notes')->nullable();
            $table->unsignedInteger('price_cents')->nullable();
            $table->char('currency', 3)->default('USD');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['mentor_user_id', 'starts_at'], 'bookings_mentor_starts_idx');
            $table->index(['mentee_user_id', 'starts_at'], 'bookings_mentee_starts_idx');
            $table->index(['status', 'starts_at'], 'bookings_status_starts_idx');
        });

        Schema::create('booking_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 50);
            $table->json('payload')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['booking_id', 'created_at']);
            $table->index('event_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_events');
        Schema::dropIfExists('bookings');
    }
};
