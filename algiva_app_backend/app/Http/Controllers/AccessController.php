<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response;

class AccessController extends Controller
{
    public function roles(): Collection
    {
        return Role::with('permissions:id,name')->orderBy('name')->get()->map(fn (Role $role) => $role->only('id', 'name') + ['permissions' => $role->permissions->pluck('name')]);
    }

    public function saveRole(Request $request, Role $role): Response
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', 'regex:/^[\pL][\pL\pN _-]*$/u', Rule::unique('roles')->ignore($role)], 'permissions' => 'present|array', 'permissions.*' => 'string|distinct|exists:permissions,name']);
        abort_if(($role->name === 'Superadmin') !== (strtolower($data['name']) === 'superadmin') || ($role->name === 'Superadmin' && $data['name'] !== 'Superadmin'), 422, 'Nama Superadmin dilindungi.');
        abort_if(in_array($role->name, ['Operator', 'Guru', 'Orangtua'], true) && $role->name !== $data['name'], 422, 'Nama role dasar dilindungi.');
        abort_if(($role->name === 'Superadmin') !== in_array('access.manage', $data['permissions'], true), 422, 'Izin administrasi wajib dan khusus Superadmin.');
        DB::transaction(function () use ($role, $data) {
            $role->name = $data['name'];
            $role->guard_name = 'web';
            $role->save();
            $role->syncPermissions($data['permissions']);
        });

        return response()->noContent();
    }

    public function deleteRole(Role $role): Response
    {
        abort_if(in_array($role->name, ['Superadmin', 'Operator', 'Guru', 'Orangtua'], true) || $role->users()->exists(), 422, 'Role dilindungi atau masih digunakan.');
        $role->delete();

        return response()->noContent();
    }

    public function permissions(): Collection
    {
        return Permission::orderBy('name')->get(['id', 'name']);
    }

    public function savePermission(Request $request, Permission $permission): Response
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', 'regex:/^[a-z][a-z0-9_-]*(\.[a-z][a-z0-9_-]*)+$/', Rule::unique('permissions')->ignore($permission)]]);
        abort_if($permission->exists && $permission->name !== $data['name'] && $permission->roles()->exists(), 422, 'Lepaskan akses dari role sebelum mengganti kode.');
        $permission->name = $data['name'];
        $permission->guard_name = 'web';
        $permission->save();

        return response()->noContent();
    }

    public function deletePermission(Permission $permission): Response
    {
        abort_if($permission->roles()->exists(), 422, 'Akses masih digunakan role.');
        $permission->delete();

        return response()->noContent();
    }
}
