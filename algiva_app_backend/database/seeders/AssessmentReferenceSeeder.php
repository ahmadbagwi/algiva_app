<?php

namespace Database\Seeders;

use App\Assessment\Definition;
use App\Assessment\Template;
use App\Assessment\Version;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class AssessmentReferenceSeeder extends Seeder
{
    private const COUNTS = ['TK-A' => 41, 'TK-B' => 55, 'SD-1' => 22, 'SD-2' => 16, 'SD-3' => 14, 'SD-4' => 14, 'SD-5' => 17, 'SD-6' => 13, 'SDM-ABS' => 19];

    public function run(Definition $definition): void
    {
        DB::transaction(function () use ($definition) {
            $this->call(AssessmentSeeder::class);
            foreach (self::COUNTS as $code => $expected) {
                $template = Template::whereCode($code)->lockForUpdate()->first();
                $version = $template?->versions()->lockForUpdate()->first();
                if (! $template?->active || ! $version || $template->versions()->count() !== 1 || ! $this->untouched($version, $code)) {
                    $this->command?->line("$code dilewati. Hanya draf awal yang belum berubah dapat diisi.");

                    continue;
                }
                $source = json_decode(file_get_contents(__DIR__."/assessments/$code.json"), true, flags: JSON_THROW_ON_ERROR);
                $data = $version->only(['name', 'target', 'grade_id', 'rules']);
                $data['description'] = match (substr($code, 0, 2)) {
                    'TK' => 'Laporan Tahap Perkembangan '.$version->name.' Semester 1',
                    'SD' => $code === 'SDM-ABS' ? 'ABS (Budaya Al Giva). Foto terpotong setelah tiga indikator Visionary. Skala contoh, perlu konfirmasi.' : 'Tahapan perkembangan SD 2026 · '.$version->name,
                };
                $data['sections'] = $this->sections($source, $code);
                if (array_sum(array_map(fn ($group) => count($group['indicators']), $data['sections'])) !== $expected) {
                    throw new \LogicException("Jumlah indikator $code berbeda dari referensi.");
                }
                $version->revision++;
                $definition->write($version, $definition->validate($data, true));
                $this->command?->info("$code diisi dengan $expected indikator dalam draf.");
            }
        });
    }

    private function untouched(Version $version, string $code): bool
    {
        if ($version->number !== 1 || $version->revision !== 1 || $version->status !== 'draft') {
            return false;
        }
        $name = str_replace('-', ' ', $code);
        if ($code !== 'SDM-ABS' && ($version->grade?->name !== $name || $version->grade->stage->name !== substr($code, 0, 2))) {
            return false;
        }
        $initial = AssessmentSeeder::initial($name, $version->grade);
        $groups = $version->load('sections.indicators.options')->sections->map(function ($section) {
            $row = $section->only(['key', 'name', 'active', 'position']);
            if ($section->parent !== null || $section->description !== null) {
                return null;
            }
            $row['indicators'] = $section->indicators->map(fn ($item) => Arr::except(array_filter($item->toArray(), fn ($v) => $v !== null), ['id', 'version_id', 'section_id']))->all();

            return $row;
        })->all();

        return $groups == $initial['sections'] && $version->only(['name', 'target', 'grade_id', 'description', 'rules']) == Arr::except($initial, 'sections');
    }

    private function sections(array $source, string $code): array
    {
        $type = match (true) {
            $code === 'SDM-ABS' => 'numeric',
            str_starts_with($code, 'TK-') => 'single_choice',
            default => 'star_rating',
        };
        $options = [];
        $labels = match ($type) {
            'single_choice' => Definition::CHOICES,
            'star_rating' => Definition::STARS,
            default => [],
        };
        foreach ($labels as $key => $label) {
            $score = count($options) + 1;
            $options[] = ['value' => is_string($key) ? $key : (string) $score, 'label' => $label, 'score' => $score, 'position' => $score];
        }
        $sections = [];
        foreach ($source as $index => $group) {
            $section = Arr::only($group, ['name', 'description', 'key', 'parent']) + ['position' => $index + 1, 'active' => true, 'indicators' => []];
            $social = $type === 'star_rating' && $group['key'] === 'd';
            foreach ($group['items'] as $n => $name) {
                $section['indicators'][] = [
                    'key' => $social ? 'sosial_emosional' : $group['key'].'_'.($n + 1),
                    'name' => $name, 'position' => $n + 1, 'active' => true, 'required' => $social,
                    'type' => $social ? 'textarea' : $type, 'options' => $social ? [] : $options,
                ];
            }
            $sections[] = $section;
        }

        return $sections;
    }
}
