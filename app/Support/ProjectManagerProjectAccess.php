<?php

namespace App\Support;

use App\Helpers\PermissionHelper;
use App\Models\Admin\Group;
use App\Models\Admin\Hr\Employee;
use App\Models\Admin\Project;
use App\Models\User;
use Illuminate\Support\Collection;

class ProjectManagerProjectAccess
{
    public static function isProjectManager(User $user): bool
    {
        if ($user->type === 'super-admin') {
            return true;
        }

        return Group::roles()
            ->where('role_key', Group::ROLE_PROJECT_MANAGER)
            ->whereHas('users', fn ($query) => $query->where('users.id', $user->id))
            ->exists()
            || PermissionHelper::canViewPage($user, 'admin.project-manager.dashboard');
    }

    /** Projects explicitly managed by the user and allowed by the model's create scope. */
    public static function projects(User $user, string $model): Collection
    {
        if ($user->type === 'super-admin') {
            return Project::ordered()->get();
        }

        $role = Group::roles()
            ->where('role_key', Group::ROLE_PROJECT_MANAGER)
            ->whereHas('users', fn ($query) => $query->where('users.id', $user->id))
            ->first();

        $hasProjectManagerDashboard = PermissionHelper::canViewPage($user, 'admin.project-manager.dashboard');
        if (! $role && ! $hasProjectManagerDashboard) {
            return collect();
        }

        $membership = $role ? $role->users()->where('users.id', $user->id)->first() : null;
        $roleProjectId = $membership?->pivot?->project_id;
        $roleCenterId = $membership?->pivot?->center_id;
        $managerPageScope = PermissionHelper::getEffectiveScope($user, 'page:admin.project-manager.dashboard');

        if ($roleProjectId) {
            $projectIds = [(int) $roleProjectId];
        } elseif ($roleCenterId) {
            $projectIds = Project::query()
                ->whereHas('centers', fn ($query) => $query->where('centers.id', $roleCenterId))
                ->pluck('projects.id')
                ->map(fn ($id) => (int) $id)
                ->all();
        } elseif (! $managerPageScope['sees_all'] && $managerPageScope['project_ids'] !== []) {
            $projectIds = array_map('intval', $managerPageScope['project_ids']);
        } elseif (! $managerPageScope['sees_all'] && $managerPageScope['center_ids'] !== []) {
            $projectIds = Project::query()
                ->whereHas('centers', fn ($query) => $query->whereIn('centers.id', $managerPageScope['center_ids']))
                ->pluck('projects.id')
                ->map(fn ($id) => (int) $id)
                ->all();
        } else {
            $scope = PermissionHelper::getEffectiveScope($user, $model, 'can_create');

            if (! $scope['sees_all'] && $scope['project_ids'] !== []) {
                $projectIds = array_map('intval', $scope['project_ids']);
            } elseif (! $scope['sees_all'] && $scope['center_ids'] !== []) {
                $projectIds = Project::query()
                    ->whereHas('centers', fn ($query) => $query->whereIn('centers.id', $scope['center_ids']))
                    ->pluck('projects.id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            } else {
                $employeeProjectId = Employee::where('user_id', $user->id)->value('project_id');
                if ($employeeProjectId) {
                    $projectIds = [(int) $employeeProjectId];
                } elseif ($scope['sees_all']) {
                    $projectIds = Project::query()->pluck('id')->map(fn ($id) => (int) $id)->all();
                } else {
                    $projectIds = [];
                }
            }
        }

        if ($projectIds === []) {
            return collect();
        }

        return Project::ordered()
            ->whereIn('projects.id', array_values(array_unique($projectIds)))
            ->get()
            ->filter(fn (Project $project) => PermissionHelper::canAccessRecord(
                $user,
                $model,
                'create',
                new $model(['project_id' => $project->id]),
            ))
            ->values();
    }

    public static function canCreateForProject(User $user, string $model, ?int $projectId): bool
    {
        if ($user->type === 'super-admin') {
            return true;
        }

        if (! self::isProjectManager($user)) {
            return false;
        }

        if ($projectId === null) {
            return true; // Existing unlinked records may still be submitted by their project manager.
        }

        return self::projects($user, $model)->contains('id', $projectId);
    }
}
