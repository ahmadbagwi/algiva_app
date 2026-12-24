<?php

namespace App\Psb;

use App\Models\Guardian;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Purchase extends Model
{
    use HasUuids;

    protected $table = 'psb_purchases';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class, 'period_id');
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    protected $fillable = ['user_id', 'guardian_id', 'period_id', 'request_key', 'status'];

    protected function casts(): array
    {
        return [];
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'purchase_id');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class, 'purchase_id');
    }
}
