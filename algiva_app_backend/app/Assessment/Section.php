<?php

namespace App\Assessment;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Section extends Model
{
    use HasUuids;

    protected $table = 'assessment_sections';

    public $timestamps = false;

    protected $fillable = ['key', 'parent', 'name', 'description', 'position', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(Version::class);
    }

    public function indicators(): HasMany
    {
        return $this->hasMany(Indicator::class)->orderBy('position')->orderBy('id');
    }
}
