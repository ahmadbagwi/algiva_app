<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    use HasUuids;

    protected $fillable = ['person_id', 'code', 'is_teacher'];

    protected function casts(): array
    {
        return ['is_teacher' => 'boolean'];
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'person_id');
    }

    public function teachings(): HasMany
    {
        return $this->hasMany(Teaching::class, 'teacher_id');
    }

    public function supervisions(): HasMany
    {
        return $this->hasMany(Supervision::class, 'employee_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Supervision::class, 'manager_id');
    }

    public function classrooms(): BelongsToMany
    {
        return $this->belongsToMany(Classroom::class, 'teachings', 'teacher_id', 'classroom_id')->wherePivotNull('deleted_at');
    }
}
