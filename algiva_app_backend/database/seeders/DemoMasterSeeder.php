<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Employee;
use App\Models\Grade;
use App\Models\Guardian;
use App\Models\Guardianship;
use App\Models\Person;
use App\Models\Placement;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Supervision;
use App\Models\Teaching;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoMasterSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Data contoh hanya untuk pengujian lokal.');
        }
        DB::transaction(function () {
            $year = AcademicYear::firstOrCreate(['name' => 'Demo 2026/2027'], ['starts_on' => '2026-07-01', 'ends_on' => '2027-06-30']);
            Semester::firstOrCreate(['year_id' => $year->id, 'name' => 'Demo ganjil'], ['starts_on' => '2026-07-01', 'ends_on' => '2026-12-31']);
            $grade = Grade::where('name', 'SD 1')->firstOrFail();
            $room = Classroom::firstOrCreate(['year_id' => $year->id, 'grade_id' => $grade->id, 'name' => 'Demo A']);
            $person = fn ($i) => Person::firstOrCreate(['code' => 'DEMO-'.$i], ['name' => 'Individu Contoh '.$i]);
            $teacher = Employee::firstOrCreate(['person_id' => $person(1)->id], ['code' => 'DEMO-GURU', 'is_teacher' => true]);
            $manager = Employee::firstOrCreate(['person_id' => $person(2)->id], ['code' => 'DEMO-MGR', 'is_teacher' => false]);
            Supervision::firstOrCreate(['employee_id' => $teacher->id, 'starts_on' => $year->starts_on], ['manager_id' => $manager->id]);
            Teaching::firstOrCreate(['teacher_id' => $teacher->id, 'classroom_id' => $room->id]);
            $guardian = Guardian::firstOrCreate(['person_id' => $teacher->person_id]);
            foreach ([3, 4] as $i) {
                $student = Student::firstOrCreate(['person_id' => $person($i)->id], ['code' => 'DEMO-S'.$i]);
                Guardianship::firstOrCreate(['student_id' => $student->id, 'guardian_id' => $guardian->id], ['relationship' => 'Wali']);
                Placement::firstOrCreate(['student_id' => $student->id, 'starts_on' => $year->starts_on], ['classroom_id' => $room->id, 'ends_on' => $year->ends_on]);
            }
        });
    }
}
