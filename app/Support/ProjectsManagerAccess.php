<?php

namespace App\Support;

use App\Helpers\PermissionHelper;
use App\Models\Admin\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ProjectsManagerAccess
{
    public static function isProjectsManager(User $user): bool
    {
        return Group::roles()
            ->where('role_key', Group::ROLE_PROJECTS_MANAGER)
            ->whereHas('users', fn ($query) => $query->where('users.id', $user->id))
            ->exists();
    }

    /** PM role holders see their own records and records currently referred to their role. */
    public static function canViewRecord(User $user, string $model, Model $record): bool
    {
        if ($user->type === 'super-admin' || ! self::isProjectsManager($user)) {
            return true;
        }

        if ((int) $record->created_by === (int) $user->id) {
            return true;
        }

        if ($record->review_role_key === Group::ROLE_PROJECTS_MANAGER
            && in_array($record->status, ['under_review', 'approved', 'rejected'], true)) {
            return PermissionHelper::canAccessRecord($user, $model, 'view', $record)
                && self::canManageRecord($user, $model, $record);
        }

        return in_array($record->status, ['under_review', 'approved', 'rejected'], true)
            && $record->assigned_to !== null
            && (int) $record->assigned_to === (int) $user->id
            && PermissionHelper::canAccessRecord($user, $model, 'view', $record);
    }

    public static function eligibleHolders(string $model, Model $record): Collection
    {
        $role = Group::roles()->where('role_key', Group::ROLE_PROJECTS_MANAGER)->first();
        if (! $role) {
            return collect();
        }

        $candidateIds = RoleHoldersLookup::userIds(
            $model,
            'edit',
            $record->getAttribute('project_id') ? (int) $record->getAttribute('project_id') : null,
            $record->getAttribute('center_id') ? (int) $record->getAttribute('center_id') : null,
        );

        return $role->users()
            ->whereIn('users.id', $candidateIds ?: [-1])
            ->where('users.type', 'employee')
            ->where('users.is_active', true)
            ->orderBy('users.name')
            ->get()
            ->filter(fn (User $user) => PermissionHelper::canAccessRecord($user, $model, 'view', $record)
                && PermissionHelper::canAccessRecord($user, $model, 'edit', $record))
            ->values();
    }

    public static function assertConfigured(string $model, Model $record): void
    {
        if (! Group::roles()->where('role_key', Group::ROLE_PROJECTS_MANAGER)->exists()) {
            throw ValidationException::withMessages([
                'role_assignment' => 'دور مدير المشاريع غير معرّف في الأدوار والنطاقات.',
            ]);
        }

        if (self::eligibleHolders($model, $record)->isEmpty()) {
            throw ValidationException::withMessages([
                'role_assignment' => 'لا يوجد عضو نشط ومخوّل من دور مدير المشاريع ضمن نطاق هذا السجل.',
            ]);
        }
    }

    public static function canManageRecord(User $user, string $model, Model $record): bool
    {
        $isProjectsManager = Group::roles()
            ->where('role_key', Group::ROLE_PROJECTS_MANAGER)
            ->whereHas('users', fn ($query) => $query->where('users.id', $user->id))
            ->exists();

        return $isProjectsManager
            && PermissionHelper::canAccessRecord($user, $model, 'edit', $record);
    }
}
