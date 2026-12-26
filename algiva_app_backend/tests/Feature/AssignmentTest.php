<?php

namespace Tests\Feature;

use App\Assessment\Template;
use App\Assessment\Version;
use App\Assignments\Assignment;
use App\Assignments\Period;
use App\Models\Classroom;
use App\Models\Employee;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teaching;
use App\Models\User;
use Database\Seeders\DemoMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssignmentTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/v1/assignments';

    private const PERIOD = self::API.'/periods';

    private Employee $teacher;

    private Employee $manager;

    private User $admin;

    private User $guru;

    private User $boss;

    private Semester $semester;

    private Semester $next;

    private Classroom $room;

    private array $students;

    private function asUser(User $user): void
    {
        auth()->forgetGuards();
        $this->withToken($user->createToken('test')->plainTextToken);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->parse('2026-08-01'));
        $this->seed(DemoMasterSeeder::class);
        $this->semester = Semester::sole();
        $this->next = Semester::create(['year_id' => $this->semester->year_id, 'name' => 'Genap', 'starts_on' => '2027-01-01', 'ends_on' => '2027-06-30']);
        $this->room = Classroom::sole();
        $this->students = Student::orderBy('id')->get(['id'])->toArray();
        $this->teacher = Employee::whereIsTeacher(true)->sole();
        $this->manager = Employee::whereIsTeacher(false)->sole();
        $this->admin = User::factory()->create()->assignRole('Operator');
        $this->guru = User::factory()->create()->assignRole(['Guru', 'SDM']);
        $this->boss = User::factory()->create()->assignRole('Manager');
        $this->teacher->person->update(['user_id' => $this->guru->id]);
        $this->manager->person->update(['user_id' => $this->boss->id]);
        $this->asUser($this->admin);
    }

    private function payload(string $code = 'SD-1', int $slot = 1): array
    {
        $v = Template::whereCode($code)->sole()->versions()->first();
        $v->status = 'published';
        $v->save();

        return ['name' => 'Uji '.$code, 'year_id' => $this->semester->year_id, 'semester_id' => $slot === 1 ? $this->semester->id : $this->next->id, 'version_id' => $v->id, 'active' => true, 'slot' => $slot, 'starts_at' => '2027-01-05T00:00:00Z', 'ends_at' => '2027-01-15T00:00:00Z'];
    }

    private function period(string $code = 'SD-1', int $slot = 1): string
    {
        return $this->postJson(self::PERIOD, $this->payload($code, $slot))->assertCreated()->json('id');
    }

    private function bulk(string $period): array
    {
        return ['period_id' => $period, 'classroom_id' => $this->room->id, 'teacher_id' => $this->teacher->id, 'participants' => $this->students];
    }

    private function staff(string $p): array
    {
        return ['period_id' => $p, 'participants' => [['id' => $this->teacher->id, 'self' => true, 'manager_id' => $this->manager->id]]];
    }

    public function test_period_validation_edit_delete_and_inactive(): void
    {
        $payload = $this->payload();
        $this->postJson(self::PERIOD, ['version_id' => Version::whereStatus('draft')->first()->id] + $payload)->assertUnprocessable();
        $this->postJson(self::PERIOD, ['ends_at' => $payload['starts_at']] + $payload)->assertUnprocessable();
        $id = $this->period();
        $this->getJson(self::PERIOD)->assertOk()->assertJsonCount(1, 'periods');
        $this->putJson(self::PERIOD.'/'.$id, ['active' => false] + $payload)->assertOk();
        $this->postJson(self::API, $this->bulk($id))->assertUnprocessable();
        $this->deleteJson(self::PERIOD.'/'.$id)->assertNoContent();
    }

    public function test_selection_atomicity_and_history(): void
    {
        $p = $this->period();
        $this->getJson(self::PERIOD.'/'.$p.'/candidates?classroom_id='.$this->room->id)->assertJsonCount(2, 'participants')->assertJsonCount(1, 'teachers');
        $bulk = $this->bulk($p);
        $this->postJson(self::API, ['participants' => [$this->students[1]]] + $bulk)->assertCreated();
        $this->postJson(self::API, $bulk)->assertUnprocessable();
        $task = Assignment::sole();
        $this->assertSame('scheduled', $task->status);
        $this->deleteJson(self::PERIOD.'/'.$p)->assertUnprocessable();
        $this->putJson(self::API.'/'.$task->id, ['action' => 'completed'])->assertUnprocessable();
        $this->putJson(self::API.'/'.$task->id, ['action' => 'schedule', 'starts_at' => '2027-01-06', 'ends_at' => '2027-01-10'])->assertOk();
        $this->travelTo(now()->parse('2027-01-08'));
        $this->getJson(self::API.'?status=assigned&participant=Contoh')->assertJsonPath('total', 1)->assertJsonPath('data.0.status', 'assigned');
        $this->putJson(self::API.'/'.$task->id, ['action' => 'cancel', 'reason' => 'uji'])->assertOk();
        $this->getJson(self::API.'/'.$task->id)->assertJsonCount(3, 'histories');
        $this->postJson(self::API, $bulk)->assertCreated()->assertJsonCount(2, 'ids');
        $this->room->update(['name' => 'Berubah']);
        $this->assertSame('Demo A', $task->fresh()->snapshot['classroom']);
    }

    public function test_wrong_grade_teacher_and_archived_instrument(): void
    {
        $this->postJson(self::API, $this->bulk($this->period('SD-2')))->assertUnprocessable();
        $input = $this->bulk($this->period());
        $this->postJson(self::API, ['teacher_id' => $this->manager->id] + $input)->assertUnprocessable();
        $this->postJson(self::API, $input)->assertCreated();
        $task = Assignment::first();
        $task->version()->update(['status' => 'archived']);
        $this->postJson(self::API, $input)->assertUnprocessable();
        $this->assertSame($task->version_id, $task->fresh()->version_id);
    }

    public function test_reassignment_cross_account_and_role_boundaries(): void
    {
        $id = $this->postJson(self::API, $this->bulk($this->period()))->assertCreated()->json('ids.0');
        $this->asUser($this->boss);
        $this->getJson(self::API.'/mine/'.$id)->assertNotFound();
        $this->getJson(self::API)->assertForbidden();
        $this->asUser($this->guru);
        $this->getJson(self::API.'/mine')->assertJsonPath('total', 2);
        $this->putJson(self::API.'/'.$id, ['action' => 'cancel'])->assertForbidden();
        $this->asUser($this->admin);
        $this->boss->assignRole('Guru');
        $this->manager->update(['is_teacher' => true]);
        Teaching::create(['teacher_id' => $this->manager->id, 'classroom_id' => $this->room->id]);
        $this->putJson(self::API.'/'.$id, ['action' => 'reassign', 'rater_id' => $this->manager->id])->assertOk();
        $this->getJson(self::API.'/'.$id)->assertJsonPath('histories.0.before.rater_id', $this->teacher->id);
        $this->asUser($this->guru);
        $this->getJson(self::API.'/mine/'.$id)->assertNotFound();
        $this->asUser($this->boss);
        $this->getJson(self::API.'/mine/'.$id)->assertOk()->assertJsonMissingPath('histories');
        $this->manager->person->update(['user_id' => null]);
        $this->getJson(self::API.'/mine/'.$id)->assertNotFound();
        $this->asUser(User::factory()->create()->assignRole('Orangtua'));
        $this->getJson(self::API.'/mine')->assertForbidden();
        $this->getJson(self::PERIOD)->assertForbidden();
    }

    public function test_four_components_and_separate_inboxes(): void
    {
        $this->postJson(self::API, $this->bulk($this->period()))->assertCreated();
        foreach ([1, 2] as $n) {
            $input = $this->staff($this->period('SDM-ABS', $n));
            $this->postJson(self::API, $input)->assertCreated()->assertJsonCount(2, 'ids');
            $this->postJson(self::API, $input)->assertUnprocessable();
        }
        $this->asUser($this->guru);
        $this->getJson(self::API.'/mine')->assertJsonPath('total', 4);
        $this->getJson(self::API.'/mine?kind=self')->assertJsonPath('total', 2);
        $this->asUser($this->boss);
        $this->getJson(self::API.'/mine')->assertJsonPath('total', 2)->assertJsonPath('data.0.kind', 'manager');
    }

    public function test_unlinked_staff_and_abs_version_lock(): void
    {
        $p = $this->period('SDM-ABS');
        $input = $this->staff($p);
        $this->teacher->person->update(['user_id' => null]);
        $this->getJson(self::PERIOD.'/'.$p.'/candidates')->assertOk();
        $this->postJson(self::API, $input)->assertUnprocessable();
        $input['participants'][0]['self'] = false;
        $this->postJson(self::API, $input)->assertCreated();
        $this->assertDatabaseCount('users', 3);
        $v = Assignment::sole()->version;
        $v->status = 'archived';
        $v->save();
        $new = $v->replicate();
        $new->number = 2;
        $new->status = 'published';
        $new->save();
        $first = Period::findOrFail($p);
        $second = $this->postJson(self::PERIOD, ['version_id' => $new->id, 'semester_id' => $this->next->id, 'slot' => 2] + $first->only(['name', 'year_id', 'active', 'starts_at', 'ends_at']))->assertCreated()->json('id');
        $this->postJson(self::API, ['period_id' => $second] + $input)->assertUnprocessable()->assertJsonValidationErrors('assignment');
    }

    public function test_schedule_round_trip_from_wib_and_changes_only_unused_tasks(): void
    {
        $data = $this->payload();
        $data['starts_at'] = '2027-01-05T09:00:00+07:00';
        $data['ends_at'] = '2027-01-15T17:00:00+07:00';
        $id = $this->postJson(self::PERIOD, $data)->assertCreated()->json('id');
        $this->getJson(self::PERIOD)->assertJsonPath('periods.0.ends_at', '2027-01-15T10:00:00.000000Z');
        $ids = $this->postJson(self::API, $this->bulk($id))->assertCreated()->json('ids');
        Assignment::whereKey($ids[0])->update(['status' => 'in_progress']);
        $this->putJson(self::API.'/'.$ids[0], ['action' => 'cancel'])->assertUnprocessable();
        $this->putJson(self::PERIOD.'/'.$id, ['ends_at' => '2027-01-20T17:00:00+07:00'] + $data)->assertOk();
        $this->getJson(self::API.'/'.$ids[0])->assertJsonPath('ends_at', '2027-01-15T10:00:00.000000Z');
        $this->getJson(self::API.'/'.$ids[1])->assertJsonPath('ends_at', '2027-01-20T10:00:00.000000Z')->assertJsonPath('histories.0.action', 'period_schedule');
    }

    public function test_abs_scope_and_term_consistency(): void
    {
        $p = $this->period('SDM-ABS');
        $this->postJson(self::PERIOD, ['slot' => 1] + $this->payload('SDM-ABS', 2))->assertUnprocessable();
        $input = $this->staff($p);
        $input['participants'][0]['manager_id'] = $this->teacher->id;
        $this->postJson(self::API, $input)->assertUnprocessable();
        $this->assertDatabaseCount('assessment_assignments', 0);
        $this->asUser($this->boss);
        $this->getJson(self::API.'/mine')->assertJsonPath('total', 0);
        $this->asUser($this->admin);
        $this->postJson(self::API, $this->staff($p))->assertCreated();
        $this->teacher->supervisions()->delete();
        $this->asUser($this->boss);
        $this->getJson(self::API.'/mine')->assertJsonPath('total', 1);
    }

    public function test_revoked_permission_and_non_class_participant(): void
    {
        $input = $this->bulk($this->period());
        Student::findOrFail($this->students[1]['id'])->placements()->delete();
        $this->postJson(self::API, $input)->assertUnprocessable();
        $this->assertDatabaseCount('assessment_assignments', 0);
        $this->admin->roles()->first()->revokePermissionTo('assessment.assign');
        $this->asUser($this->admin->fresh());
        $this->getJson(self::API)->assertForbidden();
    }
}
