<?php

namespace App\Assessment;

use App\Models\Grade;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Version extends Model
{
    use HasUuids;

    protected $table = 'assessment_versions';

    public $timestamps = true;

    protected $fillable = ['name', 'description', 'target', 'grade_id', 'grade_label', 'rules', 'number'];

    protected function casts(): array
    {
        return ['rules' => 'array'];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(Template::class);
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class)->orderBy('position')->orderBy('id');
    }
}
