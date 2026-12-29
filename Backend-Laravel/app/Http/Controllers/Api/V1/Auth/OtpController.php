<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\Auth\IssueOtpRequest;
use App\Http\Requests\Api\Auth\VerifyOtpRequest;
use App\Models\User;
use App\Services\Auth\OtpService;
use Illuminate\Http\JsonResponse;

final class OtpController extends BaseApiController
{
    public function __construct(private readonly OtpService $otpService) {}

    public function issue(IssueOtpRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $purpose = $request->string('purpose')->toString();
        $channel = $request->string('channel')->toString() ?: 'email';
        $otp = $this->otpService->issue($user, $purpose, $channel);

        return $this->success(
            data: [
                'purpose' => $purpose,
                'channel' => $channel,
                'expires_in_seconds' => 600,
                // Temporary exposure for development; remove in production integrations.
                'otp_code' => config('app.debug') ? $otp : null,
            ],
            message: 'OTP issued successfully.'
        );
    }

    public function verify(VerifyOtpRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->otpService->verify(
            $user,
            $request->string('purpose')->toString(),
            $request->string('code')->toString()
        );

        return $this->success(message: 'OTP verified successfully.');
    }
}
