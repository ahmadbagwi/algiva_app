<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class SessionController extends Controller
{
    public function login(Request $request): array
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $credentials['email'] = strtolower($credentials['email']);
        abort_unless(Auth::guard('web')->attempt($credentials + ['active' => true]), 401, 'Email atau password salah, atau akun tidak aktif.');
        $request->session()->regenerate();
        $request->session()->put('version', $request->user()->session_version);

        return $this->me($request);
    }

    public function me(Request $request): array
    {
        $user = $request->user();

        return $user->only('id', 'name', 'email') + ['roles' => $user->getRoleNames(), 'permissions' => $user->getAllPermissions()->pluck('name')];
    }

    public function profile(Request $request): array
    {
        $user = $request->user();
        $request->merge(['email' => strtolower($request->string('email'))]);
        $data = $request->validate(['name' => 'required|string|max:255', 'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)]]);
        if ($user->email !== $data['email']) {
            $user->email_verified_at = null;
        }
        $user->update($data);

        return $this->me($request);
    }

    public function password(Request $request): Response
    {
        $data = $request->validate(['current_password' => 'required|string|current_password:web', 'password' => 'required|string|min:8|max:72|confirmed']);
        $user = $request->user();
        $user->password = $data['password'];
        $user->session_version++;
        $user->save();
        $request->session()->regenerate();
        $request->session()->put('version', $user->session_version);

        return response()->noContent();
    }

    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
