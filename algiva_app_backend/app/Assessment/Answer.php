<?php

namespace App\Assessment;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Answer extends Model
{
    use HasUuids;

    protected $table = 'assessment_answers';

    protected $fillable = ['version_id', 'indicator_id', 'option_id', 'choice', 'numeric_value', 'narrative'];

    protected function casts(): array
    {
        return ['numeric_value' => 'float'];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(Indicator::class);
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(Option::class);
    }

    public function value(): string|float
    {
        return $this->choice ?? $this->narrative ?? $this->numeric_value;
    }
}
