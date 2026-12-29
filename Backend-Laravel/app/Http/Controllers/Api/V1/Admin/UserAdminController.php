<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class UserAdminController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 50);

        $query = User::query()->with(['roles', 'profile', 'mentorProfile']);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($role = trim((string) $request->query('role', ''))) {
            $query->whereHas('roles', function ($q) use ($role): void {
                $q->where('slug', $role)->orWhere('name', $role);
            });
        }

        if ($status = trim((string) $request->query('status', ''))) {
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $users = $query->orderByDesc('id')->paginate($perPage);

        $items = collect($users->items())->map(fn (User $u): array => [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'role' => $u->roles->first()?->slug ?? 'student',
            'roles' => $u->roles->pluck('slug'),
            'is_active' => (bool) ($u->is_active ?? true),
            'profile_public' => (bool) ($u->profile?->is_public ?? false),
            'mentor_approval_status' => $u->mentorProfile?->approval_status,
            'created_at' => $u->created_at,
        ]);

        return $this->success(
            data: $items,
            meta: [
                'pagination' => [
                    'current_page' => $users->currentPage(),
                    'per_page' => $users->perPage(),
                    'total' => $users->total(),
                    'last_page' => $users->lastPage(),
                ],
            ]
        );
    }

    public function destroy(User $user): JsonResponse
    {
        if ($user->id === auth()->id()) {
            return $this->error('Cannot delete yourself', 400);
        }
        $user->delete();

        return $this->success(null, 'User deleted successfully');
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,'.$user->id,
        ]);

        $user->update($validated);

        return $this->success($user, 'User updated successfully');
    }

    public function updateRole(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'role' => 'required|string|exists:roles,slug',
        ]);

        $role = Role::where('slug', $validated['role'])->first();
        if ($role) {
            $user->roles()->sync([$role->id]);
        }

        return $this->success(null, 'User role updated successfully');
    }

    public function toggleStatus(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:active,inactive',
        ]);

        $user->is_active = $validated['status'] === 'active';
        $user->save();

        return $this->success(null, 'User status updated successfully');
    }
}
