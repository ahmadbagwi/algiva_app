<?php

namespace App\Psb;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class Midtrans
{
    private function key(): string
    {
        $key = config('services.midtrans.server');
        abort_unless($key, 503, 'Midtrans belum dikonfigurasi.');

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
        // Classic Snap notification signature uses Server Key, not the SNAP BI secret.
        $expected = hash('sha512', $data['order_id'].$data['status_code'].$data['gross_amount'].$this->key());
        abort_unless(hash_equals($expected, $data['signature_key']), 403);

        return $data['order_id'];
    }

    public function token(Attempt $attempt): string
    {
        abort_unless(config('services.midtrans.client'), 503);
        $invoice = $attempt->invoice;
        $payload = [
            'transaction_details' => ['order_id' => $attempt->id, 'gross_amount' => $invoice->total],
            'item_details' => $invoice->purchase->items->map(fn ($item) => [
                'id' => $item->id, 'name' => mb_substr($item->name, 0, 50), 'price' => $item->price, 'quantity' => $item->quantity,
            ])->all(),
            'expiry' => ['unit' => 'minutes', 'duration' => config('services.midtrans.snap_minutes'), 'start_time' => $attempt->created_at->copy()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s O')],
        ];
        try {
            $response = Http::withBasicAuth($this->key(), '')->timeout(12)->post($this->endpoint('app').'/snap/v1/transactions', $payload);
        } catch (ConnectionException) {
            abort(502);
        }
        abort_unless($response->successful() && $response->json('token'), 502);

        return $response->json('token');
    }

    public function status(Attempt $attempt): ?array
    {
        try {
            $response = Http::withBasicAuth($this->key(), '')->timeout(10)->get($this->endpoint('api').'/v2/'.$attempt->id.'/status');
        } catch (ConnectionException) {
            abort(502);
        }
        if ($response->status() === 404 || $response->json('status_code') === '404') {
            return null;
        }
        abort_unless($response->successful() && $response->json('transaction_status'), 502);

        return $response->json();
    }
}
