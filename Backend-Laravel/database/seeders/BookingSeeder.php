<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\BookingEvent;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class BookingSeeder extends Seeder
{
    public function run(): void
    {
        $mentors = Role::where('slug', 'mentor')->first()->users;
        $students = Role::where('slug', 'student')->first()->users;

        $statuses = ['completed', 'confirmed', 'pending', 'cancelled'];
        
        $agendas = [
            'Discuss career transition to senior Laravel engineer.',
            'Review React state management architecture & hooks.',
            'Deep dive into machine learning pipeline and data prep.',
            'Review penetration testing roadmap and security standards.',
            'Figma design feedback session for local startup app.',
            'Explain FastAPI microservice orchestration and performance.',
            'AWS deployment and CI/CD pipeline troubleshooting.',
            'Discuss graduate options and local developer market trends.',
            'General programming concepts, OOP, and database indexes.',
            'CV structure feedback and preparing for technical interview.',
        ];

        $meetingLinks = [
            'https://zoom.us/j/4929482942',
            'https://meet.google.com/abc-defg-hij',
            'https://zoom.us/j/5839281048',
            'https://meet.google.com/xyz-uvwx-yza',
        ];

        foreach ($students as $sIndex => $student) {
            $numBookings = ($sIndex % 3 === 0) ? 4 : 3;
            
            for ($i = 0; $i < $numBookings; $i++) {
                $mentor = $mentors[($sIndex + $i) % $mentors->count()];
                
                $dayOffset = 180 - (($sIndex * 12 + $i * 15) % 180);
                $startsAt = Carbon::now()->subDays($dayOffset)->setTime(rand(9, 17), 0, 0);
                $endsAt = $startsAt->copy()->addHour();
                
                $status = $statuses[($sIndex + $i) % count($statuses)];
                
                if ($startsAt->isFuture() && ($status === 'completed' || $status === 'cancelled')) {
                    $startsAt = Carbon::now()->subDays(rand(1, 60))->setTime(rand(9, 17), 0, 0);
                    $endsAt = $startsAt->copy()->addHour();
                }
                
                if ($status === 'pending' && $startsAt->isPast()) {
                    $startsAt = Carbon::now()->addDays(rand(1, 30))->setTime(rand(9, 17), 0, 0);
                    $endsAt = $startsAt->copy()->addHour();
                }

                $createdAt = $startsAt->copy()->subDays(rand(2, 7));
                $confirmedAt = ($status !== 'pending') ? $createdAt->copy()->addHours(rand(1, 12)) : null;
                $cancelledAt = ($status === 'cancelled') ? $createdAt->copy()->addHours(rand(12, 36)) : null;
                $completedAt = ($status === 'completed') ? $endsAt : null;
                
                $cancelledBy = ($status === 'cancelled') ? (($sIndex % 2 === 0) ? $student->id : $mentor->id) : null;
                
                $hourlyRate = $mentor->mentorProfile->hourly_rate_cents ?? 5000;

                $booking = Booking::create([
                    'mentor_user_id' => $mentor->id,
                    'mentee_user_id' => $student->id,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'status' => $status,
                    'cancelled_by' => $cancelledBy,
                    'meeting_provider' => ($status === 'pending' || $status === 'cancelled') ? null : (($sIndex % 2 === 0) ? 'Zoom' : 'Google Meet'),
                    'meeting_link' => ($status === 'pending' || $status === 'cancelled') ? null : $meetingLinks[($sIndex + $i) % count($meetingLinks)],
                    'agenda' => $agendas[($sIndex + $i) % count($agendas)],
                    'mentor_notes' => ($status === 'completed') ? 'Great session. Discussed advanced patterns and recommended resource books.' : null,
                    'price_cents' => $hourlyRate,
                    'currency' => 'USD',
                    'confirmed_at' => $confirmedAt,
                    'cancelled_at' => $cancelledAt,
                    'completed_at' => $completedAt,
                    'created_at' => $createdAt,
                    'updated_at' => ($status === 'completed') ? $completedAt : (($status === 'cancelled') ? $cancelledAt : ($confirmedAt ?? $createdAt)),
                ]);

                BookingEvent::create([
                    'booking_id' => $booking->id,
                    'actor_user_id' => $student->id,
                    'event_type' => 'created',
                    'payload' => ['agenda' => $booking->agenda],
                    'created_at' => $createdAt,
                ]);

                if ($confirmedAt) {
                    BookingEvent::create([
                        'booking_id' => $booking->id,
                        'actor_user_id' => $mentor->id,
                        'event_type' => 'confirmed',
                        'payload' => ['confirmed_at' => $confirmedAt],
                        'created_at' => $confirmedAt,
                    ]);
                }

                if ($cancelledAt) {
                    BookingEvent::create([
                        'booking_id' => $booking->id,
                        'actor_user_id' => $cancelledBy,
                        'event_type' => 'cancelled',
                        'payload' => ['cancelled_at' => $cancelledAt, 'reason' => 'Schedule conflict.'],
                        'created_at' => $cancelledAt,
                    ]);
                }

                if ($completedAt) {
                    BookingEvent::create([
                        'booking_id' => $booking->id,
                        'actor_user_id' => $mentor->id,
                        'event_type' => 'completed',
                        'payload' => ['completed_at' => $completedAt],
                        'created_at' => $completedAt,
                    ]);
                }
            }
        }
    }
}
