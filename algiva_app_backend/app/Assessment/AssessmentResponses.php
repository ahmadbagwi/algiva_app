<?php

namespace App\Assessment;

use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class AssessmentResponses
{
    public function active(Version $version): Collection
    {
        $children = $version->sections->groupBy('parent');
        $questions = collect();
        $visit = function (?string $parent) use (&$visit, $children, $questions) {
            foreach ($children->get($parent ?? '', []) as $section) {
                if (! $section->active) {
                    continue;
                }
                foreach ($section->indicators as $indicator) {
                    if ($indicator->active) {
                        $questions->put($indicator->id, $indicator);
                    }
                }
                $visit($section->key);
            }
        };
        $visit(null);

        return $questions;
    }

    public function validate(Version $version, array $values, bool $final): array
    {
        $questions = $this->active($version);
        if (array_diff_key($values, $questions->all())) {
            throw ValidationException::withMessages(['answers' => 'Indikator tidak aktif atau bukan bagian versi ini.']);
        }
        $rows = [];
        $errors = [];
        foreach ($questions as $id => $indicator) {
            $value = $values[$id] ?? null;
            if (is_string($value)) {
                $value = preg_replace('/^[\p{Z}\s\x{200B}\x{FEFF}]+|[\p{Z}\s\x{200B}\x{FEFF}]+$/u', '', $value);
            }
            if ($value === null || $value === '') {
                if ($final && $indicator->required) {
                    $errors["answers.$id"] = 'Wajib diisi — '.$indicator->name;
                }

                continue;
            }
            $answer = $this->convert($indicator, $value, $version);
            if (! $answer) {
                $errors["answers.$id"] = 'Jawaban tidak valid — '.$indicator->name;
            } else {
                $rows[$id] = $answer;
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        if ($final && ! $rows) {
            throw ValidationException::withMessages(['answers' => 'Isi minimal satu indikator sebelum finalisasi.']);
        }

        return $rows;
    }

    private function convert(Indicator $indicator, mixed $value, Version $version): ?array
    {
        if ($indicator->type === 'textarea') {
            return is_string($value) && preg_match('/[\p{L}\p{N}]/u', $value) ? ['narrative' => $value] : null;
        }
        if ($indicator->type === 'numeric') {
            $s = $version->target === 'staff' ? $version->rules['scale'] : $indicator->scale;
            if (! is_numeric($value) || $value < $s['min'] || $value > $s['max'] || round((float) $value, $s['precision']) != (float) $value) {
                return null;
            }
            $factor = 10 ** $s['precision'];
            $offset = (int) round(($value - $s['min']) * $factor);
            $step = (int) round($s['step'] * $factor);

            return $step > 0 && $offset % $step === 0 ? ['numeric_value' => $value] : null;
        }
        if (! in_array($indicator->type, ['single_choice', 'star_rating'], true) || ! is_string($value)) {
            return null;
        }
        $option = $indicator->options->first(fn ($o) => $o->value === $value);

        return $option ? ['option_id' => $option->id, 'choice' => $option->value, 'numeric_value' => $option->score] : null;
    }
}
