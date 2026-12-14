<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Role;
use App\Models\Trainer;
use App\Models\Training;
use App\Models\TrainingType;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

/**
 * Training: types in /api/hr/settings/training-types, trainers in
 * /api/hr/trainers and trainings in /api/hr/trainings.
 */
class HrTrainingTest extends HrTestCase
{
    private Employee $ram;

    private Employee $sita;

    private Trainer $trainer;

    private TrainingType $type;

    protected function setUp(): void
    {
        parent::setUp();
        $this->runHrMigrations();
        $this->ram = $this->makeEmployee('Ram', 'Thapa', ['staff_id' => 'E-001']);
        $this->sita = $this->makeEmployee('Sita', 'Rai', ['staff_id' => 'E-002']);
        $this->trainer = Trainer::create(['first_name' => 'Hari', 'last_name' => 'KC', 'expertise' => 'Underwriting']);
        $this->type = TrainingType::where('name', 'Technical')->firstOrFail();
    }

    private function training(array $overrides = []): array
    {
        return $overrides + [
            'training_type_id' => $this->type->id,
            'trainer_id' => $this->trainer->id,
            'employee_ids' => [$this->ram->id, $this->sita->id],
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-12',
            'training_cost' => 15000,
            'description' => 'Motor claims basics',
        ];
    }

    public function test_hr_admin_manages_training_types_and_cannot_delete_one_in_use(): void
    {
        $this->actingAsHrAdmin();
        $url = '/api/hr/settings/training-types';

        $this->getJson($url)->assertOk()->assertJsonCount(4);
        $id = $this->postJson($url, ['name' => 'Compliance'])->assertCreated()->json('id');
        $this->postJson($url, ['name' => 'Compliance'])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->deleteJson("{$url}/{$id}")->assertOk();

        $this->postJson('/api/hr/trainings', $this->training())->assertCreated();
        $this->deleteJson("{$url}/{$this->type->id}")->assertUnprocessable();
    }

    public function test_hr_admin_manages_trainers_and_cannot_delete_one_in_use(): void
    {
        $this->actingAsHrAdmin();
        $url = '/api/hr/trainers';

        $id = $this->postJson($url, ['first_name' => 'Gita', 'email' => 'gita@example.com'])
            ->assertCreated()->assertJsonPath('full_name', 'Gita')->json('id');
        $this->postJson($url, ['email' => 'bad'])->assertUnprocessable()->assertJsonValidationErrors(['first_name', 'email']);
        $this->putJson("{$url}/{$id}", ['first_name' => 'Gita', 'is_active' => false])->assertOk()->assertJsonPath('is_active', false);
        $this->getJson($url)->assertOk()->assertJsonPath('total', 2);
        $this->getJson("{$url}?search=underwrit")->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $this->trainer->id);
        $this->getJson("{$url}?is_active=0")->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $id);
        $this->deleteJson("{$url}/{$id}")->assertOk();

        $this->postJson('/api/hr/trainings', $this->training())->assertCreated();
        $this->deleteJson("{$url}/{$this->trainer->id}")->assertUnprocessable();
    }

    public function test_hr_admin_adds_lists_filters_edits_and_deletes_trainings(): void
    {
        $hr = $this->actingAsHrAdmin();
        $url = '/api/hr/trainings';

        $id = $this->postJson($url, $this->training())
            ->assertCreated()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('training_type.name', 'Technical')
            ->assertJsonPath('trainer.full_name', 'Hari KC')
            ->assertJsonCount(2, 'employees')
            ->json('id');
        $this->assertSame($hr->id, Training::find($id)->created_by);

        $this->postJson($url, $this->training(['end_date' => '2026-12-01']))->assertUnprocessable()->assertJsonValidationErrors('end_date');
        $this->postJson($url, $this->training(['employee_ids' => []]))->assertUnprocessable()->assertJsonValidationErrors('employee_ids');
        $this->postJson($url, [])->assertUnprocessable()
            ->assertJsonValidationErrors(['training_type_id', 'trainer_id', 'employee_ids', 'start_date', 'end_date']);

        $this->postJson($url, $this->training(['employee_ids' => [$this->sita->id], 'start_date' => '2026-11-01', 'end_date' => '2026-11-02', 'status' => 'completed']))->assertCreated();
        $this->getJson($url)->assertJsonPath('total', 2)->assertJsonPath('data.0.id', $id);
        $this->getJson("{$url}?employee_id={$this->ram->id}")->assertJsonPath('total', 1);
        $this->getJson("{$url}?status=completed")->assertJsonPath('total', 1);
        // Overlapping the period counts.
        $this->getJson("{$url}?from=2026-12-11&to=2026-12-31")->assertJsonPath('total', 1);

        $this->putJson("{$url}/{$id}", $this->training(['employee_ids' => [$this->ram->id], 'status' => 'started']))
            ->assertOk()->assertJsonPath('status', 'started')->assertJsonCount(1, 'employees');
        $this->assertSame([$id], $this->ram->trainings()->pluck('trainings.id')->all());

        $this->getJson("{$url}/lookups")->assertOk()->assertJsonCount(4, 'training_types')->assertJsonCount(1, 'trainers');

        $this->deleteJson("{$url}/{$id}")->assertOk();
        $this->getJson($url)->assertJsonPath('total', 1);
    }

    public function test_employees_cannot_use_training_endpoints(): void
    {
        $user = User::findOrFail($this->ram->id);
        $user->assignRole(Role::findByName('employee', 'sanctum'));
        Sanctum::actingAs($user, ['*'], 'sanctum');

        $this->getJson('/api/hr/trainings')->assertForbidden();
        $this->postJson('/api/hr/trainings', $this->training())->assertForbidden();
        $this->getJson('/api/hr/trainers')->assertForbidden();
        $this->deleteJson("/api/hr/trainers/{$this->trainer->id}")->assertForbidden();
        $this->getJson('/api/hr/settings/training-types')->assertForbidden();
    }
}
