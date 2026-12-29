<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class TokenService
{
    public function issueToken(User $user, string $deviceName = 'auth_token', bool $remember = false): array
    {
        $plainTextToken = Str::random(64);
        $expiresAt = $remember ? now()->addDays(30) : now()->addDay();

        $token = ApiToken::query()->create([
            'user_id' => $user->id,
            'name' => $deviceName,
            'token_hash' => hash('sha256', $plainTextToken),
            'expires_at' => $expiresAt,
        ]);

        return [
            'token' => $plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->expires_at,
        ];
    }

    public function resolveUserFromToken(?string $plainTextToken): ?User
    {
        if (! $plainTextToken) {
            return null;
        }

        $tokenHash = hash('sha256', $plainTextToken);

        $token = ApiToken::query()
            ->where('token_hash', $tokenHash)
            ->where(function ($query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->first();

        if (! $token) {
            return null;
        }

        $token->forceFill(['last_used_at' => Carbon::now()])->save();

        return $token->user;
    }

    public function revokeCurrentToken(string $plainTextToken): void
    {
        ApiToken::query()->where('token_hash', hash('sha256', $plainTextToken))->delete();
    }
}
