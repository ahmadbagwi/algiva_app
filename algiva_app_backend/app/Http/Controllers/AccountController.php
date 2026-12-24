<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Psb\Purchase;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class AccountController extends Controller
{
    public function index(): Collection
    {
        return User::with('roles:id,name')->orderBy('name')->get(['id', 'name', 'email', 'active', 'awaiting_payment'])->map(fn (User $user) => $user->only('id', 'name', 'email', 'active') + ['roles' => $user->getRoleNames(), 'account_status' => $user->accountStatus()]);
    }

    public function save(Request $request, User $user): Response
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower($request->input('email'))]);
        }
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'active' => 'required|boolean',
            'password' => [$user->exists ? 'nullable' : 'required', 'string', 'min:8', 'max:72'],
            'roles' => 'required|array|min:1',
            'roles.*' => 'required|string|distinct|exists:roles,name',
        ]);
        $self = $request->user()->is($user);
        abort_if($self && (! $data['active'] || ! in_array('Superadmin', $data['roles'], true) || $request->filled('password')), 422, 'Gunakan Profil atau Ganti Password untuk akun sendiri. Akun ini harus tetap menjadi Superadmin aktif.');
        DB::transaction(function () use ($user, $data, $request) {
            if ($user->exists) {
                $user = User::lockForUpdate()->findOrFail($user->id);
            }
            if ($user->exists && $user->email !== $data['email']) {
                $user->email_verified_at = null;
            }
            if ($user->exists && ($user->email !== $data['email'] || $request->filled('password') || ! $data['active'])) {
                DB::table('password_reset_tokens')->where('email', $user->email)->delete();
                $user->tokens()->delete();
            }
            if ($user->exists && $user->active && $user->hasRole('Superadmin') && (! $data['active'] || ! in_array('Superadmin', $data['roles'], true))) {
                $admins = User::role('Superadmin')->where('active', true)->lockForUpdate()->get();
                abort_if($admins->count() < 2, 422, 'Minimal satu Superadmin aktif harus tersedia.');
            }
            if ($user->exists && ! $user->hasRole('Superadmin') && in_array('Superadmin', $data['roles'], true)) {
                $user->tokens()->delete();
            }
            $user->fill($request->only('name', 'email'));
            if ($user->exists && ! $user->active && $data['active']) {
                $orders = Purchase::whereUserId($user->id);
                $pending = $user->awaiting_payment || ((clone $orders)->whereRequestKey('initial')->exists() && ! $orders->whereStatus('fulfilled')->exists());
                abort_if($pending, 422, 'Akun PSB menunggu pembayaran.');
            }
            if (! $data['active'] && $request->boolean('disable_pending')) {
                $user->awaiting_payment = false;
            }
            $user->active = $data['active'];
            if ($request->filled('password')) {
                $user->password = $data['password'];
            }
            $user->save();
            $user->syncRoles($data['roles']);
        }, 3);

        return response()->noContent();
    }
}
