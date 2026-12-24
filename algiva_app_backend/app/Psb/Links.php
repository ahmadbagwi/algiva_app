<?php

namespace App\Psb;

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

class Links
{
    public static function make(User $user, string $kind, array $data): string
    {
        $token = Crypt::encryptString(json_encode([
            'user' => $user->id, 'email' => $user->email, 'kind' => $kind, 'data' => $data,
            'until' => now()->addMinutes(config('services.midtrans.link_minutes'))->timestamp,
        ], JSON_THROW_ON_ERROR));

        return rtrim(config('auth.frontend_url'), '/').('/psb'.($kind === 'repeat' ? '?repeat=1' : '').'#').rawurlencode($token);
    }

    public static function read(string $token, string $kind): array
    {
        try {
            $link = json_decode(Crypt::decryptString($token), true);
        } catch (DecryptException) {
            abort(403, 'Tautan tidak valid.');
        }
        abort_unless(($link['kind'] ?? null) === $kind && $link['until'] > now()->timestamp, 403, 'Tautan tidak valid atau kedaluwarsa.');
        $user = User::whereEmail($link['email'])->findOrFail($link['user']);

        return [$user, $link['data']];
    }
}
