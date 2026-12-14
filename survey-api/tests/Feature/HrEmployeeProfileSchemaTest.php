<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\EmployeeContact;
use App\Models\QualificationEducationLevel;
use App\Models\QualificationLanguage;
use App\Models\QualificationSkill;
use App\Models\RelationType;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HrEmployeeProfileSchemaTest extends HrTestCase
{
    public function test_employee_profile_records_link_to_lookups(): void
    {
        $this->runHrMigrations();

        $nepal = Country::create(['name' => 'Nepal', 'code' => 'NP']);
        $employee = $this->makeEmployee('Sita', 'Rai', ['facebook_id' => 'sita.rai', 'linkedin_id' => 'sitarai']);

        $spouse = RelationType::create(['name' => 'Spouse']);
        $employee->contacts()->create(['relation_type_id' => $spouse->id, 'contact_name' => 'Hari Rai', 'is_dependent' => true]);
        $employee->contacts()->create(['relation_type_id' => $spouse->id, 'contact_name' => 'Gita Rai', 'is_primary' => true, 'country_id' => $nepal->id]);

        $employee->qualifications()->create([
            'education_level_id' => QualificationEducationLevel::create(['name' => 'Bachelor'])->id,
            'language_id' => QualificationLanguage::create(['name' => 'English'])->id,
            'skill_id' => QualificationSkill::create(['name' => 'Accounting'])->id,
            'institution_name' => 'Tribhuvan University',
            'from_date' => '2015-08-01',
            'to_date' => '2019-07-31',
        ]);

        $employee->workExperiences()->create([
            'company_name' => 'Himal Insurance',
            'post' => 'Surveyor',
            'from_date' => '2019-09-01',
            'to_date' => '2023-12-31',
        ]);

        $employee->refresh();
        $this->assertSame('sita.rai', $employee->facebook_id);
        $this->assertSame(['Gita Rai', 'Hari Rai'], $employee->contacts->pluck('contact_name')->all());
        $this->assertTrue($employee->contacts->last()->is_dependent);
        $this->assertSame('Nepal', $employee->contacts->first()->country->name);
        $qualification = $employee->qualifications->first();
        $this->assertSame(['Bachelor', 'English', 'Accounting'], [
            $qualification->educationLevel->name, $qualification->language->name, $qualification->skill->name,
        ]);
        $this->assertSame('Surveyor', $employee->workExperiences->first()->post);

        // Deleting the user removes the employee and every profile record.
        DB::table('users')->where('id', $employee->id)->delete();
        foreach (['employee_contacts', 'employee_qualifications', 'employee_work_experiences'] as $table) {
            $this->assertSame(0, DB::table($table)->count(), $table);
        }
    }

    public function test_lookup_in_use_cannot_be_deleted(): void
    {
        $this->runHrMigrations();

        $employee = $this->makeEmployee('Ram', 'Thapa');
        $relation = RelationType::create(['name' => 'Father']);
        EmployeeContact::create(['employee_id' => $employee->id, 'relation_type_id' => $relation->id, 'contact_name' => 'Bir Thapa']);

        $this->expectException(QueryException::class);
        $relation->delete();
    }

    public function test_profile_lookups_are_managed_in_hr_settings(): void
    {
        $this->runHrMigrations();
        $this->actingAsHrAdmin();

        foreach (['relation-types', 'education-levels', 'languages', 'skills'] as $resource) {
            $id = $this->postJson("/api/hr/settings/{$resource}", ['name' => 'Sample'])->assertCreated()->json('id');
            $this->postJson("/api/hr/settings/{$resource}", ['name' => 'Sample'])->assertUnprocessable();
            $this->putJson("/api/hr/settings/{$resource}/{$id}", ['name' => 'Renamed'])->assertOk()->assertJsonPath('name', 'Renamed');
            $this->getJson("/api/hr/settings/{$resource}")->assertOk()->assertJsonPath('0.name', 'Renamed');
        }

        $employee = $this->makeEmployee('Maya', 'Gurung');
        $skill = QualificationSkill::first();
        $employee->qualifications()->create(['institution_name' => 'KU', 'skill_id' => $skill->id]);

        $this->getJson('/api/hr/settings/skills')->assertJsonPath('0.qualifications_count', 1);
        $this->deleteJson("/api/hr/settings/skills/{$skill->id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Cannot delete: used by 1 qualification(s).');

        Country::create(['name' => 'Nepal', 'code' => 'NP']);
        $this->getJson('/api/hr/lookups')
            ->assertOk()
            ->assertJsonPath('relation_types.0.name', 'Renamed')
            ->assertJsonPath('education_levels.0.name', 'Renamed')
            ->assertJsonPath('languages.0.name', 'Renamed')
            ->assertJsonPath('skills.0.name', 'Renamed')
            ->assertJsonPath('countries.0.name', 'Nepal');

        $relation = RelationType::first();
        $this->deleteJson("/api/hr/settings/relation-types/{$relation->id}")->assertOk();
        $this->assertNull(RelationType::find($relation->id));
    }

    public function test_migration_rolls_back_cleanly(): void
    {
        $this->runHrMigrations();

        $this->migration('2026_11_28_000001_create_employee_profile_tables.php')->down();

        $this->assertFalse(Schema::hasTable('employee_contacts'));
        $this->assertFalse(Schema::hasTable('relation_types'));
        $this->assertFalse(Schema::hasColumn('employees', 'facebook_id'));
        $this->assertTrue(Schema::hasTable('employees'));
    }
}
