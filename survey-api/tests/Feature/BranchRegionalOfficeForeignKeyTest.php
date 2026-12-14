<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\RegionalOffice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchRegionalOfficeForeignKeyTest extends TestCase
{
    use RefreshDatabase;

    public function test_branch_belongs_to_a_regional_office(): void
    {
        $office = RegionalOffice::create(['name' => 'Test Regional Office']);
        $branch = Branch::create(['branch_name_english' => 'Test Branch', 'regional_office_id' => $office->id]);

        $this->assertTrue($branch->regionalOffice->is($office));
    }

    public function test_deleting_a_regional_office_clears_the_branch_reference(): void
    {
        $office = RegionalOffice::create(['name' => 'Test Regional Office']);
        $branch = Branch::create(['branch_name_english' => 'Test Branch', 'regional_office_id' => $office->id]);

        $office->delete();

        $this->assertNull($branch->fresh()->regional_office_id);
    }

    public function test_branch_cannot_reference_a_missing_regional_office(): void
    {
        $this->expectException(\Illuminate\Database\QueryException::class);

        Branch::create(['branch_name_english' => 'Test Branch', 'regional_office_id' => 999999]);
    }
}
