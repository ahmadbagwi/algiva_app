<?php

namespace App\Psb;

use App\Models\Guardian;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Checkout
{
    public function guardian(User $user): Guardian
    {
        $person = $user->person()->firstOrCreate([], ['name' => $user->name, 'code' => 'W-'.Str::uuid7()]);

        return Guardian::firstOrCreate(['person_id' => $person->id]);
    }

    public function quote(array $input): array
    {
        $validated = validator($input, [
            'period_id' => 'required|uuid:7', 'items' => 'required|array|list|min:1|max:30',
            'items.*.offer_id' => 'required|uuid:7|distinct:ignore_case', 'items.*.quantity' => 'required|integer|between:1,50',
        ])->validate();
        $period = Period::lockForUpdate()->findOrFail($validated['period_id']);
        abort_unless($period->open(), 422, 'Periode pendaftaran tutup.');
        $rows = [];
        foreach ($validated['items'] as $cart) {
            $offer = $period->offers()->where('active', true)->lockForUpdate()->findOrFail($cart['offer_id']);
            $qty = (int) $cart['quantity'];
            $rows[] = ['offer_id' => $offer->id, 'version_id' => $offer->version_id, 'name' => $offer->version->name.' · '.$offer->grade->name, 'quantity' => $qty, 'price' => $offer->price, 'subtotal' => $qty * $offer->price];
        }
        $total = array_sum(array_column($rows, 'subtotal'));
        abort_if($total > 999999999, 422, 'Total tagihan melebihi batas transaksi.');

        return ['period_id' => $period->id, 'items' => $rows, 'total' => $total];
    }

    public function create(User $user, array $cart, string $requestKey): Invoice
    {
        $previous = Purchase::where('user_id', $user->id)->where('request_key', $requestKey)->first();
        if ($previous) {
            return $previous->invoice;
        }
        $quote = $this->quote($cart);
        $guardian = $user->person?->guardian;
        abort_unless($guardian, 422, 'Periksa profil orang tua.');
        $purchase = Purchase::create(['guardian_id' => $guardian->id, 'user_id' => $user->id, 'period_id' => $quote['period_id'], 'request_key' => $requestKey, 'status' => 'open']);
        $purchase->items()->createMany($quote['items']);
        $invoice = $purchase->invoice()->create(['total' => $quote['total'], 'status' => 'unpaid', 'review' => false]);
        $invoice->events()->create(['kind' => 'invoice', 'state' => 'unpaid']);
        Notice::bill($invoice);

        return $invoice;
    }

    public function eligible(User $user): bool
    {
        return $user->accountStatus() === 'pending_payment' && $user->email_verified_at
            && Purchase::whereUserId($user->id)->exists()
            && ! Purchase::whereUserId($user->id)->whereHas('invoice', fn ($q) => $q->where(fn ($f) => $f->whereNotIn('status', ['expired', 'failed'])->orWhere('review', true)))->exists();
    }

    public function confirm(string $token): void
    {
        [$owner,$data] = Links::read($token, 'repeat');
        DB::transaction(function () use ($owner, $data) {
            $user = User::lockForUpdate()->findOrFail($owner->id);
            $key = 'repeat-'.$data['previous'];
            if (Purchase::whereUserId($user->id)->whereRequestKey($key)->exists()) {
                return;
            }
            Invoice::whereHas('purchase', fn ($q) => $q->whereUserId($user->id))->lockForUpdate()->get();
            abort_unless($this->eligible($user) && $user->email === $owner->email, 409, 'Pembelian ulang tidak tersedia.');
            $previous = Purchase::whereUserId($user->id)->orderByDesc('id')->firstOrFail();
            abort_unless($previous->id === $data['previous'], 409, 'Gunakan tautan terbaru.');
            $previous->update(['status' => 'replaced']);
            $this->create($user,$data['cart'],$key);
        });
    }
}
