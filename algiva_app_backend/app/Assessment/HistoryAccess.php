<?php

namespace App\Assessment;

use App\Assignments\Assignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class HistoryAccess
{
    public function admin(User $user): bool
    {
        return $user->hasAnyRole(['Superadmin', 'Operator']) && $user->can('assessment.assign') && $user->can('assessment.results');
    }

    public function scope(User $user, string $target): Builder
    {
        $student = $target === 'student';
        $query = Assignment::whereNotNull($student ? 'student_id' : 'employee_id');
        if ($this->admin($user)) {
            return $query;
        }

        abort_unless($user->can('assessment.tasks') && $user->hasAnyRole($student ? ['Guru'] : ['Guru', 'SDM', 'Manager']), 403);

        return $query->whereRaterUserId($user->id)->whereHas('rater.person', fn ($q) => $q->whereUserId($user->id));
    }

    // No publication exists yet. A family link alone must never grant internal access.
    public function guardianCanRead(User $user, Assignment $task): bool
    {
        return $user->hasRole('Orangtua') && $task->student_id && $task->status === 'completed'
            && $task->student->guardians()->whereHas('person', fn ($q) => $q->whereUserId($user->id))->exists()
            && $this->publishedForFamilies($task);
    }

    private function publishedForFamilies(Assignment $task): bool
    {
        return false;
    }
}
