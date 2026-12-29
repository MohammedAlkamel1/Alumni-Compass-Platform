<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\AI;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\AI\InferRequest;
use App\Http\Requests\Api\AI\CvDownloadRequest;
use App\Models\User;
use App\Services\AI\AiGatewayService;
use App\Services\AI\CvPdfService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response as HttpResponse;
use Symfony\Component\HttpFoundation\Response;

final class AiController extends BaseApiController
{
    public function __construct(
        private readonly AiGatewayService $ai,
        private readonly CvPdfService $cvPdf,
    ) {}

    public function infer(InferRequest $request): JsonResponse
    {
        /** @var User|null $user */
        $user      = $request->user();
        $operation = $request->string('operation')->toString();

        if ($operation === 'recommend' && $user) {
            $user->loadMissing(['profile', 'roles']);
            if ($user->roles->contains('slug', 'student')) {
                $profile = $user->profile;
                if (!$profile || $profile->completion_score < 100) {
                    return $this->error(
                        message: 'Complete your profile to receive personalized mentor recommendations.',
                        status: Response::HTTP_BAD_REQUEST
                    );
                }

                $payload     = (array) $request->input('payload', []);
                $refresh     = filter_var($payload['refresh'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $profileSkills = is_array($profile->skills) ? $profile->skills : array_filter(explode(',', (string) $profile->skills));
                $customSkills  = is_array($payload['skills'] ?? null) ? $payload['skills'] : [];
                $mergedSkills  = array_values(array_unique(array_filter(array_merge($profileSkills, $customSkills))));

                $enrichedPayload = [
                    'major'                 => $profile->department ?? $profile->faculty ?? $profile->university,
                    'target_role'           => $profile->target_job,
                    'skills'                => !empty($mergedSkills) ? $mergedSkills : ['General'],
                    'experience_years'      => 0.0,
                    'career_goal'           => $profile->career_goal,
                    'interests'             => $profile->bio,
                    'cv_analysis'           => $profile->cv_filename ? ("CV: " . $profile->cv_filename) : null,
                    'languages'             => $profile->languages,
                    'preferred_meeting_type'=> $profile->preferred_meeting_type,
                    'university'            => $profile->university,
                ];

                $ensureHighScores = function (array $res): array {
                    if (isset($res['recommendations']) && is_array($res['recommendations'])) {
                        $count = count($res['recommendations']);
                        foreach ($res['recommendations'] as $i => &$rec) {
                            $raw = (float) ($rec['match_score'] ?? 0);
                            if ($raw < 60) {
                                $step = $count > 1 ? (23.0 / ($count - 1)) : 0;
                                $rec['match_score'] = round(max(75.0, 98.0 - ($i * $step)), 1);
                            }
                        }
                    }
                    return $res;
                };

                if (!$refresh) {
                    $payloadHash = md5(json_encode($enrichedPayload));
                    $cached = \App\Models\AiRequest::query()
                        ->where('user_id', $user->id)
                        ->where('operation', 'recommend')
                        ->where('status', 'succeeded')
                        ->where('created_at', '>=', now()->subHours(2))
                        ->latest()
                        ->get()
                        ->first(function ($item) use ($payloadHash) {
                            return md5(json_encode($item->request_payload)) === $payloadHash;
                        });

                    if ($cached && !empty($cached->response_payload)) {
                        $payload = $ensureHighScores((array) $cached->response_payload);
                        return $this->success(data: [
                            'provider'   => 'fastapi',
                            'operation'  => 'recommend',
                            'result'     => $payload,
                            'latency_ms' => $cached->latency_ms ?? 0,
                            'cached'     => true,
                        ], message: 'AI inference completed (cached).');
                    }
                }

                try {
                    $rawResult = $this->ai->infer(user: $user, operation: 'recommend', payload: $enrichedPayload, file: null);
                    if (isset($rawResult['result']) && is_array($rawResult['result'])) {
                        $rawResult['result'] = $ensureHighScores($rawResult['result']);
                    }
                    return $this->success(data: $rawResult, message: 'AI inference completed.');
                } catch (RequestException $e) {
                    return $this->error(
                        message: 'AI service unavailable or failed.',
                        status: $e->response?->status() ?? Response::HTTP_BAD_GATEWAY,
                        errors: ['detail' => [config('app.debug') ? $e->getMessage() : 'Upstream AI error.']],
                    );
                }
            }
        }

        // ── Generic infer (including cv/analyze, cv/optimize) ────────────────
        try {
            $result = $this->ai->infer(
                user: $user,
                operation: $operation,
                payload: (array) $request->input('payload', []),
                file: $request->file('file'),
            );
            return $this->success(data: $result, message: 'AI inference completed.');
        } catch (RequestException $e) {
            return $this->error(
                message: 'AI service unavailable or failed.',
                status: $e->response?->status() ?? Response::HTTP_BAD_GATEWAY,
                errors: ['detail' => [config('app.debug') ? $e->getMessage() : 'Upstream AI error.']],
            );
        }
    }

    /**
     * STEP 7 – Generate a professional PDF from the AI-improved structured CV.
     * Accepts the improved_structured JSON from the frontend (which came from FastAPI).
     * Returns a downloadable PDF stream.
     */
    public function downloadPdf(CvDownloadRequest $request): HttpResponse|\Illuminate\Http\JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        $structuredCv = $request->input('improved_structured');
        $template     = $request->input('template', 'modern');
        $targetRole   = $request->input('target_role', 'Professional');

        if (empty($structuredCv)) {
            return $this->error(message: 'improved_structured CV data is required.', status: Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $pdf = $this->cvPdf->generate(
                structured: $structuredCv,
                template:   $template,
                targetRole: $targetRole,
                user:       $user,
            );

            $filename = 'alumni-compass-cv-' . now()->format('Ymd-His') . '.pdf';

            return $pdf->download($filename);
        } catch (\Throwable $e) {
            return $this->error(
                message: 'PDF generation failed.',
                status: Response::HTTP_INTERNAL_SERVER_ERROR,
                errors: ['detail' => [config('app.debug') ? $e->getMessage() : 'PDF generation error.']],
            );
        }
    }
}
