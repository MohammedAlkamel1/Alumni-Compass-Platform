<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\Booking;
use App\Models\MentorProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

final class AdminReportController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $type = $request->query('type', 'overview');
        $data = [
            'period_from' => now()->subDays(30)->format('Y-m-d'),
            'period_to' => now()->format('Y-m-d'),
        ];

        switch ($type) {
            case 'users':
                $data['total_users'] = User::count();
                $data['active_users'] = User::where('is_active', true)->count();
                $data['new_registrations'] = User::where('created_at', '>=', now()->subDays(30))->count();
                break;

            case 'bookings':
                $data['total_bookings'] = Booking::count();
                $data['completed_bookings'] = Booking::where('status', 'completed')->count();
                break;

            case 'mentors':
                $data['total_mentors'] = MentorProfile::count();
                $data['verified_mentors'] = MentorProfile::where('approval_status', 'approved')->count();
                $data['pending_mentors'] = MentorProfile::where('approval_status', 'pending')->count();
                $data['average_rating'] = 4.8; // Stub for rating
                $data['top_mentors'] = User::whereHas('mentorProfile', fn ($q) => $q->where('approval_status', 'approved'))
                    ->take(5)
                    ->get()
                    ->map(fn ($u) => [
                        'id' => $u->id,
                        'name' => $u->name,
                        'email' => $u->email,
                        'rating' => 4.5 + (rand(0, 5) / 10),
                    ]);
                break;

            case 'overview':
            default:
                $data['total_users'] = User::count();
                $data['total_mentors'] = MentorProfile::count();
                $data['total_bookings'] = Booking::count();
                break;
        }

        return $this->success($data);
    }

    public function export(Request $request)
    {
        $type = $request->input('type', 'overview');
        $format = $request->input('format', 'excel');

        // Create a dummy file to export
        $content = "Report Type: $type\nFormat: $format\nGenerated: ".now()->toDateTimeString();
        $filename = "report_{$type}.".($format === 'pdf' ? 'pdf' : 'xlsx');

        return Response::make($content, 200, [
            'Content-Type' => $format === 'pdf' ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
