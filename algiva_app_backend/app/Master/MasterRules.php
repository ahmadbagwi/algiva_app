<?php

namespace App\Master;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Employee;
use App\Models\Grade;
use App\Models\Guardian;
use App\Models\Guardianship;
use App\Models\Placement;
use App\Models\School;
use App\Models\Semester;
use App\Models\Stage;
use App\Models\Student;
use App\Models\Supervision;
use App\Models\Teaching;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class MasterRules
{
    public function validate(Request $request, Model $row, bool $admin): array
    {
        $rules = ['user_id' => 'prohibited'];
        foreach (Catalog::fields($row, $admin) as $field) {
            $required = in_array($field, ['phone', 'address', 'user_id']) || ($field === 'ends_on' && ($row instanceof Placement || $row instanceof Supervision)) ? 'nullable' : 'required';
            if (isset(Catalog::REFERENCES[$field])) {
                $resource = Catalog::REFERENCES[$field];
                $table = $resource === 'users' ? 'users' : Catalog::model($resource)->getTable();
                $rules[$field] = ['bail', $required, 'uuid:7', Rule::exists($table, 'id')];
            } else {
                $rules[$field] = match ($field) {
                    'starts_on' => ['required', 'date_format:Y-m-d'],
                    'ends_on' => [$required, 'date_format:Y-m-d', 'after_or_equal:starts_on'],
                    'is_teacher' => ['required', 'boolean'],
                    default => [$required, 'string', 'max:255'],
                };
            }
            if (in_array($field, ['user_id', 'person_id', 'code']) || ($field === 'name' && ($row instanceof AcademicYear || $row instanceof Stage))) {
                $rules[$field][] = Rule::unique($row->getTable(), $field)->ignore($row);
            }
        }
        if ($row instanceof Supervision) {
            $rules['manager_id'][] = 'different:employee_id';
            $request->merge(array_map(fn ($id) => is_string($id) ? strtolower($id) : $id, $request->only('manager_id', 'employee_id')));
        }
        if ($request->has('code') && is_string($request->code)) {
            $request->merge(['code' => mb_strtoupper($request->code)]);
        }
        $data = $request->validate($rules);

        return array_intersect_key($data, array_flip(Catalog::fields($row, $admin)));
    }

    private function reject(bool $condition, string $field, string $reason): void
    {
        if ($condition) {
            throw ValidationException::withMessages([$field => $reason]);
        }
    }

    public function check(Model $row): void
    {
        if ($row instanceof School) {
            $this->reject(! $row->exists && School::exists(), 'name', 'Identitas sekolah sudah tersedia.');
        }
        if ($row instanceof AcademicYear && $row->exists) {
            $this->reject($row->semesters()->where(fn ($q) => $q->where('starts_on', '<', $row->starts_on)->orWhere('ends_on', '>', $row->ends_on))->exists(), 'ends_on', 'Semester berada di luar rentang baru.');
            $this->reject(Placement::withTrashed()->whereIn('classroom_id', $row->classrooms()->select('id'))->where(fn ($q) => $q->where('starts_on', '<', $row->starts_on)->orWhere('starts_on', '>', $row->ends_on)->orWhere('ends_on', '>', $row->ends_on))->exists(), 'ends_on', 'Penempatan berada di luar rentang baru.');
        }
        if ($row instanceof Semester || $row instanceof Classroom) {
            $year = AcademicYear::lockForUpdate()->findOrFail($row->year_id);
            if ($row instanceof Semester) {
                $this->reject($row->starts_on < $year->starts_on || $row->ends_on > $year->ends_on, 'ends_on', 'Semester harus berada dalam tahun ajaran.');
            }
        }
        if ($row instanceof Classroom && $row->exists && $row->isDirty(['year_id', 'grade_id'])) {
            $this->reject($row->placements()->withTrashed()->exists() || $row->teachings()->withTrashed()->exists(), 'grade_id', 'Kelas sudah digunakan. Buat kelas baru.');
        }
        if ($row instanceof Grade && $row->exists && $row->isDirty('stage_id')) {
            $this->reject($row->classrooms()->exists(), 'stage_id', 'Tingkat sudah digunakan.');
        }
        if ($row instanceof Employee && ! $row->is_teacher && $row->exists) {
            $this->reject($row->teachings()->exists(), 'is_teacher', 'Guru masih memiliki penugasan.');
        }
        if ($row instanceof Teaching) {
            $this->reject(! Employee::lockForUpdate()->findOrFail($row->teacher_id)->is_teacher, 'teacher_id', 'Pilih SDM berstatus guru.');
        }
        if ($row instanceof Guardianship) {
            $student = Student::findOrFail($row->student_id);
            $this->reject($student->person_id === Guardian::findOrFail($row->guardian_id)->person_id, 'guardian_id', 'Siswa tidak dapat menjadi wali dirinya sendiri.');
        }
        if ($row instanceof Placement || $row instanceof Supervision) {
            $key = $row instanceof Placement ? 'student_id' : 'employee_id';
            $target = $row instanceof Placement ? Student::class : Employee::class;
            $target::lockForUpdate()->findOrFail($row->$key);
            if ($row instanceof Placement) {
                $room = Classroom::lockForUpdate()->findOrFail($row->classroom_id);
                $year = AcademicYear::lockForUpdate()->findOrFail($room->year_id);
                $this->reject($row->starts_on < $year->starts_on || $row->starts_on > $year->ends_on || $row->ends_on > $year->ends_on, 'starts_on', 'Penempatan harus berada dalam tahun ajaran kelas.');
                $row->ends_on ??= $year->ends_on;
            }
            $query = $row->newQuery()->where($key, $row->$key)->where('starts_on', '<=', $row->ends_on ?? '9999-12-31')
                ->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $row->starts_on));
            if ($row->exists) {
                $query->whereKeyNot($row->id);
                $this->reject($row->isDirty([$key, 'starts_on', $row instanceof Placement ? 'classroom_id' : 'manager_id']), $key, 'Akhiri periode lalu buat catatan baru.');
            }
            $this->reject($query->exists(), 'starts_on', 'Periode bertumpang tindih dengan riwayat sebelumnya.');
        }
        $this->reject($row->exists && $row->isDirty('person_id'), 'person_id', 'Profil tidak dapat dipindahkan ke individu lain.');
    }
}
