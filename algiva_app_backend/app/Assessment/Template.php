<?php

namespace App\Assessment;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Template extends Model
{
    use HasUuids;

    protected $table = 'assessment_templates';

    public $timestamps = true;

    protected $fillable = ['code', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    use SoftDeletes;

    public function versions(): HasMany
    {
        return $this->hasMany(Version::class);
    }
}
