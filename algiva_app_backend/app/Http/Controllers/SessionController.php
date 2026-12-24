<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Symfony\Component\HttpFoundation\Response;

class SessionController extends Controller
{
    private function email(Request $request): string
    {
        return strtolower($request->validate(['email' => 'required|string|email|max:255'])['email']);
    }

    public function login(Request $request): Response
    {
        $email = $this->email($request);
        $request->validate(['password' => 'required|string|max:255']);

        return DB::transaction(function () use ($request, $email) {
            $user = User::whereEmail($email)->lockForUpdate()->first();
            abort_unless($user && Hash::check($request->password, $user->password) && $user->active, 401, 'Email atau kata sandi salah, atau akun tidak aktif.');
            $token = $user->createToken('dashboard', ['dashboard'], now()->addMinutes(config('auth.token_minutes')));

            return response()->json(['token' => $token->plainTextToken, 'user' => $this->identity($user)])->header('Cache-Control', 'no-store');
        });
    }

    private function identity(User $user): array
    {
        return $user->only('id', 'name', 'email') + ['roles' => $user->getRoleNames(), 'permissions' => $user->getAllPermissions()->pluck('name')->values()];
    }

    public function me(Request $request): array
    {
        return $this->identity($request->user());
    }

    public function profile(Request $request): array
    {
        $request->user()->update($request->validate(['name' => 'required|string|max:255']));

        return $this->me($request);
    }

    public function forgot(Request $request): Response
    {
        Password::sendResetLink(['email' => $this->email($request), 'active' => true]);

        return response()->noContent();
    }

    public function reset(Request $request): Response
    {
        $data = $request->validate(['token' => 'required|string|max:255', 'password' => 'required|string|min:8|max:72|confirmed']);
        $data['email'] = $this->email($request);
        $data['active'] = true;
        DB::transaction(function () use ($data) {
            User::whereEmail($data['email'])->lockForUpdate()->first();
            $status = Password::reset($data, function (User $user, string $password) {
                $user->update(['password' => $password]);
                $user->tokens()->delete();
            });
            abort_unless($status === Password::PASSWORD_RESET, 422, 'Tautan tidak valid atau sudah kedaluwarsa.');
        });

        return response()->noContent();
    }

    public function password(Request $request): Response
    {
        $data = $request->validate(['current_password' => 'required|string|current_password:sanctum', 'password' => 'required|string|min:8|max:72|confirmed']);
        $user = $request->user();
        DB::transaction(function () use ($user, $data) {
            $user->update(['password' => $data['password']]);
            Password::deleteToken($user);
            $user->tokens()->whereKeyNot($user->currentAccessToken()->id)->delete();
        });

        return response()->noContent();
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
