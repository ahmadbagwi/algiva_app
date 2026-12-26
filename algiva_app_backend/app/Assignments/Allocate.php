<?php

namespace App\Assignments;

use App\Assessment\Template;
use App\Assessment\Version;
use App\Models\Classroom;
use App\Models\Employee;
use App\Models\Student;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Allocate
{
    public function __construct(private readonly Roster $roster) {}

    public function create(array $input, string $actor): array
    {
        try {
            return DB::transaction(function () use ($input, $actor) {
                $p = Period::lockForUpdate()->findOrFail($input['period_id']);
                $template = Template::lockForUpdate()->findOrFail($p->version->template_id);
                $v = Version::lockForUpdate()->findOrFail($p->version_id);
                $this->roster->ensure($p->active && $template->active && $v->status === 'published', 'Periode, template atau versi tidak tersedia untuk penugasan baru.');
                $this->roster->ensure($p->year_id === $p->semester->year_id, 'Semester telah berubah. Periksa tahun ajaran.');
                $room = $v->target === 'student' ? Classroom::lockForUpdate()->findOrFail($input['classroom_id'] ?? null) : null;
                $base = ['period_id' => $p->id, 'year_id' => $p->year_id, 'semester_id' => $p->semester_id, 'version_id' => $v->id, 'template_id' => $template->id, 'creator_id' => $actor, 'starts_at' => $p->starts_at, 'ends_at' => $p->ends_at, 'status' => $p->starts_at->isFuture() ? 'scheduled' : 'assigned',
                    'snapshot' => ['year' => $p->year->name, 'semester' => $p->semester->name, 'slot' => $p->slot, 'template' => $v->name, 'version' => $v->number, 'grade' => $v->grade_label, 'classroom' => $room?->name, 'period' => $p->name]];
                $created = [];
                foreach (collect($input['participants'])->sortBy('id') as $row) {
                    $id = $row['id'];
                    if ($room) {
                        $student = Student::lockForUpdate()->findOrFail($id);
                        $this->roster->ensure($this->roster->students($p, $room)->whereStudentId($id)->lockForUpdate()->first() !== null, 'Siswa tidak terdaftar di kelas untuk semester tersebut.');
                        $this->roster->ensure(! empty($input['teacher_id']), 'Pilih guru penilai.');
                        $raters = ['teacher' => $input['teacher_id']];
                        $subject = ['student_id' => $id, 'participant' => $student->person->name, 'classroom_id' => $room->id, 'grade_id' => $room->grade_id, 'stage_id' => $room->grade->stage_id];
                    } else {
                        $employee = Employee::lockForUpdate()->findOrFail($id);
                        $this->roster->ensure(! Assignment::whereEmployeeId($id)->whereYearId($p->year_id)->where('status', '!=', 'cancelled')->where('version_id', '!=', $v->id)->exists(), 'Satu siklus ABS peserta harus memakai versi dan skala yang sama.');
                        $subject = ['employee_id' => $id, 'participant' => $employee->person->name];
                        $raters = [];
                        if ($row['self'] ?? false) {
                            $raters['self'] = $id;
                        }
                        if (! empty($row['manager_id'])) {
                            $raters['manager'] = $row['manager_id'];
                        }
                        $this->roster->ensure($raters !== [], 'Pilih Self atau manager untuk setiap SDM.');
                    }
                    foreach ($raters as $kind => $rater) {
                        $this->roster->ensure(in_array($kind, $v->rules['raters'], true), 'Jenis penilai tidak sesuai versi.');
                        $fields = $this->roster->assessor($p, $kind, $id, $room?->id, $rater);
                        $task = Assignment::create($base + $subject + $fields + ['kind' => $kind]);
                        $task->audit($actor, 'created');
                        $created[] = $task->id;
                    }
                }

                return $created;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['assignment' => 'Ada tugas ganda untuk semester ini. Seluruh kelompok dibatalkan.']);
        }
    }
}
