<?php

namespace App\Psb;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class Payment
{
    public function __construct(private Midtrans $gateway) {}

    public function start(Invoice $invoice): array
    {
        $result = DB::transaction(function () use ($invoice) {
            $bill = Invoice::lockForUpdate()->findOrFail($invoice->id);
            abort_unless($bill->purchase->status === 'open' && ! $bill->review && $bill->status !== 'paid' && $bill->purchase->period->open(), 409, 'Tagihan sudah selesai atau periode ditutup.');
            $active = $bill->attempts()->whereStatus('pending')->first();
            if ($active) {
                abort_if($active->expires_at->isPast(), 409, 'Periksa status transaksi sebelum mencoba lagi.');

                return ['token' => $active->token, 'redirect_url' => $active->redirect_url];
            }
            $attempt = $bill->attempts()->create(['status' => 'pending', 'expires_at' => now()->addMinutes(config('services.midtrans.snap_minutes'))]);
            try {
                $session = $this->gateway->token($attempt);
            } catch (GatewayFailure $failure) {
                // No Snap token reached the browser. Keep the order ID for reconciliation.
                $attempt->update(['status' => 'failed']);
                $bill->update(['status' => 'failed']);
                $bill->events()->create(['kind' => 'snap', 'state' => 'failed', 'note' => $attempt->id.' '.$failure->reason]);

                return $failure;
            }
            $attempt->update($session);
            $bill->update(['status' => 'pending']);
            $bill->events()->create(['kind' => 'attempt', 'state' => 'pending', 'note' => $attempt->id]);

            return $session;
        });
        if ($result instanceof GatewayFailure) {
            throw $result;
        }

        return $result;
    }

    public function webhook(array $data): void
    {
        $attempt = Attempt::findOrFail($this->gateway->verify($data));
        $this->amount($data, $attempt->invoice);
        $this->reconcile($attempt, true);
    }

    private function amount(array $data, Invoice $bill): void
    {
        abort_unless(preg_match('/^'.(int) $bill->total.'(?:\.0{1,2})?$/D', (string) ($data['gross_amount'] ?? '')) && ($data['currency'] ?? 'IDR') === 'IDR', 422, 'Nominal tidak cocok.');
    }

    public function check(Invoice $invoice): void
    {
        $last = $invoice->attempts()->orderByDesc('id')->first();
        if ($last) {
            $this->reconcile($last, false);
        }
    }

    private function reconcile(Attempt $attempt, bool $webhook): void
    {
        $data = $this->gateway->status($attempt);
        if (! $data) {
            abort_if($webhook, 503);

            return;
        }
        abort_unless(($data['order_id'] ?? null) === $attempt->id, 422);
        $this->amount($data, $attempt->invoice);
        $raw = $data['transaction_status'];
        $state = match ($raw) {
            'settlement','capture' => ((string) ($data['status_code'] ?? '') === '200' && ($data['fraud_status'] ?? 'accept') === 'accept') ? 'paid' : (($data['fraud_status'] ?? null) === 'deny' ? 'failed' : 'pending'),
            'pending','authorize' => 'pending','expire' => 'expired','deny','failure' => 'failed','cancel' => 'cancelled',
            default => 'review',
        };
        DB::transaction(function () use ($attempt, $data, $state, $raw) {
            $user = User::lockForUpdate()->findOrFail($attempt->invoice->purchase->user_id);
            $bill = Invoice::lockForUpdate()->findOrFail($attempt->invoice_id);
            $order = $bill->purchase;
            $current = Attempt::lockForUpdate()->findOrFail($attempt->id);
            $latest = $bill->attempts()->orderByDesc('id')->value('id') === $current->id;
            $bill->events()->create(['kind' => 'gateway', 'state' => $raw, 'note' => $current->id]);
            if ($state === 'review' || ($state === 'paid' && (! $latest || $order->status === 'replaced' || ($bill->status === 'paid' && $current->status !== 'paid'))) || ($current->status === 'paid' && $state !== 'paid')) {
                $bill->update(['review' => true]);

                return;
            }
            if ($bill->status === 'paid' || ! $latest || $order->status !== 'open' || ($state === 'pending' && $current->status !== 'pending')) {
                return;
            }
            $current->update(['status' => $state, 'gateway_id' => $data['transaction_id'] ?? null]);
            $bill->update(['status' => $state]);
            if ($state !== 'paid') {
                return;
            }
            $order->update(['status' => 'fulfilled']);
            if ($user->awaiting_payment && $user->email_verified_at) {
                $user->forceFill(['active' => true, 'awaiting_payment' => false])->save();
                $bill->events()->create(['kind' => 'account', 'state' => 'active']);
            }
            foreach ($order->items as $item) {
                $prefill = ['guardian_name' => $user->person?->name ?? $user->name, 'guardian_phone' => $user->phone, 'guardian_email' => $user->email];
                foreach (range(1, $item->quantity) as $slot) {
                    $entry = $item->entries()->create([
                        'slot' => $slot, 'version_id' => $item->version_id, 'user_id' => $user->id,
                        'status' => 'draft', 'verification' => 'waiting', 'selection' => 'undecided',
                        'answers' => array_intersect_key($prefill, array_flip(array_column($item->version->fields, 'key'))),
                    ]);
                    $entry->events()->create(['kind' => 'form', 'state' => 'draft']);
                }
            }
            $bill->events()->create(['kind' => 'invoice', 'state' => 'paid']);
            Notice::bill($bill, true);
        }, 3);
    }
}
