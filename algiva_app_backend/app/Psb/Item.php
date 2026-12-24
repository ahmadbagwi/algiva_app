<?php

namespace App\Psb;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    use HasUuids;

    protected $table = 'psb_items';

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class, 'purchase_id');
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class, 'offer_id');
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(Version::class, 'version_id');
    }

    protected $fillable = ['purchase_id', 'offer_id', 'version_id', 'name', 'price', 'quantity', 'subtotal'];

    protected function casts(): array
    {
        return ['price' => 'integer', 'quantity' => 'integer', 'subtotal' => 'integer'];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(Entry::class, 'item_id');
    }
}
