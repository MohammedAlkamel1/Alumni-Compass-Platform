<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Profile;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\Profile\UpsertMentorProfileRequest;
use App\Http\Requests\Api\Profile\UpsertProfileRequest;
use App\Models\MentorProfile;
use App\Models\Profile;
use App\Models\User;
use App\Services\Notification\NotificationService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class ProfileController extends BaseApiController
{
    public function __construct(private readonly NotificationService $notifications) {}
    public function me(): JsonResponse
    {
        /** @var User $user */
        $user = request()->user();
        $user->loadMissing(['profile', 'mentorProfile', 'roles']);

        return $this->success(data: $this->buildProfilePayload($user));
    }

    public function upsertProfile(UpsertProfileRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        // Capture previous completion score before update
        $user->loadMissing(['profile', 'mentorProfile', 'roles']);
        $previousScore = $user->profile?->completion_score ?? 0;

        if ($request->has('name')) {
            $user->update(['name' => $request->input('name')]);
        }

        $profile = Profile::query()->updateOrCreate(
            ['user_id' => $user->id],
            $request->validated()
        );

        $score = $this->calculateCompletionScore($user);
        $profile->update(['completion_score' => $score]);

        // Notify user when profile reaches 100% for the first time
        if ($score >= 100 && $previousScore < 100) {
            $this->notifications->create(
                userId: $user->id,
                type:   'system',
                title:  'Profile Complete!',
                body:   'Your profile is 100% complete. You can now access all platform features.',
                data:   ['url' => '/profile']
            );
        }

        return $this->success(
            data: $profile,
            message: 'Profile saved successfully.'
        );
    }

    public function upsertMentorProfile(UpsertMentorProfileRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $isMentor = $user->roles()->where('slug', 'mentor')->exists();
        if (! $isMentor) {
            return $this->error(
                message: 'Only mentor users can manage mentor profile.',
                status: Response::HTTP_FORBIDDEN
            );
        }

        $previousScore = $user->profile?->completion_score ?? 0;

        $mentorProfile = MentorProfile::query()->updateOrCreate(
            ['user_id' => $user->id],
            $request->validated()
        );

        $score = $this->calculateCompletionScore($user);
        if ($user->profile) {
            $user->profile->update(['completion_score' => $score]);
        } else {
            Profile::query()->create([
                'user_id'          => $user->id,
                'completion_score' => $score,
            ]);
        }

        // Notify mentor when profile reaches 100% for the first time
        if ($score >= 100 && $previousScore < 100) {
            $this->notifications->create(
                userId: $user->id,
                type:   'system',
                title:  'Profile Complete!',
                body:   'Your mentor profile is complete. Your application is now under review.',
                data:   ['url' => '/profile']
            );
        }

        return $this->success(
            data: [
                'mentor_profile'   => $mentorProfile,
                'completion_score' => $score,
            ],
            message: 'Mentor profile saved successfully.'
        );
    }

    public function showPublic(User $user): JsonResponse
    {
        $user->loadMissing(['profile', 'mentorProfile', 'roles']);

        if (! $user->profile || ! $user->profile->is_public) {
            return $this->error(
                message: 'Profile not found.',
                status: Response::HTTP_NOT_FOUND
            );
        }

        return $this->success(data: $this->buildProfilePayload($user));
    }

    public function completion(): JsonResponse
    {
        /** @var User $user */
        $user = request()->user();
        $user->loadMissing(['profile', 'mentorProfile', 'roles', 'mentorAvailabilities']);

        $profile = $user->profile;

        $isStudent = $user->roles->contains('slug', 'student');

        if ($isStudent) {
            $fields = [
                'bio'                    => !empty($profile?->bio),
                'university'             => !empty($profile?->university),
                'faculty'                => !empty($profile?->faculty),
                'department'             => !empty($profile?->department),
                'graduation_year'        => !empty($profile?->graduation_year),
                'career_goal'            => !empty($profile?->career_goal),
                'target_job'             => !empty($profile?->target_job),
                'skills'                 => !empty($profile?->skills),
                'languages'              => !empty($profile?->languages),
                'country'                => !empty($profile?->country),
                'city'                   => !empty($profile?->city),
                'preferred_meeting_type' => !empty($profile?->preferred_meeting_type),
            ];
        } else {
            $mentorProfile = $user->mentorProfile;
            $fields = [
                'headline'        => !empty($profile?->headline),
                'bio'             => !empty($profile?->bio),
                'university'      => !empty($profile?->university),
                'graduation_year' => !empty($profile?->graduation_year),
                'current_company' => !empty($profile?->current_company),
                'current_role'    => !empty($profile?->current_role),
                'country'         => !empty($profile?->country),
                'city'            => !empty($profile?->city),
                'timezone'        => !empty($profile?->timezone),
                'avatar_url'      => !empty($profile?->avatar_url),
                'linkedin_url'    => !empty($profile?->linkedin_url),
                'years_experience'=> !empty($mentorProfile?->years_experience),
                'industry'        => !empty($mentorProfile?->industry),
                'specializations' => !empty($mentorProfile?->specializations),
                'skills'          => !empty($profile?->skills),
                'languages'       => !empty($profile?->languages),
                'session_types'   => !empty($mentorProfile?->session_types),
                'meeting_duration'=> !empty($mentorProfile?->meeting_duration),
                'mentoring_topics'=> !empty($mentorProfile?->mentoring_topics),
            ];
        }

        $filled = count(array_filter($fields));
        $score = (int) round(($filled / count($fields)) * 100);

        if ($profile && $profile->completion_score !== $score) {
            $profile->update(['completion_score' => $score]);
        }

        return $this->success(data: [
            'score'         => $score,
            'fields'        => $fields,
            'missing_count' => count(array_filter($fields, fn ($v) => !$v)),
        ]);
    }

    public function uploadAvatar(\Illuminate\Http\Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $path = $request->file('avatar')->store('avatars', 'public');
        $url  = asset('storage/' . $path);

        Profile::query()->updateOrCreate(
            ['user_id' => $user->id],
            ['avatar_url' => $url]
        );

        return $this->success(data: ['avatar_url' => $url], message: 'Avatar uploaded successfully.');
    }

    public function deleteAccount(\Illuminate\Http\Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->tokens()->delete();
        $user->delete();

        return $this->success(message: 'Account deleted successfully.');
    }

    private function calculateCompletionScore(User $user): int
    {
        $user->load(['profile', 'mentorProfile', 'roles', 'mentorAvailabilities']);
        $profile = $user->profile;
        $mentorProfile = $user->mentorProfile;

        $isStudent = $user->roles->contains('slug', 'student');

        if ($isStudent) {
            $fields = [
                'bio'                    => !empty($profile?->bio),
                'university'             => !empty($profile?->university),
                'faculty'                => !empty($profile?->faculty),
                'department'             => !empty($profile?->department),
                'graduation_year'        => !empty($profile?->graduation_year),
                'career_goal'            => !empty($profile?->career_goal),
                'target_job'             => !empty($profile?->target_job),
                'skills'                 => !empty($profile?->skills),
                'languages'              => !empty($profile?->languages),
                'country'                => !empty($profile?->country),
                'city'                   => !empty($profile?->city),
                'preferred_meeting_type' => !empty($profile?->preferred_meeting_type),
            ];
        } else {
            $fields = [
                'headline'        => !empty($profile?->headline),
                'bio'             => !empty($profile?->bio),
                'university'      => !empty($profile?->university),
                'graduation_year' => !empty($profile?->graduation_year),
                'current_company' => !empty($profile?->current_company),
                'current_role'    => !empty($profile?->current_role),
                'country'         => !empty($profile?->country),
                'city'            => !empty($profile?->city),
                'timezone'        => !empty($profile?->timezone),
                'avatar_url'      => !empty($profile?->avatar_url),
                'linkedin_url'    => !empty($profile?->linkedin_url),
                'years_experience'=> !empty($mentorProfile?->years_experience),
                'industry'        => !empty($mentorProfile?->industry),
                'specializations' => !empty($mentorProfile?->specializations),
                'skills'          => !empty($profile?->skills),
                'languages'       => !empty($profile?->languages),
                'session_types'   => !empty($mentorProfile?->session_types),
                'meeting_duration'=> !empty($mentorProfile?->meeting_duration),
                'mentoring_topics'=> !empty($mentorProfile?->mentoring_topics),
            ];
        }

        $filled = count(array_filter($fields));
        return (int) round(($filled / count($fields)) * 100);
    }

    private function buildProfilePayload(User $user): array
    {
        return [
            'user'           => $user->only(['id', 'name', 'email']),
            'roles'          => $user->roles->pluck('slug'),
            'profile'        => $user->profile,
            'mentor_profile' => $user->mentorProfile,
        ];
    }
}
