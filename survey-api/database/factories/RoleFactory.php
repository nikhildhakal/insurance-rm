<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    protected $model = Role::class;

    public function definition(): array
    {
        $roles = [
            ['name' => 'super_admin', 'display_name' => 'Super Administrator', 'description' => 'Full system access'],
            ['name' => 'admin', 'display_name' => 'Administrator', 'description' => 'Company admin with claim management access'],
            ['name' => 'branch_office', 'display_name' => 'Branch Office', 'description' => 'Branch office user with claim management access'],
            ['name' => 'claim_team', 'display_name' => 'Claim Team', 'description' => 'Internal claim team user with claim management access'],
            ['name' => 'surveyor', 'display_name' => 'Surveyor', 'description' => 'Field surveyor who assesses claims'],
['name' => 'checker',  'display_name' => 'Claims Checker',   'description' => 'Reviews and validates submitted claim documents for completeness and accuracy'],
['name' => 'verifier', 'display_name' => 'Claims Verifier',  'description' => 'Verifies claim authenticity and assesses eligibility based on policy terms'],
['name' => 'approver', 'display_name' => 'Claims Approver',  'description' => 'Grants final approval or rejection of verified claims and authorizes settlements'],
        ];

        $role = $this->faker->randomElement($roles);

        return [
            'name' => $role['name'],
            'display_name' => $role['display_name'],
            'description' => $role['description'],
        ];
    }
}
