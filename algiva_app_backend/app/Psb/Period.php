<?php

namespace App\Psb;

use App\Models\AcademicYear;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Period extends Model
{
    use HasUuids;

    protected $table = 'psb_periods';

    public function year(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'year_id');
    }

    protected $fillable = ['year_id', 'name', 'opens_at', 'closes_at', 'deadline', 'active'];

    protected function casts(): array
    {
        return ['opens_at' => 'datetime', 'closes_at' => 'datetime', 'deadline' => 'datetime', 'active' => 'boolean'];
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class, 'period_id');
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class, 'period_id');
    }

    public function open(): bool
    {
        return $this->active && now()->betweenIncluded($this->opens_at, $this->closes_at);
    }
}
