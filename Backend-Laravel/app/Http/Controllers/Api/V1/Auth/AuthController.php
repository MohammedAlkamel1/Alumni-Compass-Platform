<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\Auth\LoginRequest;
use App\Http\Requests\Api\Auth\RegisterRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\Auth\TokenService;
use App\Services\Notification\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class AuthController extends BaseApiController
{
    public function __construct(
        private readonly TokenService $tokenService,
        private readonly NotificationService $notifications
    ) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::query()->create([
            'name'     => $request->string('name')->toString(),
            'email'    => $request->string('email')->toString(),
            'password' => $request->string('password')->toString(),
        ]);

        $roleSlug = $request->string('role')->toString() ?: 'student';
        $role     = Role::query()->firstOrCreate(
            ['slug' => $roleSlug],
            ['name' => ucfirst($roleSlug)]
        );
        $user->roles()->syncWithoutDetaching([$role->id]);

        $tokenPayload = $this->tokenService->issueToken($user, deviceName: 'register', remember: false);

        $user->loadMissing(['mentorProfile', 'profile']);

        // Welcome notification
        $this->notifications->create(
            userId: $user->id,
            type:   'system',
            title:  'Welcome to Alumni Compass!',
            body:   "Hello {$user->name}, your account has been created successfully. Complete your profile to get started.",
            data:   ['url' => '/profile']
        );

        return $this->success(
            data: [
                'user'           => array_merge(
                    $user->only(['id', 'name', 'email']),
                    [
                        'mentor_profile' => $user->mentorProfile,
                        'profile'        => $user->profile,
                    ]
                ),
                'roles'          => $user->roles()->pluck('slug'),
                'profile'        => $user->profile,
                'mentor_profile' => $user->mentorProfile,
                'auth'           => $tokenPayload,
            ],
            message: 'Registration successful.'
        );
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()->where('email', $request->string('email')->toString())->first();

        if (! $user || ! Hash::check($request->string('password')->toString(), $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid credentials.'],
            ]);
        }

        $tokenPayload = $this->tokenService->issueToken(
            $user,
            $request->string('device_name')->toString() ?: 'login',
            (bool) $request->boolean('remember')
        );

        $user->loadMissing(['mentorProfile', 'profile']);

        return $this->success(
            data: [
                'user'           => array_merge(
                    $user->only(['id', 'name', 'email']),
                    [
                        'mentor_profile' => $user->mentorProfile,
                        'profile'        => $user->profile,
                    ]
                ),
                'roles'          => $user->roles()->pluck('slug'),
                'profile'        => $user->profile,
                'mentor_profile' => $user->mentorProfile,
                'auth'           => $tokenPayload,
            ],
            message: 'Login successful.'
        );
    }

    public function me(): JsonResponse
    {
        /** @var User $user */
        $user = request()->user();
        $user->load(['mentorProfile', 'profile']);

        return $this->success(
            data: [
                'user'           => array_merge(
                    $user->only(['id', 'name', 'email']),
                    [
                        'mentor_profile' => $user->mentorProfile,
                        'profile'        => $user->profile,
                    ]
                ),
                'roles'          => $user->roles()->pluck('slug'),
                'profile'        => $user->profile,
                'mentor_profile' => $user->mentorProfile,
            ]
        );
    }

    public function logout(): JsonResponse
    {
        $header = request()->header('Authorization', '');
        $token  = str_starts_with($header, 'Bearer ') ? substr($header, 7) : '';

        if ($token !== '') {
            $this->tokenService->revokeCurrentToken($token);
        }

        return $this->success(message: 'Logout successful.');
    }
}
