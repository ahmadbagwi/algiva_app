<?php

namespace App\Psb;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attempt extends Model
{
    use HasUuids;

    protected $table = 'psb_attempts';

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    protected $hidden = ['token', 'redirect_url'];

    protected $fillable = ['invoice_id', 'status', 'token', 'redirect_url', 'expires_at', 'gateway_id'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'token' => 'encrypted', 'redirect_url' => 'encrypted'];
    }
}
