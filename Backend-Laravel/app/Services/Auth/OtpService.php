<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class OtpService
{
    public function issue(User $user, string $purpose, string $channel = 'email'): string
    {
        $otpCode = (string) random_int(100000, 999999);

        OtpCode::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('verified_at')
            ->delete();

        OtpCode::query()->create([
            'user_id' => $user->id,
            'purpose' => $purpose,
            'channel' => $channel,
            'code_hash' => hash('sha256', $otpCode),
            'expires_at' => now()->addMinutes(10),
        ]);

        return $otpCode;
    }

    public function verify(User $user, string $purpose, string $code): void
    {
        $record = OtpCode::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('verified_at')
            ->latest('id')
            ->first();

        if (! $record || $record->expires_at->isPast()) {
            throw ValidationException::withMessages(['code' => ['OTP expired or invalid.']]);
        }

        if ($record->attempts >= 5) {
            throw ValidationException::withMessages(['code' => ['OTP attempts exceeded.']]);
        }

        if (! hash_equals($record->code_hash, hash('sha256', $code))) {
            $record->increment('attempts');
            throw ValidationException::withMessages(['code' => ['Incorrect OTP code.']]);
        }

        $record->forceFill(['verified_at' => now()])->save();
    }
}
