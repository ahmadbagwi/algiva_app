<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicYear extends Model
{
    use HasUuids;

    protected $fillable = ['name', 'starts_on', 'ends_on'];

    public function semesters(): HasMany
    {
        return $this->hasMany(Semester::class, 'year_id');
    }

    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class, 'year_id');
    }
}
