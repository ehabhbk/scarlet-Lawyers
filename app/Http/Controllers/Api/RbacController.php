<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RbacController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function matrix(): JsonResponse
    {
        abort_unless(auth()->user()->hasPermission('roles.view'), 403);

        return response()->json(['data' => [
            'roles' => Role::with('permissions')->get(),
            'permissions' => Permission::orderBy('module')->orderBy('name')->get(),
            'modules' => Permission::select('module')->distinct()->orderBy('module')->pluck('module'),
        ]]);
    }

    public function assignPermissions(Request $request, int $roleId): JsonResponse
    {
        abort_unless(auth()->user()->hasPermission('roles.update'), 403);
        $role = Role::findOrFail($roleId);
        if ($role->is_system && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'لا يمكن تعديل صلاحيات الدور الأساسي.');
        }
        $data = $request->validate(['permission_ids' => ['required', 'array'], 'permission_ids.*' => ['exists:permissions,id']]);
        $old = $role->permissions()->pluck('permissions.id')->all();
        $role->permissions()->sync($data['permission_ids']);
        $this->audit->log('rbac.role_permissions_updated', $role, ['permission_ids' => $old], $data);

        return response()->json(['message' => 'تم تحديث صلاحيات الدور.', 'data' => $role->load('permissions')]);
    }

    public function assignRole(Request $request, int $userId): JsonResponse
    {
        abort_unless(auth()->user()->hasPermission('users.update'), 403);
        $user = User::findOrFail($userId);
        $data = $request->validate(['role_ids' => ['required', 'array'], 'role_ids.*' => ['exists:roles,id']]);
        $old = $user->roles()->pluck('roles.id')->all();
        $user->roles()->sync($data['role_ids']);
        $this->audit->log('rbac.user_roles_updated', $user, ['role_ids' => $old], $data);

        return response()->json(['message' => 'تم تحديث أدوار المستخدم.', 'data' => $user->load('roles')]);
    }
}
