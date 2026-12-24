<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_invalid_bearer_token_is_rejected(): void
    {
        $this->withToken('example')->getJson('/api/v1/me')->assertUnauthorized();
    }

    private function login(string $role): User
    {
        $user = User::factory()->create()->assignRole($role);
        $token = $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])->assertOk()->json('token');
        $this->withToken($token);

        return $user;
    }

    public function test_admin_can_manage_accounts_and_assign_access(): void
    {
        $admin = $this->login('Superadmin');
        $this->postJson('/api/v1/permissions', ['name' => 'documents.export'])->assertNoContent();
        $this->postJson('/api/v1/roles', ['name' => 'Editor', 'permissions' => ['documents.export']])->assertNoContent();
        $data = ['email' => 'test@example.com', 'name' => 'Tes', 'active' => true, 'roles' => ['Editor'], 'password' => 'example123'];
        $this->postJson('/api/v1/users', $data)->assertNoContent();
        $user = User::whereEmail($data['email'])->firstOrFail();
        $this->assertTrue($user->can('documents.export'));
        $this->getJson('/api/v1/users')->assertOk()->assertJsonCount(2);
        $this->putJson('/api/v1/users/'.$user->id, ['active' => false] + $data)->assertNoContent();
        $this->putJson('/api/v1/users/'.$admin->id, ['email' => $admin->email, 'active' => false] + $data)->assertStatus(422);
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
        auth()->forgetGuards();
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
        $this->assertTrue(User::sole()->active);
        $this->artisan('account:bootstrap')->assertFailed();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_inactive_user_with_existing_token_is_rejected(): void
    {
        $user = $this->login('Operator');
        $user->active = false;
        $user->save();
        auth()->forgetGuards();
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_assignment_can_be_revoked_without_deleting_role(): void
    {
        $this->login('Superadmin');
        $this->postJson('/api/v1/permissions', ['name' => 'documents.export'])->assertNoContent();
        $role = Role::findByName('Operator', 'web');
        $operator = User::factory()->create()->assignRole($role);
        foreach ([true, false] as $allowed) {
            $this->putJson('/api/v1/roles/'.$role->id, [
                'name' => 'Operator',
                'permissions' => $allowed ? ['documents.export'] : [],
            ])->assertNoContent();
            $this->assertSame($allowed, $operator->fresh()->can('documents.export'));
        }
        $this->deleteJson('/api/v1/roles/'.$role->id)->assertStatus(422);
    }

    public function test_reset_link_is_private_single_use_and_revokes_tokens(): void
    {
        Notification::fake();
        $user = $this->login('Orangtua');
        $this->postJson('/api/v1/forgot-password', ['email' => 'unknown@example.test'])->assertNoContent();
        $this->postJson('/api/v1/forgot-password', ['email' => $user->email])->assertNoContent();
        $notification = Notification::sent($user, ResetPassword::class)->sole();
        $this->assertStringContainsString('/reset-password#token=', $notification->toMail($user)->actionUrl);
        $data = ['email' => $user->email, 'token' => $notification->token, 'password' => 'New-example-123', 'password_confirmation' => 'New-example-123'];
        $this->postJson('/api/v1/reset-password', $data)->assertNoContent();
        $this->postJson('/api/v1/reset-password', $data)->assertUnprocessable();
        auth()->forgetGuards();
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->postJson('/api/v1/login', $data)->assertOk();
    }

    public function test_reactivation_does_not_restore_revoked_tokens(): void
    {
        $this->login('Superadmin');
        $target = User::factory()->create()->assignRole('Guru');
        $old = $target->createToken('test')->plainTextToken;
        foreach ([false, true] as $active) {
            $this->putJson('/api/v1/users/'.$target->id, $target->only('name', 'email') + ['active' => $active, 'roles' => ['Guru', 'Orangtua']])->assertNoContent();
        }
        auth()->forgetGuards();
        $this->withToken($old)->getJson('/api/v1/me')->assertUnauthorized();
        $this->postJson('/api/v1/login', ['email' => $target->email, 'password' => 'password'])->assertOk()->assertJsonCount(2, 'user.roles');
    }

    public function test_registration_is_closed_and_admin_requires_permission(): void
    {
        $this->postJson('/api/v1/register')->assertNotFound();
        $this->postJson('/register')->assertNotFound();
        $this->login('Superadmin');
        $this->postJson('/api/v1/roles', ['name' => 'Editor', 'permissions' => ['access.manage']])->assertUnprocessable();
        Role::findByName('Superadmin', 'web')->revokePermissionTo('access.manage');
        auth()->forgetGuards();
        $this->getJson('/api/v1/users')->assertForbidden();
    }

    public function test_wrong_password_and_expired_token_are_rejected(): void
    {
        $user = $this->login('Operator');
        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'incorrect'])->assertUnauthorized();
        $this->getJson('/api/v1/roles')->assertForbidden();
        $this->travel(config('auth.token_minutes') + 1)->minutes();
        auth()->forgetGuards();
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }
}
