<?php

namespace Tests\Feature;

use App\Master\Catalog;
use App\Models\Classroom;
use App\Models\Employee;
use App\Models\Grade;
use App\Models\Guardian;
use App\Models\Person;
use App\Models\Placement;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DemoMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MasterTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/master/';

    private function login(string $role = 'Superadmin'): User
    {
        $actor = User::factory()->create()->assignRole($role);
        $this->withToken($actor->createToken('test')->plainTextToken);

        return $actor;
    }

    private function createRecord(string $resource, array $values): string
    {
        $id = $this->postJson(self::URL.$resource, $values)->assertCreated()->json('id');
        $this->assertTrue(Str::isUuid($id, 7));

        return $id;
    }

    public function test_account_links_are_optional_unique_and_preserve_profiles(): void
    {
        $admin = $this->login();
        $this->assertTrue(Str::isUuid($admin->id, 7));
        $data = ['name' => 'Contoh', 'code' => 'X'];
        $person = $this->createRecord('people', $data);
        $this->createRecord('employees', ['person_id' => $person, 'code' => 'G1', 'is_teacher' => true]);
        $this->createRecord('guardians', ['person_id' => $person]);
        $this->assertDatabaseCount('users', 1);
        $account = User::factory()->create()->assignRole(['Guru', 'Orangtua']);
        $this->putJson(self::URL.'people/'.$person, $data + ['user_id' => $account->id])->assertOk();
        $this->postJson(self::URL.'people', ['name' => 'Lain', 'code' => 'Y', 'user_id' => $account->id])->assertUnprocessable();
        $this->putJson('/api/v1/users/'.$account->id, $account->only('name', 'email') + ['active' => false, 'roles' => ['Guru', 'Orangtua']])->assertNoContent();
        $this->assertSame($person, $account->person->id);
        $this->assertSame(Guardian::sole()->person_id, Employee::sole()->person_id);
        $this->assertSame($account->person->guardian->person_id, $account->person->employee->person_id);
        $this->deleteJson(self::URL.'people/'.$person)->assertUnprocessable();
    }

    public function test_permissions_and_single_school(): void
    {
        $this->getJson(self::URL.'students')->assertUnauthorized();
        foreach (['Guru', 'Orangtua'] as $role) {
            $this->login($role);
            $this->postJson(self::URL.'people', [])->assertForbidden();
            $this->getJson(self::URL.'students')->assertForbidden();
            auth()->forgetGuards();
        }
        $operator = $this->login('Operator');
        $this->getJson(self::URL.'schools')->assertForbidden();
        $this->postJson(self::URL.'people', ['name' => 'Tes', 'code' => 'ABC', 'user_id' => $operator->id])->assertUnprocessable();
        $this->getJson(self::URL.'grades')->assertOk()->assertJsonPath('total', 8);
        $operator->roles()->first()->revokePermissionTo('master.manage');
        auth()->forgetGuards();
        $this->getJson(self::URL.'grades')->assertForbidden();
        auth()->forgetGuards();
        $this->login();
        $id = $this->createRecord('schools', ['name' => 'Demo']);
        $this->postJson(self::URL.'schools', ['name' => 'Lain'])->assertUnprocessable();
        $this->deleteJson(self::URL.'schools/'.$id)->assertNoContent();
    }

    public function test_enrollment_dates_and_class_history(): void
    {
        $this->login('Operator');
        $year = $this->createRecord('academic-years', ['name' => 'Contoh', 'starts_on' => '2026-07-01', 'ends_on' => '2027-06-30']);
        $this->postJson(self::URL.'semesters', ['year_id' => $year, 'name' => 'Awal', 'starts_on' => '2026-01-01', 'ends_on' => '2026-09-01'])->assertUnprocessable();
        $fields = ['year_id' => $year, 'grade_id' => Grade::first()->id];
        $a = $this->createRecord('classrooms', $fields + ['name' => 'A']);
        $b = $this->createRecord('classrooms', $fields + ['name' => 'B']);
        $person = $this->createRecord('people', ['name' => 'Contoh', 'code' => '001']);
        $student = $this->createRecord('students', ['person_id' => $person, 'code' => 'S-1']);
        $this->assertDatabaseCount('users', 1);
        $first = ['student_id' => $student, 'classroom_id' => $a, 'starts_on' => '2026-07-01'];
        $id = $this->createRecord('placements', $first);
        $second = ['student_id' => $student, 'classroom_id' => $b, 'starts_on' => '2026-09-01'];
        $this->postJson(self::URL.'placements', $second)->assertUnprocessable();
        $this->putJson(self::URL.'placements/'.$id, $first + ['ends_on' => '2026-08-31'])->assertOk();
        $this->createRecord('placements', $second);
        $this->getJson(self::URL.'placements?student_id='.$student)->assertJsonPath('total', 2);
        $this->deleteJson(self::URL.'classrooms/'.$a)->assertUnprocessable();
        $this->deleteJson(self::URL.'placements/'.$id)->assertNoContent();
        $this->assertSoftDeleted('placements', ['id' => $id]);
        $this->assertSame(2, Placement::withTrashed()->count());
        $this->createRecord('placements', $first + ['ends_on' => '2026-08-31']);
        $this->getJson(self::URL.'placements?archived=1')->assertJsonPath('total', 1);
    }

    public function test_relationships_search_and_filters(): void
    {
        $this->login();
        $this->seed(DemoMasterSeeder::class);
        $this->seed(DemoMasterSeeder::class);
        $this->assertSame(2, Guardian::sole()->students()->count());
        $manager = Employee::where('is_teacher', false)->sole();
        $teacher = Employee::where('is_teacher', true)->sole();
        $guardian = $this->createRecord('guardians', ['person_id' => $manager->person_id]);
        $this->createRecord('guardianships', ['student_id' => Student::first()->id, 'guardian_id' => $guardian, 'relationship' => 'Wali lain']);
        $this->assertSame(2, Student::first()->guardians()->count());
        $this->assertSame($manager->id, $teacher->supervisions()->sole()->manager->id);
        $this->postJson(self::URL.'supervisions', ['manager_id' => $teacher->id, 'employee_id' => $teacher->id, 'starts_on' => '2026-07-01'])->assertUnprocessable();
        $this->postJson(self::URL.'teachings', ['teacher_id' => $manager->id, 'classroom_id' => Classroom::sole()->id])->assertUnprocessable();
        $this->getJson(self::URL.'employees?is_teacher=1')->assertJsonPath('total', 1);
        $this->getJson(self::URL.'placements?q=Contoh')->assertJsonPath('total', 2);
        foreach (Catalog::MODELS as $path => $model) {
            $this->getJson(self::URL.$path)->assertOk()->assertJsonStructure(['data', 'total', 'last_page']);
        }
    }

    public function test_pagination_filters_and_duplicate_codes(): void
    {
        $this->login('Operator');
        foreach (range(1, 16) as $index) {
            Person::create(['name' => 'Uji '.$index, 'code' => 'UNIT-'.$index]);
        }
        $this->getJson(self::URL.'people?page=2')->assertJsonCount(1, 'data')->assertJsonMissingPath('data.0.user_id');
        $this->getJson(self::URL.'people?q=unit-16')->assertJsonPath('total', 1);
        $this->postJson(self::URL.'people', ['name' => 'Uji', 'code' => 'unit-16'])->assertUnprocessable();
        $this->getJson(self::URL.'people/1')->assertNotFound();
        $this->postJson(self::URL.'students', ['person_id' => 'invalid', 'code' => 'S'])->assertUnprocessable();
    }
}
