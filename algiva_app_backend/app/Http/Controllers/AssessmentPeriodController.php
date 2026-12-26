<?php

namespace App\Http\Controllers;

use App\Assessment\Version;
use App\Assignments\Assignment;
use App\Assignments\Period;
use App\Assignments\Roster;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AssessmentPeriodController extends Controller
{
    public function index(): array
    {
        return [
            'years' => AcademicYear::with('semesters')->orderByDesc('starts_on')->get(),
            'versions' => Version::with('template:id,code,active')->whereStatus('published')->whereHas('template', fn ($q) => $q->whereActive(true))->get(['id', 'name', 'number', 'template_id', 'target', 'grade_id', 'grade_label']),
            'rooms' => Classroom::with('grade.stage')->orderBy('name')->get(),
            'periods' => Period::with(['version:id,name,number,template_id,target,grade_id,grade_label,status', 'year:id,name', 'semester:id,name'])->withCount('assignments')->orderByDesc('starts_at')->get(),
        ];
    }

    public function candidates(Request $request, Period $period, Roster $roster): array
    {
        $data = $request->validate(['classroom_id' => 'nullable|uuid']);

        return $roster->candidates($period, $data['classroom_id'] ?? null);
    }

    public function write(Request $request, Roster $roster, ?Period $period = null): Period
    {
        $data = $request->validate(['name' => 'required|string|max:180', 'year_id' => 'required|uuid|exists:academic_years,id', 'semester_id' => 'required|uuid|exists:semesters,id', 'version_id' => 'required|uuid|exists:assessment_versions,id', 'slot' => 'nullable|integer|in:1,2', 'active' => 'required|boolean', 'starts_at' => 'required|date', 'ends_at' => 'required|date|after:starts_at']);
        foreach (['starts_at', 'ends_at'] as $key) {
            $data[$key] = Carbon::parse($data[$key])->utc()->startOfSecond();
        }
        $roster->ensure($data['starts_at']->lt($data['ends_at']), 'Waktu berakhir harus sesudah waktu mulai.');

        return DB::transaction(function () use ($request, $period, $data, $roster) {
            $row = $period ? Period::lockForUpdate()->findOrFail($period->id) : new Period;
            AcademicYear::lockForUpdate()->findOrFail($data['year_id']);
            $semester = Semester::lockForUpdate()->findOrFail($data['semester_id']);
            $roster->ensure($semester->year_id === $data['year_id'], 'Semester tidak sesuai tahun ajaran.');
            $version = Version::lockForUpdate()->findOrFail($data['version_id']);
            if (! $row->exists || $row->version_id !== $version->id) {
                $roster->ensure($version->status === 'published' && $version->template?->active, 'Pilih versi terbit dari template aktif.');
            }
            $data['slot'] = $version->target === 'staff' ? ($data['slot'] ?? null) : null;
            $row->fill($data);
            $used = $row->exists && $row->assignments()->exists();
            $roster->ensure(! $used || ! $row->isDirty(['year_id', 'semester_id', 'version_id', 'slot']), 'Periode sudah digunakan. Tahun, semester dan instrumen terkunci.');
            if ($version->target === 'staff') {
                $roster->ensure($row->slot !== null, 'Pilih semester ABS 1 atau 2.');
                $others = Period::whereYearId($row->year_id)->whereNotNull('slot')->when($row->exists, fn ($q) => $q->whereKeyNot($row->id))->get();
                foreach ($others as $other) {
                    $roster->ensure(($other->semester_id === $row->semester_id) === ((int) $other->slot === (int) $row->slot), 'Nomor semester ABS tidak konsisten dalam tahun ini.');
                }
            }
            if ($used && $row->isDirty(['starts_at', 'ends_at'])) {
                foreach ($row->assignments()->whereIn('status', Assignment::OPEN)->lockForUpdate()->get() as $task) {
                    $before = $task->record();
                    $task->update($row->only(['starts_at', 'ends_at']));
                    $task->audit($request->user()->id, 'period_schedule', $before);
                }
            }
            $row->save();

            return $row;
        }, 3);
    }

    public function destroy(Period $period, Roster $roster)
    {
        DB::transaction(function () use ($period, $roster) {
            $period = Period::lockForUpdate()->findOrFail($period->id);
            $roster->ensure(! $period->assignments()->exists(), 'Periode memiliki riwayat. Gunakan nonaktif.');
            $period->delete();
        });

        return response()->noContent();
    }
}
