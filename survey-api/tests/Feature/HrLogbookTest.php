<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleLog;
use Laravel\Sanctum\Sanctum;

/**
 * Vehicle logbook: vehicles in /api/hr/settings/vehicles, entries in
 * /api/hr/core/logbooks and the employee's own entries in /api/hr/me/logbooks.
 */
class HrLogbookTest extends HrTestCase
{
    private Employee $ram;

    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->runHrMigrations();
        $this->ram = $this->makeEmployee('Ram', 'Thapa', ['staff_id' => 'E-001']);
        $this->vehicle = Vehicle::create(['vehicle_no' => 'Lu 3 Cha 8489', 'name' => 'Bolero']);
    }

    private function entry(array $overrides = []): array
    {
        return $overrides + [
            'vehicle_id' => $this->vehicle->id,
            'employee_id' => $this->ram->id,
            'purpose_of_visit' => 'Survey',
            'visit_location' => 'Butwal',
            'starting_km' => 1200,
            'ending_km' => 1265.5,
            'log_date' => '2026-12-10',
            'fuel_quantity' => 20,
            'fuel_amount' => 3500,
        ];
    }

    public function test_hr_admin_manages_vehicles_and_cannot_delete_one_in_use(): void
    {
        $this->actingAsHrAdmin();
        $url = '/api/hr/settings/vehicles';

        $id = $this->postJson($url, ['vehicle_no' => 'Ba 2 Pa 1234', 'name' => 'Pickup'])->assertCreated()->json('id');
        $this->postJson($url, ['vehicle_no' => 'Ba 2 Pa 1234'])->assertUnprocessable()->assertJsonValidationErrors('vehicle_no');
        $this->putJson("{$url}/{$id}", ['vehicle_no' => 'Ba 2 Pa 1234', 'is_active' => false])->assertOk()->assertJsonPath('is_active', false);
        $this->getJson($url)->assertOk()->assertJsonCount(2)->assertJsonPath('0.vehicle_no', 'Ba 2 Pa 1234');
        $this->deleteJson("{$url}/{$id}")->assertOk();

        VehicleLog::create($this->entry());
        $this->deleteJson("{$url}/{$this->vehicle->id}")->assertUnprocessable();
    }

    public function test_hr_admin_adds_lists_filters_edits_and_deletes_entries(): void
    {
        $hr = $this->actingAsHrAdmin();
        $url = '/api/hr/core/logbooks';

        $id = $this->postJson($url, $this->entry())
            ->assertCreated()
            ->assertJsonPath('vehicle.vehicle_no', 'Lu 3 Cha 8489')
            ->assertJsonPath('employee.staff_id', 'E-001')
            ->assertJsonPath('distance_km', '65.50')
            ->json('id');
        $this->assertSame($hr->id, VehicleLog::find($id)->created_by);

        // Employee is optional; ending km is optional but not below the start.
        $this->postJson($url, $this->entry(['employee_id' => null, 'ending_km' => null, 'log_date' => '2026-11-01']))->assertCreated();
        $this->postJson($url, $this->entry(['ending_km' => 100]))->assertUnprocessable()->assertJsonValidationErrors('ending_km');
        $this->postJson($url, [])->assertUnprocessable()
            ->assertJsonValidationErrors(['vehicle_id', 'purpose_of_visit', 'visit_location', 'starting_km', 'log_date', 'fuel_quantity', 'fuel_amount']);

        $other = Vehicle::create(['vehicle_no' => 'Ba 1 Kha 99']);
        $this->getJson($url)->assertJsonPath('total', 2)->assertJsonPath('data.0.id', $id);
        $this->getJson("{$url}?vehicle_id={$other->id}")->assertJsonPath('total', 0);
        $this->getJson("{$url}?from=2026-12-01")->assertJsonPath('total', 1);

        $this->putJson("{$url}/{$id}", $this->entry(['visit_location' => 'Bhairahawa']))->assertOk()->assertJsonPath('visit_location', 'Bhairahawa');
        $this->deleteJson("{$url}/{$id}")->assertOk();
        $this->getJson($url)->assertJsonPath('total', 1);
    }

    public function test_employee_adds_own_entry_for_an_active_vehicle_only(): void
    {
        $user = User::findOrFail($this->ram->id);
        $user->assignRole(Role::findByName('employee', 'sanctum'));
        Sanctum::actingAs($user, ['*'], 'sanctum');
        $inactive = Vehicle::create(['vehicle_no' => 'Old 1', 'is_active' => false]);

        // Employee id in the payload is ignored: it is always the signed-in employee.
        $this->postJson('/api/hr/me/logbooks', $this->entry(['employee_id' => 999]))->assertCreated()->assertJsonPath('vehicle_no', 'Lu 3 Cha 8489');
        $this->assertSame($this->ram->id, VehicleLog::sole()->employee_id);
        $this->postJson('/api/hr/me/logbooks', $this->entry(['vehicle_id' => $inactive->id]))->assertUnprocessable()->assertJsonValidationErrors('vehicle_id');

        $this->getJson('/api/hr/me')
            ->assertOk()
            ->assertJsonPath('can.submit_logbook', true)
            ->assertJsonCount(1, 'recent_logbooks')
            ->assertJsonCount(1, 'lookups.vehicles');

        // Employees cannot use the HR endpoints.
        $this->getJson('/api/hr/core/logbooks')->assertForbidden();
        $this->getJson('/api/hr/settings/vehicles')->assertForbidden();
    }
}
