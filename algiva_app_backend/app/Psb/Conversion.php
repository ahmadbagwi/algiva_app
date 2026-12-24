<?php

namespace App\Psb;

use App\Models\Guardianship;
use App\Models\Person;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

class Conversion
{
    // Called inside the locked selection transaction. Only staff can choose an existing code.
    public function admit(Entry $entry, ?string $code): void
    {
        if ($entry->student_id) {
            return;
        }
        $answers = $entry->answers;
        $guardian = $entry->item->purchase->guardian;
        abort_unless($guardian->person->user_id === $entry->user_id, 422, 'Tautan akun wali berubah. Periksa data master.');
        abort_unless($guardian, 422, 'Periksa hubungan akun dan wali.');
        $name = trim($answers['full_name']);
        $birth = $answers['birth_date'];
        if ($code) {
            $student = Student::whereCode(mb_strtoupper($code))->lockForUpdate()->first();
            abort_unless($student && mb_strtolower($student->person->name) === mb_strtolower($name) && (! $student->birth_date || $student->birth_date === $birth), 422, 'Data siswa tidak cocok. Periksa kode dan identitas.');
        } else {
            if (DB::getDriverName() === 'pgsql') {
                DB::select('select pg_advisory_xact_lock(hashtext(?))', [mb_strtolower($name)]);
            }
            $possible = Student::whereHas('person', fn ($q) => $q->whereRaw('lower(name) = ?', [mb_strtolower($name)]))
                ->where(fn ($q) => $q->whereNull('birth_date')->orWhere('birth_date', $birth))->exists();
            abort_if($possible, 422, 'Ada kandidat siswa yang sama. Periksa master dan masukkan kode siswa yang sesuai.');
            $person = Person::create(['name' => $name, 'code' => 'P-'.$entry->id]);
            $student = new Student(['person_id' => $person->id, 'code' => 'S-'.$entry->id]);
        }
        abort_if($student->person_id === $guardian->person_id, 422);
        $student->birth_date ??= $birth;
        $student->address ??= $answers['address'];
        $student->save();
        Guardianship::firstOrCreate(['guardian_id' => $guardian->id, 'student_id' => $student->id], ['relationship' => 'Wali PSB']);
        $entry->student_id = $student->id;
    }
}
