<?php

namespace Tests\Feature;

use App\Assessment\Indicator;
use App\Assessment\Template;
use App\Assessment\Version;
use Database\Seeders\AssessmentReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssessmentReferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_matches_all_sources_and_can_be_repeated(): void
    {
        $this->seed(AssessmentReferenceSeeder::class);
        $this->assertSame(9, Version::whereStatus('draft')->whereRevision(2)->count());
        foreach (['TK-A' => 41, 'TK-B' => 55, 'SD-1' => 22, 'SD-2' => 16, 'SD-3' => 14, 'SD-4' => 14, 'SD-5' => 17, 'SD-6' => 13, 'SDM-ABS' => 19] as $code => $count) {
            $version = Template::whereCode($code)->sole()->versions()->sole();
            $this->assertSame($count, Indicator::whereVersionId($version->id)->count(), $code);
        }
        $this->assertSame(6, Indicator::whereType('textarea')->whereRequired(true)->where('key', 'sosial_emosional')->count());
        $this->assertSame(90, Indicator::whereType('star_rating')->count());
        $this->assertDatabaseCount('assessment_options', 744);
        $a = Template::whereCode('TK-A')->sole()->versions()->sole();
        $visual = $a->sections()->where('key', 'd_1')->sole();
        $this->assertSame('d', $visual->parent);
        $this->assertCount(3, $visual->indicators);
        $this->assertSame(['BB', 'MB', 'BSH', 'BSB'], $visual->indicators->first()->options->pluck('value')->all());
        $this->assertDatabaseHas('assessment_indicators', ['name' => 'Menyusun prioritas kerja secara efektif.', 'type' => 'numeric']);
        $ids = Indicator::orderBy('id')->pluck('id')->all();
        $this->seed(AssessmentReferenceSeeder::class);
        $this->assertSame($ids, Indicator::orderBy('id')->pluck('id')->all());
    }

    public function test_import_preserves_customized_inactive_deleted_and_published_templates(): void
    {
        $find = fn ($code) => Template::whereCode($code)->sole();
        $find('TK-A')->versions()->update(['name' => 'Kustom']);
        $find('TK-B')->update(['active' => false]);
        $find('SD-1')->delete();
        $find('SD-2')->versions()->update(['status' => 'published']);
        $find('SD-3')->versions()->update(['revision' => 2]);
        $find('SD-4')->versions()->sole()->sections()->update(['description' => 'Kustom']);
        $this->seed(AssessmentReferenceSeeder::class);
        $this->assertSame('Kustom', $find('TK-A')->versions()->sole()->name);
        $this->assertFalse($find('TK-B')->active);
        $this->assertSoftDeleted('assessment_templates', ['code' => 'SD-1']);
        $this->assertSame('published', $find('SD-2')->versions()->sole()->status);
        $this->assertSame('Kustom', $find('SD-4')->versions()->sole()->sections->first()->description);
        $this->assertDatabaseCount('assessment_indicators',53);
    }
}
