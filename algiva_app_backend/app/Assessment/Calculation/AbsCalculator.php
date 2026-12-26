<?php

namespace App\Assessment\Calculation;

use App\Assessment\AssessmentResponses;
use App\Assessment\Definition;
use App\Assignments\Assignment;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Collection;

final class AbsCalculator
{
    // Bump for any change in the interpretation or algorithm. Never replace a previous run.
    public const RULE = 'abs-indicator-v1';

    public function __construct(private AssessmentResponses $responses) {}

    /** @param Collection<int,Assignment> $records Only the annual records visible to the caller. */
    public function calculate(Collection $records): ?Calculation
    {
        if ($records->count() !== 4) {
            return null;
        }
        $anchor = $records->first();
        $version = $anchor->version;
        $rules = $version->rules;
        if ($version->target !== 'staff' || ($rules['method'] ?? null) !== 'abs' || ! in_array($version->status, ['published', 'archived'], true)) {
            return null;
        }

        $parts = [];
        $semesters = [];
        foreach ($records as $task) {
            $slot = $task->snapshot['slot'] ?? null;
            $component = $slot.':'.$task->kind;
            if (! in_array($component, Definition::COMPONENTS, true) || isset($parts[$component])
                || ! $task->employee_id || $task->employee_id !== $anchor->employee_id || $task->year_id !== $anchor->year_id
                || $task->version_id !== $version->id || $task->status !== 'completed' || ! $task->submission?->finalized_at
                || $task->submission->version_id !== $version->id || $task->submission->assessor_id !== $task->rater_user_id
                || (isset($semesters[$slot]) && $semesters[$slot] !== $task->semester_id)
                || (float) ($rules['components'][$component] ?? 0) !== 25.0) {
                return null;
            }
            $semesters[$slot] = $task->semester_id;
            $parts[$component] = $task->submission;
        }
        if (count(array_unique($semesters)) !== 2) {
            return null;
        }

        $scale = $rules['scale'] ?? [];
        foreach (['min', 'max', 'step', 'precision'] as $field) {
            if (! is_numeric($scale[$field] ?? null)) {
                return null;
            }
        }
        $min = BigDecimal::of((string) $scale['min']);
        $max = BigDecimal::of((string) $scale['max']);
        $step = BigDecimal::of((string) $scale['step']);
        if (! $step->isPositive() || ! $max->isGreaterThan($min)) {
            return null;
        }

        $sources = $answers = [];
        foreach (Definition::COMPONENTS as $key) {
            $submission = $parts[$key];
            $sources[$key] = ['submission_id' => $submission->id, 'revision' => $submission->revision];
            $answers[$key] = $submission->answers->keyBy('indicator_id');
        }

        $inputs = $scores = [];
        foreach ($this->responses->active($version) as $id => $indicator) {
            if ($indicator->type !== 'numeric') {
                continue;
            }
            $values = [];
            foreach ($answers as $key => $items) {
                $raw = $items->get($id)?->getRawOriginal('numeric_value');
                if ($raw === null) {
                    continue;
                }
                $number = BigDecimal::of((string) $raw)->strippedOfTrailingZeros();
                if ($number->isLessThan($min) || $number->isGreaterThan($max) || $number->getScale() > (int) $scale['precision']
                    || ! $number->minus($min)->remainder($step)->isZero()) {
                    continue;
                }
                $values[$key] = $number;
            }
            if (count($values) !== 4) {
                continue;
            }
            $inputs[$id] = array_map('strval', $values);
            $scores[$id] = (string) Mean::Arithmetic->calculate($values)->strippedOfTrailingZeros();
        }
        if (! $scores) {
            return null;
        }

        $rule = ['method' => Mean::Arithmetic->value, 'scope' => CalculationScope::Indicator->value, 'weights' => $rules['components'], 'scale' => $scale, 'rounding' => 'exact'];
        // JSONB and SQLite need not return object keys in the same order.
        ksort($rule['weights']);
        ksort($rule['scale']);
        ksort($inputs);
        $hash = hash('sha256', json_encode([$sources, $inputs, $rule], JSON_THROW_ON_ERROR));

        return Calculation::firstOrCreate([
            'employee_id' => $anchor->employee_id, 'year_id' => $anchor->year_id, 'version_id' => $version->id,
            'rule_version' => self::RULE, 'input_hash' => $hash,
        ], ['rule' => $rule, 'sources' => $sources, 'scores' => $scores, 'calculated_at' => now()]);
    }
}
