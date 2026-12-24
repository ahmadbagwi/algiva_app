<?php

namespace App\Psb;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasUuids;

    protected $table = 'psb_invoices';

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class, 'purchase_id');
    }

    protected $fillable = ['purchase_id', 'total', 'status', 'review'];

    protected function casts(): array
    {
        return ['total' => 'integer', 'review' => 'boolean'];
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class, 'invoice_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'invoice_id');
    }
}
