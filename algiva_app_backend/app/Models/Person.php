<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Person extends Model
{
    use HasUuids;

    protected $fillable = ['code', 'name', 'user_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class, 'person_id');
    }

    public function guardian(): HasOne
    {
        return $this->hasOne(Guardian::class, 'person_id');
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class, 'person_id');
    }
}
