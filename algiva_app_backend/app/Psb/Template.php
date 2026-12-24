<?php

namespace App\Psb;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Template extends Model
{
    use HasUuids;

    protected $table = 'psb_templates';

    protected $fillable = ['name', 'draft'];

    protected function casts(): array
    {
        return ['draft' => 'array'];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(Version::class, 'template_id');
    }
}
