<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\QualificationEducationLevel;
use App\Models\RelationType;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

class HrEmployeeProfileTest extends HrTestCase
{
    public function test_contacts_crud_keeps_a_single_primary(): void
    {
        $this->runHrMigrations();
        $this->actingAsHrAdmin();
        $employee = $this->makeEmployee('Sita', 'Rai');
        $spouse = RelationType::create(['name' => 'Spouse']);
        $nepal = Country::create(['name' => 'Nepal']);
        $url = "/api/hr/employees/{$employee->id}/contacts";

        $first = $this->postJson($url, ['contact_name' => 'Hari Rai', 'relation_type_id' => $spouse->id, 'is_primary' => true, 'country_id' => $nepal->id])
            ->assertCreated()
            ->assertJsonPath('relation_type.name', 'Spouse')
            ->assertJsonPath('country.name', 'Nepal')
            ->json('id');
        $second = $this->postJson($url, ['contact_name' => 'Gita Rai', 'is_primary' => true])->assertCreated()->json('id');

        $this->getJson($url)->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.id', $second)
            ->assertJsonPath('1.is_primary', false);

        $this->putJson("{$url}/{$first}", ['contact_name' => 'Hari Rai', 'personal_email' => 'not-an-email'])->assertUnprocessable();
        $this->putJson("{$url}/{$first}", ['contact_name' => 'Hari K. Rai'])->assertOk()->assertJsonPath('contact_name', 'Hari K. Rai');
        $this->deleteJson("{$url}/{$first}")->assertOk();
        $this->getJson($url)->assertJsonCount(1);
    }

    public function test_records_are_scoped_to_their_employee(): void
    {
        $this->runHrMigrations();
        $this->actingAsHrAdmin();
        $sita = $this->makeEmployee('Sita', 'Rai');
        $ram = $this->makeEmployee('Ram', 'Thapa');

        $id = $this->postJson("/api/hr/employees/{$sita->id}/work-experiences", [
            'company_name' => 'Himal Insurance', 'post' => 'Surveyor', 'from_date' => '2020-01-01', 'to_date' => '2021-01-01',
        ])->assertCreated()->json('id');

        $this->putJson("/api/hr/employees/{$ram->id}/work-experiences/{$id}", ['company_name' => 'X', 'post' => 'Y'])->assertNotFound();
        $this->deleteJson("/api/hr/employees/{$ram->id}/work-experiences/{$id}")->assertNotFound();
        $this->getJson("/api/hr/employees/{$ram->id}/work-experiences")->assertOk()->assertJsonCount(0);
        $this->postJson("/api/hr/employees/{$sita->id}/work-experiences", [
            'company_name' => 'A', 'post' => 'B', 'from_date' => '2022-01-01', 'to_date' => '2021-01-01',
        ])->assertUnprocessable()->assertJsonValidationErrors('to_date');
    }

    public function test_qualifications_load_their_lookups(): void
    {
        $this->runHrMigrations();
        $this->actingAsHrAdmin();
        $employee = $this->makeEmployee('Sita', 'Rai');
        $bachelor = QualificationEducationLevel::create(['name' => 'Bachelor']);

        $this->postJson("/api/hr/employees/{$employee->id}/qualifications", [
            'institution_name' => 'Tribhuvan University', 'education_level_id' => $bachelor->id,
        ])->assertCreated()->assertJsonPath('education_level.name', 'Bachelor');

        $this->postJson("/api/hr/employees/{$employee->id}/qualifications", ['education_level_id' => 999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['institution_name', 'education_level_id']);
    }

    public function test_viewers_can_read_but_not_change_profile_records(): void
    {
        $this->runHrMigrations();
        $employee = $this->makeEmployee('Sita', 'Rai');
        $viewer = User::query()->forceCreate(['name' => 'V', 'email' => 'viewer@example.test', 'password' => 'x']);
        $viewer->givePermissionTo(Permission::findByName('view employees', 'sanctum'));
        Sanctum::actingAs($viewer, ['*'], 'sanctum');

        $this->getJson("/api/hr/employees/{$employee->id}/contacts")->assertOk();
        $this->postJson("/api/hr/employees/{$employee->id}/contacts", ['contact_name' => 'X'])->assertForbidden();
        $this->postJson("/api/hr/employees/{$employee->id}/photo", [])->assertForbidden();
    }

    public function test_social_profile_and_photo_are_saved(): void
    {
        $this->runHrMigrations();
        $this->actingAsHrAdmin();
        Storage::fake('public');
        // The minimal test users table has no photo column; survey's real one does.
        Schema::table('users', fn (Blueprint $table) => $table->string('profile_photo')->nullable());
        $employee = $this->makeEmployee('Sita', 'Rai');

        $this->putJson("/api/hr/employees/{$employee->id}", [
            'first_name' => 'Sita', 'last_name' => 'Rai', 'facebook_id' => 'sita.rai', 'whatsapp_id' => '9800000000',
        ])->assertOk()->assertJsonPath('facebook_id', 'sita.rai')->assertJsonPath('whatsapp_id', '9800000000');

        $this->postJson("/api/hr/employees/{$employee->id}/photo", ['photo' => 'nope'])->assertUnprocessable();
        $url = $this->postJson("/api/hr/employees/{$employee->id}/photo", ['photo' => UploadedFile::fake()->image('me.jpg')])
            ->assertOk()
            ->json('photo_url');
        $this->assertNotEmpty($url);
        $this->assertNotNull($employee->user->fresh()->profile_photo);
    }
}
