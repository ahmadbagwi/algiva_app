<?php

namespace Database\Seeders;

use App\Assessment\Definition;
use App\Assessment\Template;
use App\Models\Grade;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AssessmentSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            foreach (['TK A', 'TK B', 'SD 1', 'SD 2', 'SD 3', 'SD 4', 'SD 5', 'SD 6', 'SDM ABS'] as $name) {
                $code = str_replace(' ', '-', $name);
                if (Template::withTrashed()->whereCode($code)->exists()) {
                    continue;
                }
                $staff = $name === 'SDM ABS';
                $sd = str_starts_with($name, 'SD ');
                $grade = $staff ? null : Grade::whereName($name)->whereHas('stage', fn ($q) => $q->whereName($sd ? 'SD' : 'TK'))->first();
                if (! $staff && ! $grade) {
                    $this->command?->warn("Tingkat $name tidak ditemukan. Sesuaikan pemetaan sebelum seeding.");

                    continue;
                }
                $definition = new Definition;
                $data = $definition->validate(self::initial($name, $grade));
                $definition->write(Template::create(['code' => $code])->versions()->make(['number' => 1]), $data);
            }
        });
    }

    public static function initial(string $name, ?Grade $grade): array
    {
        $staff = $name === 'SDM ABS';
        $sd = str_starts_with($name, 'SD ');
        $names = $staff ? ['Akhlak', 'Learning', 'Giving', 'Inspiring', 'Visionary'] : ($sd ? ['Perkembangan Literasi', 'Perkembangan Numerasi', 'Perkembangan Motorik', 'Perkembangan Sosial Emosional'] : ['Bahasa', 'Logika Berpikir', 'Kemandirian dan Sosialisasi', 'Sensori Motor']);
        $sections = [];
        foreach ($names as $n => $label) {
            $indicators = [];
            if ($sd && $n === 3) {
                $indicators[] = ['key' => 'sosial_emosional', 'name' => $label, 'type' => 'textarea', 'required' => true, 'active' => true, 'position' => 1, 'options' => []];
            }
            $sections[] = ['key' => 'group_'.($n + 1), 'name' => $label, 'position' => $n + 1, 'active' => true, 'indicators' => $indicators];
        }
        $target = $staff ? 'staff' : 'student';

        return compact('name', 'target', 'sections') + ['grade_id' => $grade?->id, 'description' => 'Draf awal. Lengkapi indikator dari dokumen resmi sebelum publikasi.'.($staff ? ' Skala contoh, perlu konfirmasi.' : ''), 'rules' => Definition::defaults($target)];
    }
}
