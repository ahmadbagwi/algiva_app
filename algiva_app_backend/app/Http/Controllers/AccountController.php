<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class AccountController extends Controller
{
    public function index(): Collection
    {
        return User::with('roles:id,name')->orderBy('name')->get(['id', 'name', 'email', 'active'])->map(fn (User $user) => $user->only('id', 'name', 'email', 'active') + ['roles' => $user->getRoleNames()]);
    }

    public function save(Request $request, User $user): Response
    {
        $request->merge(['email' => strtolower($request->string('email'))]);
        $data = $request->validate(['name' => 'required|string|max:255', 'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)], 'active' => 'required|boolean', 'password' => [$user->exists ? 'nullable' : 'required', 'string', 'min:8', 'max:72'], 'roles' => 'required|array|min:1', 'roles.*' => 'required|string|distinct|exists:roles,name']);
        $self = $request->user()->is($user);
        abort_if($self && (! $data['active'] || ! in_array('Superadmin', $data['roles'], true) || $request->filled('password')), 422, 'Gunakan Profil atau Ganti Password untuk akun sendiri. Akun ini harus tetap menjadi Superadmin aktif.');
        DB::transaction(function () use ($user, $data, $request) {
            if ($user->exists && $user->email !== $data['email']) {
                $user->email_verified_at = null;
            }
            $user->fill($request->only('name', 'email'));
            $user->active = $data['active'];
            if ($request->filled('password')) {
                $user->password = $data['password'];
            }
            if ($user->exists && ($user->isDirty('password') || ! $user->active)) {
                $user->session_version++;
            }
            $user->save();
            $user->syncRoles($data['roles']);
        });

        return response()->noContent();
    }

    public function destroy(Request $request, User $user): Response
    {
        abort_if($user->is($request->user()), 422, 'Akun sendiri tidak dapat dihapus.');
        $user->delete();

        return response()->noContent();
    }
}
