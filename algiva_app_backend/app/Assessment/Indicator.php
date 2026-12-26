<?php

namespace App\Assessment;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Indicator extends Model
{
    use HasUuids;

    protected $table = 'assessment_indicators';

    public $timestamps = false;

    protected $fillable = ['version_id', 'key', 'name', 'description', 'position', 'active', 'required', 'type', 'scale', 'weight'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'required' => 'boolean', 'scale' => 'array', 'weight' => 'float'];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(Version::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(Option::class)->orderBy('position')->orderBy('id');
    }
}
