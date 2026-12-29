<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AnalyticsSnapshot;
use App\Models\Booking;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class AnalyticsSeeder extends Seeder
{
    public function run(): void
    {
        $totalUsers = User::count();
        $totalMentors = Role::where('slug', 'mentor')->first()->users()->count();
        $totalStudents = Role::where('slug', 'student')->first()->users()->count();
        
        $completedBookings = Booking::where('status', 'completed')->count();
        $cancelledBookings = Booking::where('status', 'cancelled')->count();
        $pendingBookings = Booking::where('status', 'pending')->count();
        $confirmedBookings = Booking::where('status', 'confirmed')->count();

        $metrics = [
            ['metric_key' => 'users.total', 'metric_value' => $totalUsers, 'dimension' => ['type' => 'all']],
            ['metric_key' => 'mentors.total', 'metric_value' => $totalMentors, 'dimension' => ['type' => 'all']],
            ['metric_key' => 'students.total', 'metric_value' => $totalStudents, 'dimension' => ['type' => 'all']],
            ['metric_key' => 'bookings.completed', 'metric_value' => $completedBookings, 'dimension' => ['status' => 'completed']],
            ['metric_key' => 'bookings.cancelled', 'metric_value' => $cancelledBookings, 'dimension' => ['status' => 'cancelled']],
            ['metric_key' => 'bookings.pending', 'metric_value' => $pendingBookings, 'dimension' => ['status' => 'pending']],
            ['metric_key' => 'bookings.confirmed', 'metric_value' => $confirmedBookings, 'dimension' => ['status' => 'confirmed']],
            ['metric_key' => 'requests.ai', 'metric_value' => 90, 'dimension' => ['type' => 'ai']],
            ['metric_key' => 'dashboard.kpis', 'metric_value' => 92.5, 'dimension' => ['nps' => 88]],
        ];

        for ($m = 5; $m >= 0; $m--) {
            $recordedAt = Carbon::now()->subMonths($m);
            foreach ($metrics as $metric) {
                $value = $metric['metric_value'];
                if (is_numeric($value)) {
                    $value = (int) round($value * (1 - ($m * 0.15)));
                }

                AnalyticsSnapshot::create([
                    'metric_key' => $metric['metric_key'],
                    'dimension' => $metric['dimension'],
                    'metric_value' => $value,
                    'recorded_at' => $recordedAt,
                ]);
            }
        }
    }
}
