<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\Admin\ApproveMentorRequest;
use App\Models\MentorProfile;
use App\Models\User;
use App\Services\Admin\AdminAuditService;
use App\Services\Notification\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class MentorApprovalController extends BaseApiController
{
    public function __construct(
        private readonly AdminAuditService $audit,
        private readonly NotificationService $notifications
    ) {}

    public function index(Request $request): JsonResponse
    {
        $status  = (string) $request->query('status', 'pending');
        $perPage = min(max((int) $request->query('per_page', 20), 1), 50);

        $mentors = MentorProfile::query()
            ->with(['user:id,name,email'])
            ->when($status !== 'all', fn ($q) => $q->where('approval_status', $status))
            ->orderByDesc('id')
            ->paginate($perPage);

        return $this->success(
            data: $mentors->items(),
            meta: [
                'pagination' => [
                    'current_page' => $mentors->currentPage(),
                    'per_page'     => $mentors->perPage(),
                    'total'        => $mentors->total(),
                    'last_page'    => $mentors->lastPage(),
                ],
            ]
        );
    }

    public function update(ApproveMentorRequest $request, User $user): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $mentorProfile = MentorProfile::query()->where('user_id', $user->id)->first();
        if (! $mentorProfile) {
            return $this->error('Mentor profile not found.', Response::HTTP_NOT_FOUND);
        }

        $status = $request->string('approval_status')->toString();

        $mentorProfile->forceFill([
            'approval_status' => $status,
            'approved_at'     => $status === 'approved' ? now() : null,
        ])->save();

        $this->audit->log(
            actor: $actor,
            action: 'mentor.approval.update',
            targetType: 'users',
            targetId: (int) $user->id,
            metadata: ['approval_status' => $status],
            request: $request
        );

        // Notify the mentor of the decision
        if ($status === 'approved') {
            $this->notifications->create(
                userId: (int) $user->id,
                type:   'mentor',
                title:  'Mentor Application Approved',
                body:   'Congratulations! Your mentor application has been approved. You can now accept session requests.',
                data:   ['url' => '/dashboard']
            );
        } elseif ($status === 'rejected') {
            $this->notifications->create(
                userId: (int) $user->id,
                type:   'mentor',
                title:  'Mentor Application Rejected',
                body:   'Unfortunately your mentor application was not approved at this time.',
                data:   ['url' => '/profile']
            );
        }

        return $this->success($mentorProfile->fresh(), 'Mentor approval updated.');
    }

    public function pending(Request $request): JsonResponse
    {
        $request->merge(['status' => 'pending']);

        return $this->index($request);
    }

    public function verify(Request $request, User $user): JsonResponse
    {
        $status = $request->input('status');

        if ($status === 'verified') {
            $status = 'approved';
        }

        $mentorProfile = MentorProfile::query()->where('user_id', $user->id)->first();
        if (! $mentorProfile) {
            return $this->error('Mentor profile not found.', Response::HTTP_NOT_FOUND);
        }

        $mentorProfile->forceFill([
            'approval_status' => $status,
            'approved_at'     => $status === 'approved' ? now() : null,
        ])->save();

        // Notify the mentor of the decision
        if ($status === 'approved') {
            $this->notifications->create(
                userId: (int) $user->id,
                type:   'mentor',
                title:  'Mentor Application Approved',
                body:   'Congratulations! Your mentor application has been approved.',
                data:   ['url' => '/dashboard']
            );
        } elseif ($status === 'rejected') {
            $this->notifications->create(
                userId: (int) $user->id,
                type:   'mentor',
                title:  'Mentor Application Rejected',
                body:   'Unfortunately your mentor application was not approved at this time.',
                data:   ['url' => '/profile']
            );
        }

        return $this->success($mentorProfile->fresh(), 'Mentor status updated.');
    }
}
