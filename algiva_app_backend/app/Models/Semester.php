<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Semester extends Model
{
    use HasUuids;

    protected $fillable = ['year_id', 'name', 'starts_on', 'ends_on'];

    public function year(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'year_id');
    }
}
