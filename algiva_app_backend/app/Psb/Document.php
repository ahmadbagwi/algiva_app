<?php

namespace App\Psb;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    use HasUuids;

    protected $table = 'psb_documents';

    public function entry(): BelongsTo
    {
        return $this->belongsTo(Entry::class, 'entry_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    protected $hidden = ['path'];

    protected $fillable = ['entry_id', 'user_id', 'source', 'field', 'original', 'path', 'mime', 'size'];

    protected function casts(): array
    {
        return ['size' => 'integer'];
    }
}
