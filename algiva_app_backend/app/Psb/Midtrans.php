<?php

namespace App\Psb;

use GuzzleHttp\Exception\ConnectException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Midtrans
{
    private function key(): string
    {
        $key = trim((string) config('services.midtrans.server'));
        if ($key === '') {
            throw new GatewayFailure('SERVER_KEY', 'Server Key Midtrans belum terbaca oleh Laravel.', 503);
        }
        if (str_starts_with($key, 'SB-Mid-') && config('services.midtrans.production')) {
            throw new GatewayFailure('ENVIRONMENT', 'Server Key sandbox digunakan dalam mode produksi.', 503);
        }

        return $key;
    }

    private function endpoint(string $service): string
    {
        return 'https://'.$service.(config('services.midtrans.production') ? '' : '.sandbox').'.midtrans.com';
    }

    public function verify(array $notification): string
    {
        $data = validator($notification, [
            'order_id' => 'required|uuid:7', 'status_code' => 'required|string|size:3', 'gross_amount' => 'required|string|max:30',
            'transaction_status' => 'required|string|max:40', 'signature_key' => 'required|string|size:128',
        ])->validate();
        $mode = config('services.midtrans.signing_mode', 'server');
        $key = match ($mode) {
            'server' => $this->key(),
            'dedicated' => trim((string) config('services.midtrans.signature_secret')),
            default => '',
        };
        if ($key === '') {
            Log::error('psb.webhook.signing_config_invalid');
            abort(503);
        }
        $expected = hash('sha512', $data['order_id'].$data['status_code'].$data['gross_amount'].$key);
        if (! hash_equals($expected, $data['signature_key'])) {
            Log::warning('psb.webhook.signature_mismatch', [
                'order_id' => $data['order_id'],
                'mode' => $mode,
            ]);
            abort(403);
        }

        return $data['order_id'];
    }

    private function validateResponse(Response $response): void
    {
        if ($response->successful()) {
            return;
        }
        $status = $response->status();
        $message = match ($status) {
            401,403 => 'Midtrans menolak akses. Periksa Server Key, mode sandbox/produksi, dan aktivasi Snap merchant.',
            400,406,422 => 'Midtrans menolak data transaksi.',
            429 => 'Batas permintaan Midtrans tercapai. Tunggu sebentar sebelum mencoba lagi.',
            default => 'Layanan Midtrans belum dapat memproses permintaan.',
        };
        // Never forward raw gateway text, credentials, buyer data or a Snap token.
        if (in_array($status, [400, 406, 422], true)) {
            $body = strtolower($response->body());
            foreach (['order_id', 'gross_amount', 'item_details', 'expiry', 'customer_details', 'transaction_details'] as $field) {
                if (str_contains($body, $field)) {
                    $message .= " Periksa $field.";
                    break;
                }
            }
        }
        throw new GatewayFailure('HTTP_'.$status, $message);
    }

    private function connectionError(ConnectionException $error): GatewayFailure
    {
        $number = $error->getPrevious() instanceof ConnectException
            ? ($error->getPrevious()->getHandlerContext()['errno'] ?? null) : null;

        return match ($number) {
            6 => new GatewayFailure('DNS', 'Container backend tidak dapat menemukan alamat Midtrans. Periksa DNS Docker.'),
            28 => new GatewayFailure('TIMEOUT', 'Midtrans tidak merespons dalam batas waktu.'),
            35,60,77 => new GatewayFailure('TLS', 'Koneksi aman ke Midtrans gagal. Periksa waktu sistem dan sertifikat CA container.'),
            default => new GatewayFailure('NETWORK', 'Backend tidak dapat terhubung ke Midtrans. Periksa jaringan container.'),
        };
    }

    public function token(Attempt $attempt): array
    {
        $key = $this->key();
        $invoice = $attempt->invoice;
        $minutes = (int) config('services.midtrans.snap_minutes');
        if ($minutes < 1) {
            throw new GatewayFailure('EXPIRY', 'Durasi transaksi Snap tidak valid.', 503);
        }
        $buyer = $invoice->purchase->user;
        $payload = [
            'customer_details' => array_filter([
                'first_name' => mb_substr(trim($buyer->name), 0, 50),
                'email' => $buyer->email,
                'phone' => $buyer->phone,
            ], static fn ($value) => filled($value)),
            'transaction_details' => ['order_id' => $attempt->id, 'gross_amount' => $invoice->total],
            'item_details' => $invoice->purchase->items->map(fn ($item) => [
                'id' => $item->id, 'name' => mb_strcut(str_replace(' · ', ' - ', $item->name), 0, 50, 'UTF-8'),
                'price' => $item->price, 'quantity' => $item->quantity,
            ])->values()->all(),
            'expiry' => ['unit' => 'minutes', 'duration' => $minutes],
        ];
        try {
            $response = Http::acceptJson()->withoutRedirecting()->withBasicAuth($key, '')->timeout(12)
                ->post($this->endpoint('app').'/snap/v1/transactions', $payload);
        } catch (ConnectionException $e) {
            throw $this->connectionError($e);
        }
        $this->validateResponse($response);
        $token = $response->json('token');
        if (! is_string($token) || $token === '') {
            throw new GatewayFailure('INVALID_RESPONSE', 'Respons Midtrans tidak berisi token Snap.');
        }
        $url = $response->json('redirect_url');
        $redirect = is_string($url) && str_starts_with($url, $this->endpoint('app').'/snap/') ? $url : null;

        return ['token' => $token, 'redirect_url' => $redirect];
    }

    public function status(Attempt $attempt): ?array
    {
        try {
            $response = Http::acceptJson()->withoutRedirecting()->withBasicAuth($this->key(), '')->timeout(10)->get($this->endpoint('api').'/v2/'.$attempt->id.'/status');
        } catch (ConnectionException $e) {
            throw $this->connectionError($e);
        }
        if ($response->status() === 404 || $response->json('status_code') === '404') {
            return null;
        }
        $this->validateResponse($response);
        abort_unless($response->json('transaction_status'), 502);

        return $response->json();
    }
}
