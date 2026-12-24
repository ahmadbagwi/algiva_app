<?php

namespace App\Psb;

use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Entry extends Model
{
    use HasUuids;

    protected $table = 'psb_entries';

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(Version::class, 'version_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    protected $fillable = ['item_id', 'slot', 'user_id', 'version_id', 'student_id', 'status', 'verification', 'selection', 'note', 'answers', 'saved_at', 'submitted_at'];

    protected function casts(): array
    {
        return ['slot' => 'integer', 'answers' => 'array', 'saved_at' => 'datetime', 'submitted_at' => 'datetime'];
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'entry_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'entry_id');
    }
}
