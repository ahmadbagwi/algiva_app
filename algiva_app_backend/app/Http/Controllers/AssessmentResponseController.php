<?php

namespace App\Http\Controllers;

use App\Assessment\Answer;
use App\Assessment\AssessmentResponses;
use App\Assignments\Assignment;
use App\Assignments\Period;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssessmentResponseController extends Controller
{
    private function tasks(Request $request): Builder
    {
        return $request->routeIs('staff.*')
            ? Assignment::whereIn('kind', ['self', 'manager'])->whereNotNull('employee_id')
            : Assignment::whereKind('teacher')->whereNotNull('student_id');
    }

    public function monitor(Request $request)
    {
        $data = $request->validate(['year_id' => 'required|uuid|exists:academic_years,id', 'page' => 'integer|min:1']);
        $people = Employee::with('person:id,name')->orderBy('code')->paginate(20);
        $tasks = $this->tasks($request)->whereYearId($data['year_id'])->whereIn('employee_id', $people->pluck('id'))
            ->where('status', '!=', 'cancelled')->get()->groupBy('employee_id');

        return $people->through(function ($person) use ($tasks) {
            $components = $tasks->get($person->id, collect())->mapWithKeys(fn ($task) => [
                $task->snapshot['slot'].'_'.$task->kind => $task->only(['id', 'status']),
            ]);

            return ['id' => $person->id, 'name' => $person->person->name, 'code' => $person->code, 'components' => (object) $components->all(),
                'complete' => $components->where('status', 'completed')->count() === 4];
        });
    }

    private function owned(Request $request): Builder
    {
        $actor = $request->user()->id;

        return $this->tasks($request)->whereRaterUserId($actor)->whereHas('rater.person', fn ($q) => $q->whereUserId($actor));
    }

    public function filters(Request $request): array
    {
        $tasks = $this->owned($request)->with('period:id,name')->get(['classroom_id', 'period_id', 'snapshot']);

        return ['rooms' => $tasks->map(fn ($a) => ['id' => $a->classroom_id, 'name' => $a->snapshot['classroom'].' · '.$a->snapshot['year']])->unique('id')->values(),
            'periods' => $tasks->pluck('period')->unique('id')->values()];
    }

    public function show(Request $request, string $id): array
    {
        $task = $this->owned($request)->where('status', '!=', 'cancelled')->findOrFail($id);

        return $this->renderTask($task, true);
    }

    public function result(Request $request, string $id): array
    {
        $task = $this->tasks($request)->whereStatus('completed')->whereHas('submission', fn ($q) => $q->whereNotNull('finalized_at'))->findOrFail($id);

        return $this->renderTask($task, false);
    }

    public function save(Request $request, string $id, AssessmentResponses $responses): array
    {
        $data = $request->validate(['action' => 'required|in:draft,final', 'revision' => 'required|integer|min:0', 'answers' => 'present|array']);
        $periodId = $this->owned($request)->findOrFail($id)->period_id;

        return DB::transaction(function () use ($request, $id, $periodId, $data, $responses) {
            // Match the period-first lock order used by schedule changes.
            $period = Period::lockForUpdate()->findOrFail($periodId);
            $task = $this->owned($request)->lockForUpdate()->findOrFail($id);
            $task->setRelation('period', $period);
            $submission = $task->submission;
            abort_if($submission?->finalized_at || $task->status === 'completed', 409, 'Penilaian sudah final.');
            abort_unless($task->windowOpen(), 403, 'Jadwal penilaian belum dibuka atau sudah ditutup.');
            abort_unless(($submission?->revision ?? 0) === (int) $data['revision'], 409, 'Draf telah berubah. Muat ulang sebelum melanjutkan.');
            $task->load('version.sections.indicators.options');
            abort_unless($task->version->target === ($task->kind === 'teacher' ? 'student' : 'staff'), 404);
            $final = $data['action'] === 'final';
            $previous = $submission?->answers->keyBy('indicator_id') ?? collect();
            // Omitted keys preserve the previous answer. An explicit null clears it.
            $values = array_replace($previous->map(fn (Answer $a) => $a->value())->all(), $data['answers']);
            $rows = $responses->validate($task->version, $values, $final);
            $submission ??= $task->submission()->make(['version_id' => $task->version_id, 'assessor_id' => $request->user()->id]);
            $submission->revision = ($submission->revision ?? 0) + 1;
            if ($final) {
                $submission->finalized_at = now();
            }
            $submission->save();
            foreach ($previous as $key => $answer) {
                if (! isset($rows[$key])) {
                    $answer->delete();
                }
            }
            foreach ($rows as $key => $fields) {
                $answer = $previous->get($key) ?? $submission->answers()->make(['version_id' => $task->version_id, 'indicator_id' => $key]);
                $answer->fill($fields);
                if ($answer->isDirty()) {
                    $answer->save();
                }
            }
            $before = $task->record();
            $task->status = $final ? 'completed' : 'in_progress';
            $task->save();
            if ($before['status'] !== $task->status) {
                $task->audit($request->user()->id, $final ? 'finalized' : 'started', $before);
            }
            $task->setRelation('submission', $submission->load('answers'));

            return $this->renderTask($task, true);
        }, 3);
    }

    private function renderTask(Assignment $task, bool $owner): array
    {
        $task->loadMissing('period', 'version.sections.indicators.options', 'submission.answers');
        abort_unless($task->version->target === ($task->kind === 'teacher' ? 'student' : 'staff'), 404);
        $s = $task->submission;
        $self = null;
        if ($owner && $task->kind === 'manager') {
            $peer = Assignment::whereKind('self')->whereStatus('completed')
                ->whereEmployeeId($task->employee_id)->whereYearId($task->year_id)
                ->whereSemesterId($task->semester_id)->whereVersionId($task->version_id)
                ->whereHas('submission', fn ($q) => $q->whereNotNull('finalized_at'))
                ->with('submission.answers')->first();
            if ($peer) {
                $self = (object) $peer->submission->answers->mapWithKeys(fn (Answer $a) => [$a->indicator_id => $a->value()])->all();
            }
        }

        return [
            'task' => $task->only(['id', 'kind', 'participant', 'assessor', 'status', 'starts_at', 'ends_at', 'snapshot']),
            'version' => $task->version, 'self_answers' => $self,
            'editable' => $owner && ! $s?->finalized_at && $task->windowOpen(),
            'revision' => $s?->revision ?? 0,
            'saved_at' => $s?->updated_at,
            'finalized_at' => $s?->finalized_at,
            'answers' => (object) ($s?->answers->mapWithKeys(fn (Answer $a) => [$a->indicator_id => $a->value()])->all() ?? []),
        ];
    }
}
