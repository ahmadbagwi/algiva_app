<?php

namespace App\Http\Controllers;

use App\Assignments\Allocate;
use App\Assignments\Assignment;
use App\Assignments\Period;
use App\Assignments\Roster;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AssignmentController extends Controller
{
    private function visible(Request $request): Builder
    {
        $query = Assignment::with('period:id,name,active');
        if ($request->routeIs('tasks.*')) {
            $user = $request->user()->id;
            if (! $request->user()->hasAnyRole(['Guru', 'SDM', 'Manager'])) {
                $query->whereKind('teacher');
            }
            $query->whereRaterUserId($user)->whereHas('rater.person', fn ($q) => $q->whereUserId($user));
        }

        return $query;
    }

    public function index(Request $request)
    {
        $fields = ['year_id', 'semester_id', 'period_id', 'template_id', 'stage_id', 'classroom_id', 'rater_id', 'student_id', 'employee_id'];
        $data = $request->validate(array_fill_keys($fields, 'nullable|uuid') + ['kind' => 'nullable|in:self,manager,teacher', 'target' => 'nullable|in:student,staff', 'status' => ['nullable', Rule::in(Assignment::STATUSES)], 'participant' => 'nullable|string|max:150', 'assessor' => 'nullable|string|max:150', 'page' => 'integer|min:1|max:1000000']);
        $query = $this->visible($request);
        foreach ([...$fields, 'kind'] as $field) {
            if (isset($data[$field])) {
                $query->where($field, $data[$field]);
            }
        }
        if (isset($data['target'])) {
            $query->whereNotNull($data['target'] === 'student' ? 'student_id' : 'employee_id');
        }
        foreach (['participant', 'assessor'] as $field) {
            if (isset($data[$field])) {
                $query->whereLike($field, '%'.$data[$field].'%');
            }
        }
        if (isset($data['status'])) {
            $state = $data['status'];
            if (in_array($state, Assignment::OPEN, true)) {
                $query->whereIn('status', Assignment::OPEN)->where('starts_at', $state === 'scheduled' ? '>' : '<=', now());
            } else {
                $query->whereStatus($state);
            }
        }

        return $query->orderByDesc('id')->paginate(15);
    }

    public function show(Request $request, string $id): Assignment
    {
        $query = $this->visible($request);
        if (! $request->routeIs('tasks.*')) {
            $query->with(['histories' => fn ($q) => $q->with('actor:id,name')->orderByDesc('id'), 'creator:id,name']);
        }

        return $query->findOrFail($id);
    }

    public function create(Request $request, Allocate $allocate)
    {
        $input = $request->validate(['period_id' => 'required|uuid|exists:assessment_periods,id', 'classroom_id' => 'nullable|uuid', 'teacher_id' => 'nullable|uuid', 'participants' => 'required|list|array|min:1|max:500', 'participants.*' => 'array:id,self,manager_id', 'participants.*.id' => 'required|uuid|distinct', 'participants.*.self' => 'boolean', 'participants.*.manager_id' => 'nullable|uuid']);

        return response()->json(['ids' => $allocate->create($input, $request->user()->id)], 201);
    }

    public function change(Request $request, Assignment $assignment, Roster $roster)
    {
        $data = $request->validate(['action' => 'required|in:schedule,reassign,cancel', 'reason' => 'nullable|string|max:500', 'rater_id' => 'required_if:action,reassign|uuid', 'starts_at' => 'required_if:action,schedule|date', 'ends_at' => 'required_if:action,schedule|date|after:starts_at']);

        return DB::transaction(function () use ($assignment, $roster, $request, $data) {
            $period = Period::lockForUpdate()->findOrFail($assignment->period_id);
            $task = Assignment::lockForUpdate()->findOrFail($assignment->id);
            $roster->ensure(in_array($task->status, Assignment::OPEN, true), 'Tugas telah dipakai atau dibatalkan.');
            $before = $task->record();
            switch ($data['action']) {
                case 'cancel':$task->status = 'cancelled';
                    break;
                case 'schedule':
                    $start = Carbon::parse($data['starts_at'])->utc()->startOfSecond();
                    $end = Carbon::parse($data['ends_at'])->utc()->startOfSecond();
                    $roster->ensure($start->lt($end) && $start->gte($period->starts_at) && $end->lte($period->ends_at), 'Jadwal harus berada dalam periode pelaksanaan.');
                    $task->starts_at = $start;
                    $task->ends_at = $end;
                    break;
                case 'reassign':
                    $task->fill($roster->assessor($period, $task->kind, $task->student_id ?? $task->employee_id, $task->classroom_id, $data['rater_id']));
                    break;
            }
            $task->save();
            $task->audit($request->user()->id, $data['action'], $before, $data['reason'] ?? null);

            return $task;
        });
    }
}
