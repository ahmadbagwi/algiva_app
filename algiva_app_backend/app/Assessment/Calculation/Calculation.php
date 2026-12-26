<?php

namespace App\Assessment\Calculation;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Calculation extends Model
{
    use HasUuids;

    protected $table = 'assessment_calculations';

    protected $guarded = ['id'];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['rule' => 'array', 'sources' => 'array', 'scores' => 'array', 'calculated_at' => 'immutable_datetime'];
    }
}
