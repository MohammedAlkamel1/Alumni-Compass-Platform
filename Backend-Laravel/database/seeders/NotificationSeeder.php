<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();
        
        $types = [
            [
                'type' => 'booking_confirmed',
                'title' => 'Booking Confirmed',
                'body' => 'Your mentorship session booking has been successfully confirmed.',
                'url' => '/bookings'
            ],
            [
                'type' => 'mentor_approved',
                'title' => 'Profile Verification Status',
                'body' => 'Your profile information has been reviewed and verified by our system administrator.',
                'url' => '/profile'
            ],
            [
                'type' => 'new_message',
                'title' => 'New Direct Message',
                'body' => 'You have received a new message regarding your upcoming discussion.',
                'url' => '/messages'
            ],
            [
                'type' => 'recommendation_updated',
                'title' => 'AI Recommendations Updated',
                'body' => 'Your personalized profile matched-mentor recommendations have been updated.',
                'url' => '/recommendations'
            ],
        ];

        foreach ($users as $uIndex => $user) {
            foreach ($types as $tIndex => $t) {
                $dayOffset = 180 - (($uIndex * 5 + $tIndex * 25) % 180);
                $sentAt = Carbon::now()->subDays($dayOffset)->subMinutes(rand(10, 500));
                
                $isRead = ($uIndex + $tIndex) % 3 !== 0;
                $readAt = $isRead ? $sentAt->copy()->addMinutes(rand(5, 120)) : null;

                UserNotification::create([
                    'user_id' => $user->id,
                    'type' => $t['type'],
                    'channel' => 'in_app',
                    'title' => $t['title'],
                    'body' => $t['body'],
                    'data' => ['url' => $t['url'], 'trigger_index' => $tIndex],
                    'is_read' => $isRead,
                    'read_at' => $readAt,
                    'sent_at' => $sentAt,
                    'created_at' => $sentAt,
                    'updated_at' => $readAt ?? $sentAt,
                ]);
            }
        }
    }
}
