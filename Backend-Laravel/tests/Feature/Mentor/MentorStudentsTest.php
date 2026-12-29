<?php

namespace Tests\Feature\Mentor;

use App\Models\Booking;
use App\Models\Profile;
use App\Models\Role;
use App\Models\User;
use App\Services\Auth\TokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MentorStudentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $response = $this->getJson('/api/v1/mentors/me/students');

        $response->assertStatus(401);
    }

    public function test_non_mentor_users_cannot_access_mentor_students(): void
    {
        $studentRole = Role::firstOrCreate(['name' => 'Student', 'slug' => 'student']);
        $user = User::factory()->create();
        $user->roles()->attach($studentRole->id);

        $tokenService = app(TokenService::class);
        $tokenData = $tokenService->issueToken($user);

        $response = $this->withHeader('Authorization', 'Bearer ' . $tokenData['token'])
            ->getJson('/api/v1/mentors/me/students');

        $response->assertStatus(403);
    }

    public function test_mentors_can_list_their_students(): void
    {
        // Setup roles
        $mentorRole = Role::firstOrCreate(['name' => 'Mentor', 'slug' => 'mentor']);
        $studentRole = Role::firstOrCreate(['name' => 'Student', 'slug' => 'student']);

        // Create Mentor
        $mentor = User::factory()->create();
        $mentor->roles()->attach($mentorRole->id);

        // Create Student 1
        $student1 = User::factory()->create(['name' => 'John Doe', 'email' => 'john@example.com']);
        $student1->roles()->attach($studentRole->id);
        Profile::factory()->create([
            'user_id' => $student1->id,
            'avatar_url' => 'https://example.com/john.jpg'
        ]);

        // Create Student 2
        $student2 = User::factory()->create(['name' => 'Jane Smith', 'email' => 'jane@example.com']);
        $student2->roles()->attach($studentRole->id);
        Profile::factory()->create([
            'user_id' => $student2->id,
            'avatar_url' => 'https://example.com/jane.jpg'
        ]);

        // Create Bookings
        // Student 1: 2 completed bookings
        Booking::factory()->create([
            'mentor_user_id' => $mentor->id,
            'mentee_user_id' => $student1->id,
            'status' => 'completed',
            'starts_at' => now()->subDays(2),
        ]);
        Booking::factory()->create([
            'mentor_user_id' => $mentor->id,
            'mentee_user_id' => $student1->id,
            'status' => 'completed',
            'starts_at' => now()->subDays(1),
        ]);

        // Student 2: 1 confirmed booking
        Booking::factory()->create([
            'mentor_user_id' => $mentor->id,
            'mentee_user_id' => $student2->id,
            'status' => 'confirmed',
            'starts_at' => now()->subDays(3),
        ]);

        // Get authentication token
        $tokenService = app(TokenService::class);
        $tokenData = $tokenService->issueToken($mentor);

        // Make Request
        $response = $this->withHeader('Authorization', 'Bearer ' . $tokenData['token'])
            ->getJson('/api/v1/mentors/me/students');

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $data = $response->json('data');

        $this->assertCount(2, $data);

        // Verify Student 1 Data
        $john = collect($data)->firstWhere('name', 'John Doe');
        $this->assertNotNull($john);
        $this->assertEquals('john@example.com', $john['email']);
        $this->assertEquals('https://example.com/john.jpg', $john['avatar']);
        $this->assertEquals(2, $john['sessions_completed']);
        $this->assertEquals(now()->subDays(1)->format('Y-m-d'), $john['last_session_date']);

        // Verify Student 2 Data
        $jane = collect($data)->firstWhere('name', 'Jane Smith');
        $this->assertNotNull($jane);
        $this->assertEquals('jane@example.com', $jane['email']);
        $this->assertEquals('https://example.com/jane.jpg', $jane['avatar']);
        $this->assertEquals(0, $jane['sessions_completed']);
        $this->assertEquals(now()->subDays(3)->format('Y-m-d'), $jane['last_session_date']);
    }
}
