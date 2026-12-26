<?php

namespace App\Assignments;

use App\Assessment\Submission;
use App\Assessment\Template;
use App\Assessment\Version;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Employee;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Assignment extends Model
{
    use HasUuids;

    protected $table = 'assessment_assignments';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'snapshot' => 'array'];
    }

    public function year(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(Template::class);
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(Version::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rater(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function raterUser(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(History::class);
    }

    public const OPEN = ['scheduled', 'assigned'];

    public const STATUSES = ['scheduled', 'assigned', 'in_progress', 'completed', 'cancelled'];

    public function getStatusAttribute(string $value): string
    {
        return in_array($value, self::OPEN, true) ? ($this->starts_at->isFuture() ? 'scheduled' : 'assigned') : $value;
    }

    public function audit(int|string $actor, string $action, ?array $before = null, ?string $reason = null): void
    {
        $this->histories()->create(['actor_id' => $actor, 'action' => $action, 'before' => $before, 'after' => $this->record(), 'reason' => $reason]);
    }

    public function record(): array
    {
        return $this->only(['rater_id', 'rater_user_id', 'assessor', 'status', 'starts_at', 'ends_at']);
    }

    public function submission(): HasOne
    {
        return $this->hasOne(Submission::class);
    }

    public function studentWindowOpen(): bool
    {
        $now = now();

        return $this->kind === 'teacher' && in_array($this->status, ['assigned', 'in_progress'], true)
        && $this->period->active && $now->betweenIncluded($this->starts_at, $this->ends_at)
        && $now->betweenIncluded($this->period->starts_at, $this->period->ends_at);
    }
}
