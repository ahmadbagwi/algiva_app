<?php

namespace App\Psb;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Version extends Model
{
    use HasUuids;

    protected $table = 'psb_versions';

    public function template(): BelongsTo
    {
        return $this->belongsTo(Template::class, 'template_id');
    }

    protected $fillable = ['template_id', 'number', 'name', 'fields'];

    protected function casts(): array
    {
        return ['number' => 'integer', 'fields' => 'array'];
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class, 'version_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'version_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(Entry::class, 'version_id');
    }
}
