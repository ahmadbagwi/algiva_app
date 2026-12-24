<?php

namespace App\Http\Controllers\Psb;

use App\Models\User;
use App\Psb\Checkout;
use App\Psb\Invoice;
use App\Psb\Links;
use App\Psb\Notice;
use App\Psb\Payment;
use App\Psb\Purchase;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CheckoutController
{
    public function __construct(private Checkout $checkout) {}

    public function quote(Request $request): array
    {
        return DB::transaction(fn () => $this->checkout->quote($request->all()));
    }

    public function requestLink(Request $request, string $action)
    {
        $profile = [];
        $email = strtolower($request->validate(['email' => 'required|email|max:255'])['email']);
        if ($action === 'register') {
            $profile = $request->validate(['name' => 'required|string|max:150', 'phone' => ['required', 'string', 'regex:/^\+?[0-9]{8,16}$/'], 'password' => 'required|string|min:8|max:72|confirmed']);
            $profile['password'] = Hash::make($profile['password']);
        }
        $cart = $action === 'resend' ? [] : $this->quote($request);
        try {
            DB::transaction(function () use ($email, $action, $profile, $cart) {
                $user = User::whereEmail($email)->lockForUpdate()->first();
                if ($action === 'register' && ! $user) {
                    $user = new User(['name' => $profile['name'], 'email' => $email, 'password' => $profile['password']]);
                    $user->active = false;
                    $user->awaiting_payment = true;
                    $user->phone = $profile['phone'];
                    $user->save();
                    $user->assignRole('Orangtua');
                    $this->checkout->guardian($user);
                    $this->checkout->create($user, $cart, 'initial');
                } elseif ($action === 'repeat' && $user && $this->checkout->eligible($user)) {
                    $previous = Purchase::whereUserId($user->id)->orderByDesc('id')->firstOrFail();
                    $url = Links::make($user, 'repeat', ['previous' => $previous->id, 'cart' => $cart]);
                    $user->notify(new Notice('Konfirmasi pembelian ulang PSB', $url, ['Konfirmasikan pilihan formulir. Tarif yang berlaku saat konfirmasi akan digunakan.'], $email, 'Konfirmasi pembelian ulang'));
                } elseif ($action === 'resend' && $user && $user->accountStatus() !== 'disabled') {
                    $order = Purchase::whereUserId($user->id)->whereStatus('open')->orderByDesc('id')->first();
                    if ($order) {
                        Notice::bill($order->invoice);
                    }
                }
            });
        } catch (UniqueConstraintViolationException $e) {
            if ($action !== 'register' || ! User::whereEmail($email)->exists()) {
                throw $e;
            }
            // Concurrent public registrations receive the same response.
        }

        return response()->noContent();
    }

    public function confirm(Request $request)
    {
        $this->checkout->confirm($request->validate(['token' => 'required|string'])['token']);

        return response()->noContent();
    }

    public function additional(Request $request)
    {
        $key = $request->validate(['request_key' => 'required|uuid'])['request_key'];

        return DB::transaction(function () use ($request, $key) {
            $actor = User::lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($actor->active && $actor->hasRole('Orangtua'), 403);
            $this->checkout->guardian($actor);

            return $this->checkout->create($actor, $request->all(), $key);
        });
    }

    public function payment(Request $request, Payment $payment, string $action)
    {
        if ($request->filled('token')) {
            [$owner,$data] = Links::read($request->validate(['token' => 'required|string'])['token'], 'bill');
            $invoice = Invoice::findOrFail($data['invoice']);
            abort_unless($invoice->purchase->user_id === $owner->id && $owner->accountStatus() !== 'disabled', 403);
            abort_unless($owner->hasRole('Orangtua'), 403);
            if (! $owner->email_verified_at) {
                $request->validate(['password' => 'nullable|string|max:72']);
                abort_if($owner->awaiting_payment && ! Hash::check((string) $request->input('password'), $owner->password), 422, 'Masukkan kata sandi pendaftaran untuk memverifikasi email.');
                abort_unless(User::whereEmail($owner->email)->whereKey($owner->id)->where('password', $owner->password)->update(['email_verified_at' => now()]), 409);
            }
        } else {
            $actor = auth('sanctum')->user();
            abort_unless($actor?->active && $actor->hasRole('Orangtua'), 403);
            $invoice = Invoice::whereHas('purchase', fn ($q) => $q->whereUserId($actor->id))->findOrFail($request->validate(['invoice_id' => 'required|uuid:7'])['invoice_id']);
        }
        if ($action === 'status') {
            $payment->check($invoice);
        }
        $snap = $action === 'snap' ? $payment->start($invoice) : null;

        return ['invoice' => $invoice->fresh()->load('purchase.items', 'attempts'), 'snap' => $snap['token'] ?? null, 'redirect_url' => $snap['redirect_url'] ?? null, 'client' => trim((string) config('services.midtrans.client')), 'production' => config('services.midtrans.production')];
    }
}
