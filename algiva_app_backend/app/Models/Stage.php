<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stage extends Model
{
    use HasUuids;

    protected $fillable = ['name'];

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class, 'stage_id');
    }
}
