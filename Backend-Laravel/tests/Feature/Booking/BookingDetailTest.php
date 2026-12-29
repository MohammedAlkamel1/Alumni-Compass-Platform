<?php

namespace Tests\Feature\Booking;

use App\Models\Booking;
use App\Models\Profile;
use App\Models\Role;
use App\Models\User;
use App\Services\Auth\TokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_requests_to_booking_details_are_rejected(): void
    {
        $mentor = User::factory()->create();
        $student = User::factory()->create();
        $booking = Booking::factory()->create([
            'mentor_user_id' => $mentor->id,
            'mentee_user_id' => $student->id,
        ]);

        $response = $this->getJson("/api/v1/bookings/{$booking->id}");

        $response->assertStatus(401);
    }

    public function test_non_participant_users_cannot_access_booking_details(): void
    {
        $mentor = User::factory()->create();
        $student = User::factory()->create();
        $booking = Booking::factory()->create([
            'mentor_user_id' => $mentor->id,
            'mentee_user_id' => $student->id,
        ]);

        // Create an unrelated user
        $unrelatedUser = User::factory()->create();
        $tokenService = app(TokenService::class);
        $tokenData = $tokenService->issueToken($unrelatedUser);

        $response = $this->withHeader('Authorization', 'Bearer ' . $tokenData['token'])
            ->getJson("/api/v1/bookings/{$booking->id}");

        $response->assertStatus(403);
    }

    public function test_participants_can_retrieve_booking_details(): void
    {
        $mentorRole = Role::firstOrCreate(['name' => 'Mentor', 'slug' => 'mentor']);
        $studentRole = Role::firstOrCreate(['name' => 'Student', 'slug' => 'student']);

        $mentor = User::factory()->create(['name' => 'Dr. Smith']);
        $mentor->roles()->attach($mentorRole->id);
        Profile::factory()->create([
            'user_id' => $mentor->id,
            'avatar_url' => 'https://example.com/smith.jpg'
        ]);

        $student = User::factory()->create(['name' => 'Alice Doe']);
        $student->roles()->attach($studentRole->id);
        Profile::factory()->create([
            'user_id' => $student->id,
            'avatar_url' => 'https://example.com/alice.jpg'
        ]);

        $booking = Booking::factory()->create([
            'mentor_user_id' => $mentor->id,
            'mentee_user_id' => $student->id,
            'status' => 'confirmed',
            'agenda' => 'Career Guidance',
            'meeting_link' => 'https://meet.google.com/abc',
            'starts_at' => now(),
            'ends_at' => now()->addHour(),
        ]);

        $tokenService = app(TokenService::class);
        
        // 1. Verify Mentor can view details
        $mentorToken = $tokenService->issueToken($mentor);
        $response = $this->withHeader('Authorization', 'Bearer ' . $mentorToken['token'])
            ->getJson("/api/v1/bookings/{$booking->id}");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $booking->id)
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.agenda', 'Career Guidance')
            ->assertJsonPath('data.meeting_link', 'https://meet.google.com/abc')
            ->assertJsonPath('data.mentor.name', 'Dr. Smith')
            ->assertJsonPath('data.mentor.avatar', 'https://example.com/smith.jpg')
            ->assertJsonPath('data.mentee.name', 'Alice Doe')
            ->assertJsonPath('data.mentee.avatar', 'https://example.com/alice.jpg');

        // 2. Verify Student can view details
        $studentToken = $tokenService->issueToken($student);
        $response = $this->withHeader('Authorization', 'Bearer ' . $studentToken['token'])
            ->getJson("/api/v1/bookings/{$booking->id}");

        $response->assertStatus(200)
            ->assertJsonPath('success', true);
    }
}
