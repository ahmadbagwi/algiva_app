<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Classroom extends Model
{
    use HasUuids;

    protected $fillable = ['year_id', 'grade_id', 'name'];

    public function year(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'year_id');
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class, 'grade_id');
    }

    public function teachings(): HasMany
    {
        return $this->hasMany(Teaching::class, 'classroom_id');
    }

    public function placements(): HasMany
    {
        return $this->hasMany(Placement::class, 'classroom_id');
    }
}
