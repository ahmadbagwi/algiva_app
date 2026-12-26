<?php

namespace App\Assessment;

use App\Models\Grade;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class Definition
{
    public const COMPONENTS = ['1:self', '1:manager', '2:self', '2:manager'];

    public const MEANS = ['indicator', 'core_value', 'overall'];

    public const CHOICES = ['BB' => 'Belum Berkembang', 'MB' => 'Mulai Berkembang', 'BSH' => 'Berkembang Sesuai Harapan', 'BSB' => 'Berkembang Sangat Baik'];

    public const STARS = ['Belum Berkembang', 'Mulai Berkembang', 'Cukup Berkembang', 'Berkembang'];

    public static function defaults(string $target): array
    {
        return $target === 'student' ? ['method' => 'development', 'raters' => ['teacher'], 'components' => [], 'means' => [], 'scale' => null] :
        ['method' => 'abs', 'raters' => ['self', 'manager'], 'components' => array_fill_keys(self::COMPONENTS, 25), 'means' => self::MEANS, 'scale' => ['min' => 1, 'max' => 10, 'step' => 1, 'precision' => 0]];
    }

    private function check(bool $ok, string $message): void
    {
        if (! $ok) {
            throw ValidationException::withMessages(['definition' => $message]);
        }
    }

    private function scale(mixed $scale): void
    {
        $s = validator(['range' => $scale], [
            'range' => 'required|array:min,max,step,precision',
            'range.min' => 'required|numeric|between:-1000000,1000000',
            'range.max' => 'required|numeric|gt:range.min|max:1000000',
            'range.step' => 'required|numeric|gt:0|max:2000000',
            'range.precision' => 'required|integer|between:0,4',
        ])->validate()['range'];
        $this->check($s['step'] <= ($s['max'] - $s['min']) + 1e-9, 'Interval melebihi rentang.');
        foreach (['min', 'max', 'step'] as $field) {
            $this->check(round((float) $s[$field], $s['precision']) == (float) $s[$field], 'Presisi tidak sesuai dengan skala.');
        }
    }

    public function validate(array $input, bool $publish = false): array
    {
        $key = ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]*$/'];
        $position = 'required|integer|between:0,1000000';
        $description = 'nullable|string|max:5000';
        $s = 'sections.*.';
        $i = $s.'indicators.*.';
        $o = $i.'options.*.';
        $data = validator($input, [
            'name' => 'required|string|max:255', 'description' => $description, 'target' => 'required|in:student,staff',
            'grade_id' => 'nullable|required_if:target,student|prohibited_if:target,staff|uuid|exists:grades,id',
            'rules' => 'required|array:method,raters,components,means,scale',
            'rules.method' => 'required|in:development,abs',
            'rules.raters' => 'present|array|list', 'rules.raters.*' => 'distinct|in:teacher,self,manager',
            'rules.means' => 'present|array|list', 'rules.means.*' => 'distinct|in:indicator,core_value,overall',
            'rules.components' => 'present|array', 'rules.scale' => 'nullable|array',
            'sections' => 'present|array|list|max:150',
            $s.'key' => [...$key, 'distinct:strict'], $s.'parent' => 'nullable|string|max:80',
            $s.'name' => 'required|string|max:255', $s.'description' => $description, $s.'position' => $position, $s.'active' => 'required|boolean',
            $s.'indicators' => 'present|array|list|max:300',
            $i.'key' => [...$key, 'distinct:strict'], $i.'name' => 'required|string|max:2000', $i.'description' => $description,
            $i.'position' => $position, $i.'active' => 'required|boolean', $i.'required' => 'required|boolean',
            $i.'type' => 'required|in:single_choice,star_rating,numeric,textarea',
            $i.'weight' => 'nullable|numeric|between:0,999999|decimal:0,4',
            $i.'scale' => 'nullable|array', $i.'options' => 'present|array|list|max:100',
            $o.'position' => $position, $o.'label' => 'required|string|max:255', $o.'value' => 'required|string|max:100',
            $o.'score' => 'required|numeric|between:-99999999,99999999|decimal:0,4',
        ])->validate();
        $student = $data['target'] === 'student';
        $grade = $student ? Grade::with('stage')->findOrFail($data['grade_id']) : null;
        $data['grade_label'] = $grade ? $grade->stage->name.' / '.$grade->name : null;
        $rules = $data['rules'];
        if ($student) {
            $this->check($rules['method'] === 'development' && (! array_diff($rules['raters'], ['teacher']) && (! $publish || $rules['raters'] === ['teacher'])) && ! $rules['means'] && ! $rules['components'] && ! isset($rules['scale']), 'Siswa menggunakan perkembangan tanpa agregasi.');
        } else {
            $this->check($rules['method'] === 'abs' && (! $publish || count($rules['raters']) === 2) && ! array_diff($rules['raters'], ['self', 'manager']), 'ABS memerlukan Self dan Manager.');
            $this->scale($rules['scale'] ?? null);
            $this->check(count($rules['components']) === 4, 'Empat komponen ABS diperlukan.');
            foreach (self::COMPONENTS as $component) {
                $this->check(is_numeric($rules['components'][$component] ?? null) && (float) $rules['components'][$component] === 25.0, 'Bobot setiap komponen ABS wajib 25%.');
            }
            $this->check(! $publish || count($rules['means']) === 3, 'Lengkapi tiga metode rata-rata ABS.');
        }
        $sections = collect($data['sections'])->keyBy('key');
        $social = false;
        $count = 0;
        foreach ($sections as $section) {
            $enabled = $section['active'];
            $seen = [$section['key'] => true];
            $parent = $section['parent'] ?? null;
            while ($parent !== null) {
                $this->check($sections->has($parent) && ! isset($seen[$parent]), 'Induk kategori tidak ada atau membentuk siklus.');
                $seen[$parent] = true;
                $enabled = $enabled && $sections[$parent]['active'];
                $parent = $sections[$parent]['parent'] ?? null;
            }
            foreach ($section['indicators'] as $item) {
                $type = $item['type'];
                $options = $item['options'];
                if ($enabled && $item['active']) {
                    $count++;
                    if ($item['key'] === 'sosial_emosional' && $type === 'textarea' && $item['required']) {
                        $social = true;
                    }
                }
                if (isset($item['scale'])) {
                    $this->check($type === 'numeric' && $student, 'Skala per indikator hanya untuk angka siswa. ABS mengikuti skala versi.');
                    $this->scale($item['scale']);
                } elseif ($type === 'numeric') {
                    $this->check(! $student, 'Lengkapi skala indikator numerik.');
                }
                if (in_array($type, ['single_choice', 'star_rating'], true)) {
                    $this->check(count($options) >= 2 && count(array_unique(array_column($options, 'value'))) === count($options), 'Berikan minimal dua opsi dengan value unik.');
                    if ($type === 'star_rating' || ($grade?->stage->name === 'TK')) {
                        $ordered = collect($options)->sortBy('position')->values();
                        $this->check(count($ordered) === 4 && $ordered->pluck('position')->unique()->count() === 4, 'Skala perkembangan memerlukan empat urutan unik.');
                        foreach ($ordered as $n => $option) {
                            $this->check((float) $option['score'] === $n + 1.0 && ($type === 'star_rating' || $option['value'] === array_keys(self::CHOICES)[$n]), 'Gunakan urutan perkembangan 1–4 dan kode BB, MB, BSH, BSB untuk TK.');
                        }
                    }
                } else {
                    $this->check(! $options, 'Tipe ini tidak memiliki opsi.');
                }
            }
        }
        if ($publish) {
            $this->check($count > 0, 'Tambahkan indikator aktif sebelum publikasi.');
            $this->check($grade?->stage->name !== 'SD' || $social, 'SD memerlukan narasi wajib aktif dengan key sosial_emosional.');
        }

        return $data;
    }

    public function write(Version $version, array $data): void
    {
        abort_if($version->exists && $version->status !== 'draft', 409, 'Versi sudah terkunci.');
        $version->fill(Arr::only($data, ['name', 'description', 'grade_id', 'grade_label', 'target', 'rules']));
        $version->grade_id = $data['grade_id'] ?? null;
        $version->save();
        $version->sections()->delete();
        foreach ($data['sections'] as $section) {
            $group = $version->sections()->create(Arr::except($section, ['indicators', 'id', 'version_id']));
            foreach ($section['indicators'] as $item) {
                $indicator = $group->indicators()->create(['version_id' => $version->id] + Arr::except($item, ['options', 'id', 'section_id', 'version_id']));
                foreach ($item['options'] as $option) {
                    $indicator->options()->create(Arr::only($option,['position', 'label', 'value', 'score']));
                }
            }
        }
    }
}
