<?php

namespace App\Assessment;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Option extends Model
{
    use HasUuids;

    protected $table = 'assessment_options';

    public $timestamps = false;

    protected $fillable = ['label', 'value', 'score', 'position'];

    protected function casts(): array
    {
        return ['score' => 'float'];
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(Indicator::class);
    }
}
