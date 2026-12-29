<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\MentorDiscovery;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\MentorDiscovery\MentorIndexRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class MentorDiscoveryController extends BaseApiController
{
    public function index(MentorIndexRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $perPage = (int) ($validated['per_page'] ?? 15);
        $sort = $validated['sort'] ?? 'relevance';

        $query = User::query()
            ->select('users.*')
            ->with([
                'profile',
                'mentorProfile',
                'skills:id,name,slug',
            ])
            ->whereHas('roles', fn (Builder $q): Builder => $q->where('slug', 'mentor'))
            ->whereHas('profile', fn (Builder $q): Builder => $q->where('is_public', true)->orWhereNull('is_public'))
            ->whereHas('mentorProfile', function (Builder $q) use ($validated): Builder {
                $q->where('approval_status', 'approved');

                if (isset($validated['min_years_experience'])) {
                    $q->where('years_experience', '>=', (int) $validated['min_years_experience']);
                }

                if (isset($validated['max_hourly_rate_cents'])) {
                    $q->where('hourly_rate_cents', '<=', (int) $validated['max_hourly_rate_cents']);
                }

                if (array_key_exists('accepting_new_mentees', $validated)) {
                    $q->where('accepting_new_mentees', (bool) $validated['accepting_new_mentees']);
                }

                return $q;
            });

        if (! empty($validated['q'])) {
            $keyword = mb_strtolower(trim((string) $validated['q']));
            $query->where(function (Builder $q) use ($keyword): void {
                $q->where(\Illuminate\Support\Facades\DB::raw('LOWER(users.name)'), 'like', "%{$keyword}%")
                    ->orWhereHas('profile', function (Builder $profileQ) use ($keyword): void {
                        $profileQ->where(\Illuminate\Support\Facades\DB::raw('LOWER(headline)'), 'like', "%{$keyword}%")
                            ->orWhere(\Illuminate\Support\Facades\DB::raw('LOWER(bio)'), 'like', "%{$keyword}%")
                            ->orWhere(\Illuminate\Support\Facades\DB::raw('LOWER(university)'), 'like', "%{$keyword}%")
                            ->orWhere(\Illuminate\Support\Facades\DB::raw('LOWER(current_company)'), 'like', "%{$keyword}%")
                            ->orWhere(\Illuminate\Support\Facades\DB::raw('LOWER(current_role)'), 'like', "%{$keyword}%");
                    })
                    ->orWhereHas('skills', function (Builder $skillQ) use ($keyword): void {
                        $skillQ->where(\Illuminate\Support\Facades\DB::raw('LOWER(name)'), 'like', "%{$keyword}%")
                            ->orWhere(\Illuminate\Support\Facades\DB::raw('LOWER(slug)'), 'like', "%{$keyword}%");
                    });
            });
        }

        if (! empty($validated['country']) || ! empty($validated['city'])) {
            $query->whereHas('profile', function (Builder $q) use ($validated): void {
                if (! empty($validated['country'])) {
                    $q->where('country', $validated['country']);
                }
                if (! empty($validated['city'])) {
                    $q->where('city', $validated['city']);
                }
            });
        }

        if (! empty($validated['skills'])) {
            $skills = $validated['skills'];
            $query->whereHas('skills', fn (Builder $q): Builder => $q->whereIn('slug', $skills));
        }

        if (isset($validated['day_of_week'])) {
            $query->whereHas('mentorAvailabilities', function (Builder $q) use ($validated): Builder {
                return $q->where('day_of_week', (int) $validated['day_of_week'])
                    ->where('is_active', true);
            });
        }

        $this->applySort($query, $sort);

        $paginator = $query->paginate($perPage);

        $items = collect($paginator->items())->map(function (User $user): array {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'headline' => $user->profile?->headline,
                'bio' => $user->profile?->bio,
                'country' => $user->profile?->country,
                'city' => $user->profile?->city,
                'completion_score' => $user->profile?->completion_score,
                'skills' => $user->skills->pluck('slug'),
                'mentor_profile' => $user->mentorProfile?->only([
                    'years_experience',
                    'hourly_rate_cents',
                    'currency',
                    'accepting_new_mentees',
                ]),
            ];
        });

        return $this->success(
            data: $items,
            meta: [
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'last_page' => $paginator->lastPage(),
                ],
            ]
        );
    }

    public function show(User $user): JsonResponse
    {
        $user->loadMissing(['roles', 'profile', 'mentorProfile', 'skills', 'mentorAvailabilities']);

        $isMentor = $user->roles()->where('slug', 'mentor')->exists();
        $isVisible = $user->profile?->is_public && $user->mentorProfile?->approval_status === 'approved';

        if (! $isMentor || ! $isVisible) {
            return $this->error('Mentor not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->success(data: [
            'id' => $user->id,
            'name' => $user->name,
            'headline' => $user->profile?->headline,
            'bio' => $user->profile?->bio,
            'location' => [
                'country' => $user->profile?->country,
                'city' => $user->profile?->city,
                'timezone' => $user->profile?->timezone,
            ],
            'skills' => $user->skills->map(fn ($skill): array => [
                'name' => $skill->name,
                'slug' => $skill->slug,
                'proficiency' => $skill->pivot?->proficiency,
            ]),
            'mentor_profile' => $user->mentorProfile?->only([
                'years_experience',
                'hourly_rate_cents',
                'currency',
                'max_mentees',
                'accepting_new_mentees',
            ]),
            'availability' => $user->mentorAvailabilities
                ->where('is_active', true)
                ->values()
                ->map(fn ($slot): array => [
                    'day_of_week' => $slot->day_of_week,
                    'start_time' => $slot->start_time,
                    'end_time' => $slot->end_time,
                    'timezone' => $slot->timezone,
                ]),
        ]);
    }

    private function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'experience' => $query
                ->join('mentor_profiles', 'mentor_profiles.user_id', '=', 'users.id')
                ->orderByDesc('mentor_profiles.years_experience')
                ->orderBy('users.id')
                ->select('users.*'),
            'price_low' => $query
                ->join('mentor_profiles', 'mentor_profiles.user_id', '=', 'users.id')
                ->orderBy('mentor_profiles.hourly_rate_cents')
                ->select('users.*'),
            'price_high' => $query
                ->join('mentor_profiles', 'mentor_profiles.user_id', '=', 'users.id')
                ->orderByDesc('mentor_profiles.hourly_rate_cents')
                ->select('users.*'),
            'recent' => $query->orderByDesc('users.created_at'),
            default => $query->orderByDesc('users.id'),
        };
    }

    public function students(\Illuminate\Http\Request $request): JsonResponse
    {
        /** @var User $mentor */
        $mentor = $request->user();

        $students = User::query()
            ->select('users.*')
            ->join('bookings', 'bookings.mentee_user_id', '=', 'users.id')
            ->where('bookings.mentor_user_id', $mentor->id)
            ->distinct()
            ->with(['profile'])
            ->get();

        $items = $students->map(function (User $student) use ($mentor): array {
            $sessionsCompleted = \App\Models\Booking::query()
                ->where('mentor_user_id', $mentor->id)
                ->where('mentee_user_id', $student->id)
                ->where('status', 'completed')
                ->count();

            $lastSession = \App\Models\Booking::query()
                ->where('mentor_user_id', $mentor->id)
                ->where('mentee_user_id', $student->id)
                ->whereIn('status', ['confirmed', 'completed'])
                ->orderByDesc('starts_at')
                ->first();

            return [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'avatar' => $student->profile?->avatar_url,
                'avatar_url' => $student->profile?->avatar_url,
                'sessions_completed' => $sessionsCompleted,
                'last_session_date' => $lastSession?->starts_at?->format('Y-m-d'),
            ];
        });

        return $this->success(data: $items);
    }
}
