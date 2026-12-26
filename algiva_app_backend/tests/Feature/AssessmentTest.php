<?php

namespace Tests\Feature;

use App\Assessment\Definition;
use App\Assessment\Template;
use App\Assessment\Version;
use App\Models\User;
use Database\Seeders\AssessmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssessmentTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/v1/assessments';

    private function login(string $role = 'Superadmin'): User
    {
        $user = User::factory()->create()->assignRole($role);
        $this->withToken($user->createToken('test')->plainTextToken);

        return $user;
    }

    private function draft(string $code = 'SD-1'): array
    {
        $id = Template::whereCode($code)->sole()->versions()->sole()->id;

        return $this->getJson(self::API.'/'.$id)->assertOk()->json();
    }

    public function test_requires_role_and_permission(): void
    {
        $this->getJson(self::API)->assertUnauthorized();
        $this->login('Guru')->givePermissionTo('assessment.manage');
        $this->getJson(self::API)->assertForbidden();
        $this->postJson(self::API.'/'.Version::first()->id.'/publish')->assertForbidden();
    }

    public function test_admin_without_permission_cannot_manage(): void
    {
        $this->login()->roles()->first()->revokePermissionTo('assessment.manage');
        $this->getJson(self::API)->assertForbidden();
    }

    public function test_sd_narrative_publication_and_immutable_history(): void
    {
        $this->login();
        $this->getJson(self::API)->assertOk()->assertJsonCount(9, 'templates');
        $v = $this->draft();
        $url = self::API.'/'.$v['id'];
        $v['sections'][3]['indicators'][0]['required'] = false;
        $v = $this->postJson($url.'/save', $v)->assertOk()->json();
        $this->postJson($url.'/publish', $v)->assertUnprocessable();
        $v['sections'][3]['indicators'][0]['required'] = true;
        $options = [];
        foreach (Definition::STARS as $n => $label) {
            $options[] = ['label' => $label, 'score' => $n + 1, 'value' => (string) ($n + 1), 'position' => $n + 1];
        }
        $v['sections'][0]['indicators'][] = ['key' => 'demo', 'name' => 'Uji', 'type' => 'star_rating', 'options' => $options, 'required' => false, 'active' => true, 'position' => 1];
        $saved = $this->postJson($url.'/save', $v)->assertOk()->json();
        $this->postJson($url.'/save', $v)->assertConflict();
        $published = $this->postJson($url.'/publish', $saved)->assertOk()->json();
        foreach (['save', 'discard'] as $op) {
            $this->postJson($url.'/'.$op, $published)->assertConflict();
        }
        $copy = $this->postJson($url.'/copy', $published)->assertSuccessful()->assertJsonPath('number', 2)->json();
        $copy['sections'][0]['indicators'] = [];
        $path = self::API.'/'.$copy['id'];
        $copy = $this->postJson($path.'/save', $copy)->assertOk()->json();
        $this->postJson($path.'/publish', $copy)->assertOk();
        $this->getJson($url)->assertJsonPath('status', 'archived')->assertJsonPath('sections.0.indicators.0.key', 'demo')->assertJsonCount(4, 'sections.0.indicators.0.options');
        $this->postJson($url.'/toggle', ['revision' => $published['revision'] + 1])->assertJsonPath('active', false);
        $this->getJson($url)->assertOk();
    }

    public function test_numeric_rules_and_seed_preservation(): void
    {
        $this->login();
        $v = $this->draft('SDM-ABS');
        $v['rules']['scale'] = ['min' => 10, 'max' => 100, 'step' => 0.5, 'precision' => 1];
        $v['sections'][0]['indicators'][] = ['key' => 'demo', 'name' => 'Demo', 'type' => 'numeric', 'required' => true, 'active' => true, 'position' => 1, 'options' => []];
        $url = self::API.'/'.$v['id'];
        $v = $this->postJson($url.'/save', $v)->assertOk()->json();
        $this->seed(AssessmentSeeder::class);
        $this->assertDatabaseCount('assessment_templates', 9);
        $this->getJson($url)->assertJsonPath('rules.scale.min', 10);
        $bad = $v;
        $bad['rules']['scale']['step'] = 0;
        $this->postJson($url.'/save', $bad)->assertUnprocessable();
        $bad = $v;
        $bad['rules']['method'] = 'eval';
        $this->postJson($url.'/save', $bad)->assertUnprocessable();
        $published = $this->postJson($url.'/publish', $v)->assertOk()->json();
        $copy = $this->postJson($url.'/copy', $published)->assertSuccessful()->json();
        $copy['rules']['scale'] = ['min' => 1, 'max' => 10, 'step' => 1, 'precision' => 0];
        $this->postJson(self::API.'/'.$copy['id'].'/save', $copy)->assertOk()->assertJsonPath('rules.scale.max', 10);
        $this->getJson($url)->assertJsonPath('rules.scale.max', 100);

    }

    public function test_new_staff_draft_and_missing_raters(): void
    {
        $this->login();
        $rules = Definition::defaults('staff');
        $rules['raters'] = ['self'];
        $draft = $this->postJson(self::API, ['name' => 'Uji SDM', 'code' => 'abs-demo', 'target' => 'staff', 'rules' => $rules, 'sections' => []])->assertCreated()->json();
        $this->postJson(self::API.'/'.$draft['id'].'/publish', $draft)->assertUnprocessable()->assertJsonValidationErrors('definition');
        $draft['rules']['components']['1:self'] = 10;
        $this->postJson(self::API.'/'.$draft['id'].'/save', $draft)->assertUnprocessable();
    }

    public function test_duplicate_keys_and_foreign_options_are_rejected(): void
    {
        $this->login();
        $draft = $this->draft();
        $url = self::API.'/'.$draft['id'].'/save';
        $draft['sections'][0]['indicators'] = $draft['sections'][3]['indicators'];
        $this->postJson($url, $draft)->assertUnprocessable();
        $draft['sections'][0]['indicators'][0]['key'] = 'other';
        $draft['sections'][0]['indicators'][0]['options'] = [['label' => 'Test', 'value' => 'test', 'score' => 1, 'position' => 1]];
        $this->postJson($url, $draft)->assertUnprocessable();
    }

    public function test_custom_template_tree_and_choice_options(): void
    {
        $this->login();
        $v = $this->draft('TK-A');
        $v['code'] = 'TEST';
        $v['sections'][1]['parent'] = 'group_1';
        $options = [];
        foreach (Definition::CHOICES as $value => $label) {
            $options[] = compact('value', 'label') + ['score' => count($options) + 1, 'position' => count($options) + 1];
        }
        $v['sections'][1]['indicators'][] = ['key' => 'demo', 'name' => 'Demo', 'type' => 'single_choice', 'required' => true, 'active' => true, 'position' => 1, 'options' => $options];
        $created = $this->postJson(self::API, $v)->assertCreated()->json();
        $url = self::API.'/'.$created['id'];
        $created['sections'][0]['parent'] = 'group_2';
        $this->postJson($url.'/save', $created)->assertUnprocessable();
        $this->postJson($url.'/discard',$created)->assertNoContent();
        $this->getJson($url)->assertNotFound();
    }
}
