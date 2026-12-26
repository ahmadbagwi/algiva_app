<?php

namespace Tests\Feature;

use App\Assessment\Answer;
use App\Assessment\HistoryAccess;
use App\Assessment\Indicator;
use App\Assessment\Submission;
use App\Assessment\Template;
use App\Assignments\Assignment;
use App\Models\Classroom;
use App\Models\Employee;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\AssessmentReferenceSeeder;
use Database\Seeders\DemoMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentAssessmentTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/api/v1/student-assessments/';

    private User $admin;

    private User $teacher;

    private function act(User $user): void
    {
        auth()->forgetGuards();
        $this->withToken($user->createToken('test')->plainTextToken);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->parse('2026-09-15'));
        $this->seed(DemoMasterSeeder::class);
        $this->teacher = User::factory()->create()->assignRole('Guru');
        $this->admin = User::factory()->create()->assignRole('Superadmin');
        Employee::whereIsTeacher(true)->sole()->person->update(['user_id' => $this->teacher->id]);
    }

    private function task(string $code = 'SD-1', ?string $semesterId = null): Assignment
    {
        $this->act($this->admin);
        $version = Template::whereCode($code)->sole()->versions()->sole();
        $this->postJson('/api/v1/assessments/'.$version->id.'/publish', ['revision' => $version->revision])->assertOk();
        $room = Classroom::sole();
        $room->update(['grade_id' => $version->grade_id]);
        $period = $this->postJson('/api/v1/assignments/periods', ['name' => 'Semester uji', 'year_id' => $room->year_id, 'semester_id' => $semesterId ?? Semester::sole()->id, 'active' => true, 'version_id' => $version->id, 'starts_at' => '2026-09-01', 'ends_at' => '2026-10-01'])->assertCreated()->json('id');
        $id = $this->postJson('/api/v1/assignments', ['period_id' => $period, 'classroom_id' => $room->id, 'teacher_id' => Employee::whereIsTeacher(true)->sole()->id, 'participants' => [['id' => Student::first()->id]]])->assertCreated()->json('ids.0');
        $this->act($this->teacher);

        return Assignment::findOrFail($id);
    }

    private function save(Assignment $task, array $answers, int $revision = 0, string $action = 'draft')
    {
        return $this->putJson(self::BASE.$task->id, compact('answers', 'revision', 'action'));
    }

    public function test_sd_draft_resume_final_and_locked_history(): void
    {
        $this->seed(AssessmentReferenceSeeder::class);
        $task = $this->task();
        $star = Indicator::whereVersionId($task->version_id)->whereType('star_rating')->first();
        $text = Indicator::whereVersionId($task->version_id)->whereType('textarea')->sole();
        $this->getJson(self::BASE.'filters')->assertJsonCount(1, 'rooms')->assertJsonCount(1, 'periods');
        $this->save($task, [$star->id => '1', $text->id => null])->assertOk()->assertJsonPath('task.status', 'in_progress');
        $this->assertDatabaseCount('assessment_answers', 1);
        $this->save($task, [$star->id => '4'])->assertConflict();
        $this->save($task, [$star->id => '4'], 1)->assertOk();
        $this->getJson(self::BASE.$task->id)->assertJsonPath('answers.'.$star->id, '4');
        $this->save($task, [$text->id => '   '], 2, 'final')->assertUnprocessable();
        $this->save($task, [$text->id => '...'], 2, 'final')->assertUnprocessable();
        foreach (['0', '5', [], true] as $bad) {
            $this->save($task, [$star->id => $bad], 2)->assertUnprocessable();
        }
        $this->save($task, [$text->id => 'Bekerja sama dengan teman.'], 2, 'final')->assertOk()->assertJsonPath('editable', false)->assertJsonPath('task.status', 'completed');
        $this->assertDatabaseCount('assessment_answers', 2);
        $this->assertSame(4.0, Answer::whereIndicatorId($star->id)->sole()->numeric_value);
        $this->assertSame($this->teacher->id, Submission::sole()->assessor_id);
        $this->assertNotNull(Submission::sole()->finalized_at);
        foreach (['draft', 'final'] as $action) {
            $this->save($task, [$star->id => '2'], 3, $action)->assertConflict();
        }
        $this->act($this->admin);
        $base = '/api/v1/assessments/';
        $copy = $this->postJson($base.$task->version_id.'/copy', ['revision' => $task->version->revision])->assertSuccessful()->json();
        $this->postJson($base.$copy['id'].'/publish', $copy)->assertOk();
        $task->classroom->update(['name' => 'Kelas lain']);
        $this->getJson(self::BASE.$task->id.'/result')->assertOk()->assertJsonPath('version.id', $task->version_id)->assertJsonPath('task.snapshot.classroom', 'Demo A')->assertJsonPath('answers.'.$star->id, '4');
        $this->act($this->teacher);
        $this->getJson(self::BASE.$task->id)->assertOk()->assertJsonPath('editable', false);
    }

    public function test_tk_blank_and_four_options_on_original_version(): void
    {
        $this->seed(AssessmentReferenceSeeder::class);
        $v = Template::whereCode('TK-A')->sole()->versions()->sole();
        $q = $v->sections->first()->indicators->first();
        $q->update(['required' => true]);
        $task = $this->task('TK-A');
        $this->save($task, [])->assertOk();
        $this->assertDatabaseCount('assessment_answers', 0);
        foreach (['BB', 'MB', 'BSH', 'BSB'] as $i => $choice) {
            $this->save($task, [$q->id => $choice], $i + 1)->assertOk();
            $this->assertSame((float) ($i + 1), Answer::sole()->numeric_value);
        }
        $this->save($task, [$q->id => null], 5)->assertOk();
        $this->assertDatabaseCount('assessment_answers', 0);
        $this->save($task, [], 6, 'final')->assertUnprocessable();
        $this->save($task, [$q->id => 'BSH'], 6, 'final')->assertOk();
        $this->assertSame('BSH', Answer::sole()->choice);
    }

    public function test_other_student_reference_templates_can_be_finalized(): void
    {
        $this->seed(AssessmentReferenceSeeder::class);
        foreach (['TK-B', 'SD-2', 'SD-3', 'SD-4', 'SD-5', 'SD-6'] as $code) {
            $task = $this->task($code);
            $answers = Indicator::whereVersionId($task->version_id)->get()->mapWithKeys(fn ($q) => [
                $q->id => match ($q->type) {
                    'textarea' => 'Bermain bersama teman.',
                    'star_rating' => '4',
                    'single_choice' => 'BSB',
                },
            ])->all();
            $this->save($task, $answers, 0, 'final')->assertOk()->assertJsonPath('task.status', 'completed')->assertJsonCount(count($answers), 'answers');
            $this->getJson('/api/v1/history/student/'.$task->id)->assertOk()->assertJsonMissingPath('calculation');
        }
        $this->artisan('assessment:calculate-abs')->assertSuccessful();
        $this->assertDatabaseCount('assessment_calculations', 0);
    }

    public function test_access_and_scope(): void
    {
        $task = $this->task();
        $this->save($task, [Indicator::where('version_id', '!=', $task->version_id)->first()->id => 'invalid'])->assertUnprocessable();
        foreach (['Guru', 'Orangtua', 'Operator', 'Superadmin'] as $role) {
            $this->act(User::factory()->create()->assignRole($role));
            $status = $role === 'Guru' ? 404 : 403;
            $this->getJson(self::BASE.$task->id)->assertStatus($status);
            $this->save($task, [])->assertStatus($status);
        }
        $this->act($this->teacher);
        $this->save($task, [])->assertOk();
        $this->act($this->admin);
        $this->getJson(self::BASE.$task->id.'/result')->assertNotFound();
        $this->act(User::factory()->create()->assignRole('Operator'));
        $this->getJson(self::BASE.$task->id.'/result')->assertForbidden();
        $this->act($this->teacher);
        $task->rater->person->update(['user_id' => null]);
        $this->getJson(self::BASE.$task->id)->assertNotFound();
    }

    public function test_window_and_cancellation(): void
    {
        $task = $this->task();
        $this->travelTo(now()->parse('2026-08-01'));
        $this->save($task, [])->assertForbidden();
        $this->travelTo(now()->parse('2026-09-15'));
        $task->period->update(['active' => false]);
        $this->save($task, [])->assertForbidden();
        $task->period->update(['active' => true]);
        $task->update(['status' => 'cancelled']);
        $this->save($task, [])->assertForbidden();
        $task->update(['status' => 'assigned']);
        $this->save($task, [])->assertOk();
        $this->travelTo(now()->parse('2026-10-02'));
        $this->save($task, [Indicator::whereVersionId($task->version_id)->sole()->id => 'Uji'], 1, 'final')->assertForbidden();
        $this->assertNull(Submission::sole()->finalized_at);
    }

    public function test_history_progress_scope_and_comparison(): void
    {
        $this->seed(AssessmentReferenceSeeder::class);
        $task = $this->task('TK-A');
        $q = Indicator::whereVersionId($task->version_id)->first();
        $url = '/api/v1/history/student';
        $this->save($task, [$q->id => 'BB'])->assertOk();
        $this->getJson($url)->assertOk()->assertJsonPath('summary.drafts', 1);
        $this->getJson($url.'/'.$task->id)->assertNotFound();
        $this->save($task, [], 1, 'final')->assertOk();
        $semester = Semester::create(['year_id' => $task->year_id, 'name' => 'Genap', 'starts_on' => '2027-01-01', 'ends_on' => '2027-06-30']);
        $period = $task->period->replicate();
        $period->semester_id = $semester->id;
        $period->name = 'Kedua';
        $period->save();
        $next = $task->replicate();
        $next->semester_id = $semester->id;
        $next->period_id = $period->id;
        $next->snapshot = ['period' => 'Kedua', 'semester' => 'Genap'] + $task->snapshot;
        $next->status = 'assigned';
        $next->save();
        $cancel = $next->replicate();
        $cancel->status = 'cancelled';
        $cancel->save();
        $task->classroom->update(['name' => 'Baru']);
        $this->getJson($url.'/options')->assertOk()->assertJsonPath('classroom_id.0.name', 'Demo A');
        $this->getJson($url)->assertOk()->assertJsonPath('summary.participants', 1)->assertJsonPath('summary.total', 3)->assertJsonPath('summary.active', 2)->assertJsonPath('summary.pending', 1)->assertJsonPath('summary.percent', 50)->assertJsonPath('groups.total', 2);
        $this->getJson($url.'?status=cancelled')->assertJsonPath('summary.percent', null);
        $this->getJson($url.'?period_id='.$period->id.'&status=pending')->assertJsonPath('tasks.total', 1);
        $this->getJson($url.'?page=2')->assertJsonCount(0, 'tasks.data');
        $this->getJson($url.'?participant=tidakada')->assertJsonPath('summary.total', 0);
        $this->travelTo(now()->parse('2026-11-01'));
        $this->getJson($url.'?status=overdue')->assertJsonPath('summary.overdue', 1);
        $this->travelTo(now()->parse('2026-09-15'));
        $this->save($next, [$q->id => 'BSH'], 0, 'final')->assertOk();
        $pair = $url.'/'.$task->id.'/'.$next->id;
        $rows = collect($this->getJson($pair)->assertOk()->assertJsonPath('comparable', true)->assertJsonPath('columns.a.snapshot.classroom', 'Demo A')->json('rows'));
        $this->assertSame('BB', $rows->firstWhere('id', $q->id)['values']['a']['value']);
        $this->assertSame('BSH', $rows->firstWhere('id', $q->id)['values']['b']['value']);
        $other = $next->replicate();
        $other->student_id = Student::whereKeyNot($task->student_id)->firstOrFail()->id;
        $other->status = 'assigned';
        $other->save();
        $this->save($other, [$q->id => 'MB'], 0, 'final')->assertOk();
        $this->getJson($url.'/'.$task->id.'/'.$other->id)->assertNotFound();
        $this->getJson($url.'/'.$task->id.'/'.$task->id)->assertNotFound();
        $this->assertDatabaseCount('assessment_answers', 3);
        $different = $this->task('TK-B', $task->semester_id);
        $this->save($different, [Indicator::whereVersionId($different->version_id)->first()->id => 'MB'], 0, 'final')->assertOk();
        $unmatched = $this->getJson($url.'/'.$next->id.'/'.$different->id)->assertOk()->assertJsonPath('comparable', false)->json('rows');
        $this->assertTrue(collect($unmatched)->every(fn ($r) => count($r['values']) === 1));
        $this->travelTo(now()->parse('2026-12-01'));
        $this->getJson($url)->assertJsonPath('summary.overdue', 0);
        $this->act(User::factory()->create()->assignRole('Guru'));
        $this->getJson($url)->assertJsonPath('summary.total', 0);
        $this->getJson($pair)->assertNotFound();
        $this->getJson($url.'/options')->assertJsonCount(0, 'period_id');
        $this->teacher->syncRoles(['Orangtua']);
        $this->act($this->teacher);
        $this->assertFalse(app(HistoryAccess::class)->guardianCanRead($this->teacher, $task->fresh()));
        $this->getJson($url)->assertForbidden();
        $this->getJson($pair)->assertForbidden();
    }
}
