<?php

namespace App\Master;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Employee;
use App\Models\Grade;
use App\Models\Guardian;
use App\Models\Guardianship;
use App\Models\Person;
use App\Models\Placement;
use App\Models\School;
use App\Models\Semester;
use App\Models\Stage;
use App\Models\Student;
use App\Models\Supervision;
use App\Models\Teaching;
use Illuminate\Database\Eloquent\Model;

final class Catalog
{
    // Only these resources and fields can be addressed by the master API.
    public const MODELS = [
        'schools' => School::class, 'academic-years' => AcademicYear::class, 'semesters' => Semester::class,
        'stages' => Stage::class, 'grades' => Grade::class, 'classrooms' => Classroom::class,
        'people' => Person::class, 'students' => Student::class, 'guardians' => Guardian::class,
        'employees' => Employee::class, 'guardianships' => Guardianship::class,
        'teachings' => Teaching::class, 'placements' => Placement::class, 'supervisions' => Supervision::class,
    ];

    public const REFERENCES = [
        'year_id' => 'academic-years', 'stage_id' => 'stages', 'grade_id' => 'grades', 'person_id' => 'people',
        'student_id' => 'students', 'guardian_id' => 'guardians', 'teacher_id' => 'employees',
        'classroom_id' => 'classrooms', 'employee_id' => 'employees', 'manager_id' => 'employees', 'user_id' => 'users',
    ];

    public static function model(string $resource): Model
    {
        abort_unless(isset(self::MODELS[$resource]), 404);

        return new (self::MODELS[$resource]);
    }

    public static function fields(Model $model, bool $admin): array
    {
        return array_values(array_diff($model->getFillable(), $admin ? [] : ['user_id']));
    }

    public static function label(Model $row): string
    {
        return match (true) {
            $row instanceof Classroom => $row->name.' · '.$row->grade->name.' · '.$row->year->name,
            $row instanceof Grade => $row->name.' · '.$row->stage->name,
            $row instanceof Person => $row->name.' · '.$row->code,
            $row instanceof Student, $row instanceof Employee, $row instanceof Guardian => $row->person->name.' · '.($row->code ?? $row->person->code),
            default => (string) $row->name,
        };
    }

    public static function includes(Model $model, bool $admin): array
    {
        $paths = [];
        foreach (self::fields($model, $admin) as $field) {
            $prefix = substr($field, 0, -3);
            foreach (match (self::REFERENCES[$field] ?? null) {
                'users' => [':id,name,email'],
                'students','guardians','employees' => ['.person'],
                'classrooms' => ['.grade', '.year'],
                'grades' => ['.stage'],
                null => [],
                default => [''],
            } as $suffix) {
                $paths[] = $prefix.$suffix;
            }
        }

        return $paths;
    }

    public static function present(Model $row, bool $admin): array
    {
        $fields = self::fields($row, $admin);
        $labels = [];
        foreach (array_intersect($fields, array_keys(self::REFERENCES)) as $field) {
            $target = $row->{substr($field, 0, -3)};
            if ($target) {
                $labels[$field] = $field === 'user_id' ? $target->email : self::label($target);
            }
        }

        return ['id' => $row->id, 'label' => self::label($row), 'labels' => $labels] + $row->only($fields);
    }
}
