<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

/**
 * Users with more than one role keep all of them, and role checks look at every role.
 */
class MultiRoleUserTest extends HrTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->runHrMigrations();
        Role::create(['name' => 'dev_officer', 'guard_name' => 'sanctum']);
    }

    private function makeUser(string $email, array $roles): User
    {
        $user = User::query()->forceCreate(['name' => $email, 'email' => $email, 'password' => 'x']);
        $user->syncRoles(array_map(fn ($name) => Role::findByName($name, 'sanctum'), $roles));

        return $user;
    }

    public function test_renaming_a_role_keeps_users_other_roles(): void
    {
        $ram = $this->makeUser('ram@example.test', ['dev_officer', 'employee']);
        Sanctum::actingAs($this->makeUser('boss@example.test', ['super_admin']), ['*'], 'sanctum');

        $role = Role::findByName('dev_officer', 'sanctum');
        $this->putJson("/api/roles/{$role->id}", ['name' => 'Development Officer'])->assertOk();

        $this->assertEqualsCanonicalizing(['development_officer', 'employee'], $ram->fresh()->getRoleNames()->all());
    }

    public function test_role_checks_see_every_role_not_just_the_first(): void
    {
        $user = $this->makeUser('multi@example.test', ['employee', 'surveyor']);

        $this->assertTrue($user->hasRole('surveyor'));
        $this->assertTrue($user->hasAnyRole(['admin', 'surveyor']));
    }
}
