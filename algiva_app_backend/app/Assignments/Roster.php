<?php

namespace App\Assignments;

use App\Models\Classroom;
use App\Models\Employee;
use App\Models\Placement;
use App\Models\Supervision;
use App\Models\Teaching;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class Roster
{
    public function ensure(bool $valid, string $message): void
    {
        if (! $valid) {
            throw ValidationException::withMessages(['assignment' => $message]);
        }
    }

    private function overlap(Builder $query, Period $period): Builder
    {
        return $query->where('starts_on', '<=', $period->semester->ends_on)
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $period->semester->starts_on));
    }

    public function students(Period $period, Classroom $room): Builder
    {
        $this->ensure($period->version->target === 'student' && $room->year_id === $period->year_id && $room->grade_id === $period->version->grade_id, 'Kelas harus sesuai tahun ajaran dan tingkat instrumen.');

        return $this->overlap(Placement::whereClassroomId($room->id), $period);
    }

    public function supervisors(Period $period): Builder
    {
        return $this->overlap(Supervision::query(), $period);
    }

    public function eligible(Employee $employee): bool
    {
        $account = $employee->person->user;

        return $account && $account->active && $account->hasAnyRole(['Guru', 'SDM', 'Manager']) && $account->can('assessment.tasks');
    }

    public function option(Employee $employee, bool $teacher = false): array
    {
        return ['id' => $employee->id, 'name' => $employee->person->name, 'code' => $employee->code, 'ready' => $this->eligible($employee) && (! $teacher || $employee->person->user->hasRole('Guru'))];
    }

    public function candidates(Period $period, ?string $classroom): array
    {
        if ($period->version->target === 'student') {
            $room = Classroom::findOrFail($classroom);
            $participants = $this->students($period, $room)->with('student.person')->get()->unique('student_id')->map(fn ($p) => ['id' => $p->student_id, 'name' => $p->student->person->name, 'code' => $p->student->code])->values();
            $teachers = $room->teachings()->with('teacher.person.user.roles.permissions')->get()->filter(fn ($t) => $t->teacher->is_teacher)->map(fn ($t) => $this->option($t->teacher, true))->values();

            return compact('participants', 'teachers');
        }
        $employees = Employee::with('person.user.roles.permissions')->get()->keyBy('id');
        $links = $this->supervisors($period)->get()->groupBy('employee_id');
        $participants = $employees->map(function ($person) use ($employees, $links) {
            $managers = $links->get($person->id, collect())->pluck('manager_id')->unique()->map(fn ($id) => $this->option($employees[$id]))->values();

            return $this->option($person) + compact('managers');
        })->values();

        return compact('participants');
    }

    public function assessor(Period $period, string $kind, string $participant, ?string $room, ?string $id): array
    {
        if ($kind === 'self') {
            $this->ensure($id === $participant, 'Penilai Self harus peserta sendiri.');
        }
        if ($kind === 'manager') {
            $this->ensure($id !== $participant && $this->supervisors($period)->whereEmployeeId($participant)->whereManagerId($id)->lockForUpdate()->first() !== null, 'Pilih manager sesuai riwayat penugasan pada semester ini.');
        }
        if ($kind === 'teacher') {
            $this->ensure(Teaching::whereClassroomId($room)->whereTeacherId($id)->lockForUpdate()->first() !== null, 'Guru tidak ditugaskan di kelas ini.');
        }
        $rater = Employee::lockForUpdate()->findOrFail($id);
        $this->ensure($kind !== 'teacher' || $rater->is_teacher, 'Penilai harus guru.');
        $this->ensure($this->eligible($rater), 'Penilai memerlukan akun aktif terhubung dengan role Guru, SDM atau Manager dan izin assessment.tasks.');

        $this->ensure($kind !== 'teacher' || $rater->person->user->hasRole('Guru'), 'Akun guru perlu role Guru.');

        return ['rater_id' => $id, 'rater_user_id' => $rater->person->user_id, 'assessor' => $rater->person->name];
    }
}
