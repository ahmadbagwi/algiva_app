<?php

namespace App\Http\Controllers;

use App\Assessment\AssessmentResponses;
use App\Assessment\Calculation\AbsCalculator;
use App\Assessment\HistoryAccess;
use App\Assignments\Assignment;
use App\Models\Stage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class AssessmentHistoryController extends Controller
{
    public function __construct(private HistoryAccess $access, private AssessmentResponses $responses, private AbsCalculator $calculator) {}

    private const FILTERS = ['year_id' => 'year', 'semester_id' => 'semester', 'period_id' => 'period', 'template_id' => 'template', 'version_id' => 'version', 'grade_id' => 'grade', 'classroom_id' => 'classroom'];

    public function options(Request $request, string $target): array
    {
        $base = $this->access->scope($request->user(), $target);
        $options = [];
        foreach (self::FILTERS as $column => $label) {
            if ($target === 'staff' && in_array($label, ['grade', 'classroom'])) {
                continue;
            }
            $options[$column] = (clone $base)->select($column, 'snapshot->'.$label.' as label')
                ->when($label === 'version', fn ($q) => $q->addSelect('snapshot->template as title'))
                ->distinct()->get()->map(fn ($row) => ['id' => $row->$column, 'name' => $label === 'version' ? $row->title.' v'.$row->label : $row->label])
                ->unique('id')->sortBy('name')->values();
        }
        if ($target === 'student') {
            $options['stage_id'] = Stage::whereIn('id', $base->select('stage_id'))->orderBy('name')->get(['id', 'name']);
        }

        return $options;
    }

    private function stats(Builder $query, string $participant, $now): Builder
    {
        return $query->selectRaw("count(*) as total, count(distinct $participant) as participants,
            count(case when status != 'cancelled' then 1 end) as active,
            count(case when status = 'cancelled' then 1 end) as cancelled,
            count(case when status in ('scheduled','assigned') then 1 end) as pending,
            count(case when status = 'in_progress' then 1 end) as drafts,
            count(case when status = 'completed' then 1 end) as finals,
            count(case when status not in ('completed','cancelled') and ends_at < ? then 1 end) as overdue", [$now]);
    }

    private function progress($row): array
    {
        return $row->getAttributes() + ['percent' => $row->active ? round(100 * $row->finals / $row->active, 1) : null];
    }

    public function index(Request $request, string $target): array
    {
        $base = $this->access->scope($request->user(), $target);
        $ids = [...array_keys(self::FILTERS), 'stage_id', 'student_id', 'employee_id'];
        $filters = $request->validate(array_fill_keys($ids, 'nullable|uuid') + [
            'participant' => 'nullable|string|max:150', 'assessor' => 'nullable|string|max:150', 'kind' => 'nullable|in:teacher,self,manager',
            'status' => 'nullable|in:pending,in_progress,completed,cancelled,overdue', 'page' => 'integer|min:1|max:1000000', 'group_page' => 'integer|min:1|max:1000000']);
        foreach ([...$ids, 'kind'] as $key) {
            if (isset($filters[$key])) {
                $base->where($key, $filters[$key]);
            }
        }
        foreach (['participant', 'assessor'] as $key) {
            if (isset($filters[$key])) {
                $base->whereLike($key, '%'.$filters[$key].'%');
            }
        }
        $now = now();
        $status = $filters['status'] ?? null;
        if ($status === 'overdue') {
            $base->whereNotIn('status', ['completed', 'cancelled'])->where('ends_at', '<', $now);
        } elseif ($status === 'pending') {
            $base->whereIn('status', Assignment::OPEN);
        } elseif ($status) {
            $base->whereStatus($status);
        }

        $person = $target === 'student' ? 'student_id' : 'employee_id';
        $summary = $this->progress($this->stats(clone $base, $person, $now)->firstOrFail());
        $groups = $this->stats(clone $base, $person, $now)->addSelect('period_id', 'version_id')
            ->selectRaw('max(starts_at) as latest')->groupBy('period_id', 'version_id')->orderByDesc('latest')->orderBy('period_id')
            ->with(['period:id,name', 'version:id,name,number'])->paginate(8, ['*'], 'group_page')
            ->through(fn ($row) => $this->progress($row) + ['period' => $row->period->name, 'template' => $row->version->name.' v'.$row->version->number]);
        $tasks = $base->with(['submission:id,assignment_id,finalized_at', $target === 'student' ? 'student:id,code' : 'employee:id,code'])->orderByDesc('starts_at')->orderByDesc('id')->paginate(20)
            ->through(fn ($t) => $this->metadata($t) + ['code' => ($t->student_id ? $t->student : $t->employee)?->code, 'overdue' => ! in_array($t->status, ['completed', 'cancelled']) && $t->ends_at->lt($now)]);

        return compact('summary', 'groups', 'tasks');
    }

    private function metadata(Assignment $task): array
    {
        return $task->only(['id', 'student_id', 'employee_id', 'participant', 'assessor', 'kind', 'period_id', 'version_id', 'snapshot', 'status', 'ends_at']) +
            ['finalized_at' => $task->submission?->finalized_at];
    }

    public function detail(Request $request, string $target, string $id, ?string $other = null): array
    {
        $user = $request->user();
        $scope = $this->access->scope($user, $target);
        $task = (clone $scope)->findOrFail($id);
        if ($target === 'student') {
            $tasks = $scope->whereStudentId($task->student_id)->whereStatus('completed')
                ->whereHas('submission', fn ($q) => $q->whereNotNull('finalized_at'))
                ->whereIn('id', array_filter([$id, $other]))->get()->keyBy('id');
            abort_unless(isset($tasks[$id]) && (! $other || (isset($tasks[$other]) && $tasks[$other]->period_id !== $task->period_id)), 404);
            $columns = ['a' => $tasks[$id]];
            if ($other) {
                $columns['b'] = $tasks[$other];
            }
        } else {
            abort_if($other !== null || $task->status === 'cancelled', 404);
            $annual = Assignment::whereEmployeeId($task->employee_id)->whereYearId($task->year_id)->whereVersionId($task->version_id)->where('status', '!=', 'cancelled');
            $visible = $annual->whereIn('id', $scope->select('id'))->get();
            $semesters = $visible->where('kind', 'manager')->pluck('semester_id');
            if (! $this->access->admin($user) && $semesters->isNotEmpty()) {
                $peers = Assignment::whereEmployeeId($task->employee_id)->whereYearId($task->year_id)->whereVersionId($task->version_id)
                    ->whereIn('semester_id', $semesters)->whereKind('self')->whereStatus('completed')
                    ->whereHas('submission', fn ($q) => $q->whereNotNull('finalized_at'))->get();
                $visible = $visible->merge($peers);
            }
            $columns = $visible->keyBy(fn ($t) => $t->snapshot['slot'].'_'.$t->kind)->all();
        }
        $records = new Collection(array_values($columns));
        $records->load('submission', 'version.sections.indicators.options');
        $records->where('status', 'completed')->load('submission.answers');
        $rows = [];
        $meta = [];
        foreach ($columns as $key => $record) {
            $meta[$key] = $this->metadata($record);
            $answers = $record->status === 'completed' && $record->submission?->finalized_at
                ? $record->submission->answers->keyBy('indicator_id') : collect();
            $sections = $record->version->sections->keyBy('key');
            $byId = $record->version->sections->keyBy('id');
            foreach ($this->responses->active($record->version) as $question) {
                if (! isset($rows[$question->id])) {
                    $section = $byId[$question->section_id];
                    $path = [$section->name];
                    $parent = $section->parent;
                    while ($parent !== null && isset($sections[$parent])) {
                        array_unshift($path, $sections[$parent]->name);
                        $parent = $sections[$parent]->parent;
                    }
                    $rows[$question->id] = ['id' => $question->id, 'version_id' => $record->version_id, 'category' => implode(' / ', $path), 'description' => $section->description,
                        'indicator' => $question->name, 'type' => $question->type, 'values' => []];
                }
                $answer = $answers->get($question->id);
                $option = $answer?->option_id ? $question->options->firstWhere('id', $answer->option_id) : null;
                $rows[$question->id]['values'][$key] = $answer ? ['value' => $answer->value(), 'label' => $option?->label, 'stars' => $question->type === 'star_rating' ? $answer->numeric_value : null] : null;
            }
        }

        $annualResult = [];
        if ($target === 'staff') {
            $result = $this->calculator->calculate($records);
            $annualResult = ['calculation' => $result?->only(['rule_version', 'calculated_at', 'scores'])];
        }

        return $annualResult + ['columns' => $meta, 'rows' => array_values($rows), 'comparable' => count($records->pluck('version_id')->unique()) === 1,
            'full_access' => $this->access->admin($user)];
    }
}
