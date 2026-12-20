<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_bearer_token_cannot_replace_a_web_session(): void
    {
        $this->withToken('example')->getJson('/api/v1/me')->assertUnauthorized();
    }

    private function login(string $role): User
    {
        $user = User::factory()->create()->assignRole($role);
        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])->assertOk();

        return $user;
    }

    public function test_admin_can_manage_accounts_and_assign_access(): void
    {
        $admin = $this->login('Superadmin');
        $this->postJson('/api/v1/permissions', ['name' => 'documents.export'])->assertNoContent();
        $this->postJson('/api/v1/roles', ['name' => 'Editor', 'permissions' => ['assessments.create']])->assertNoContent();
        $data = ['email' => 'test@example.com', 'name' => 'Tes', 'active' => true, 'roles' => ['Editor'], 'password' => 'example123'];
        $this->postJson('/api/v1/users', $data)->assertNoContent();
        $user = User::whereEmail($data['email'])->firstOrFail();
        $this->assertTrue($user->can('assessments.create'));
        $this->getJson('/api/v1/users')->assertOk()->assertJsonCount(2);
        $this->putJson('/api/v1/users/'.$user->id, ['active' => false] + $data)->assertNoContent();
        $this->deleteJson('/api/v1/users/'.$admin->id)->assertStatus(422);
        $this->deleteJson('/api/v1/users/'.$user->id)->assertNoContent();
        $this->deleteJson('/api/v1/roles/'.Role::findByName('Editor', 'web')->id)->assertNoContent();
    }

    public function test_regular_user_can_only_manage_self(): void
    {
        $this->getJson('/api/v1/users')->assertUnauthorized();
        $user = $this->login('Guru');
        foreach (['users', 'roles', 'permissions'] as $path) {
            $this->getJson('/api/v1/'.$path)->assertForbidden();
            $this->postJson('/api/v1/'.$path)->assertForbidden();
        }
        $this->putJson('/api/v1/profile', ['name' => 'Guru', 'email' => $user->email, 'roles' => ['Superadmin']])->assertOk()->assertJsonPath('roles.0', 'Guru');
        $this->putJson('/api/v1/password', ['current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password'])->assertNoContent();
        $this->postJson('/api/v1/logout')->assertNoContent();
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_disabled_account_cannot_login(): void
    {
        $user = User::factory()->create(['active' => false]);
        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])->assertUnauthorized();
    }

    public function test_bootstrap_creates_first_superadmin(): void
    {
        $this->artisan('account:bootstrap')
            ->expectsQuestion('Nama', 'Pengelola')
            ->expectsQuestion('Email', 'admin@example.test')
            ->expectsQuestion('Password (minimal 8 karakter)', 'sample-password')
            ->assertSuccessful();
        $this->assertTrue(User::sole()->hasRole('Superadmin'));
    }

    public function test_previous_session_is_rejected_after_reactivation(): void
    {
        $user = $this->login('Operator');
        $user->increment('session_version');
        auth()->forgetGuards();
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_assignment_can_be_revoked_without_deleting_role(): void
    {
        $this->login('Superadmin');
        $role = Role::findByName('Operator', 'web');
        $operator = User::factory()->create()->assignRole($role);
        foreach ([true, false] as $allowed) {
            $this->putJson('/api/v1/roles/'.$role->id, [
                'name' => 'Operator',
                'permissions' => $allowed ? ['assessments.create'] : [],
            ])->assertNoContent();
            $this->assertSame($allowed, $operator->fresh()->can('assessments.create'));
        }
        $this->deleteJson('/api/v1/roles/'.$role->id)->assertStatus(422);
    }
}
