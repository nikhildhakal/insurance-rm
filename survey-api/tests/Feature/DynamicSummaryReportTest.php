<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Claim;
use App\Models\Client;
use App\Models\DamageType;
use App\Models\VehicleParticular;
use App\Models\ClaimStatus;
use App\Models\LossAssessmentItem;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DynamicSummaryReportTest extends TestCase
{
    use DatabaseTransactions; // Safe transaction-based tests utilizing default PHPUnit DB config

    protected $admin;
    protected $surveyor;
    protected $client;

    protected function setUp(): void
    {
        parent::setUp();

        // Retrieve or create dependencies inside transaction
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->surveyor = User::factory()->create(['role' => 'surveyor']);
        
        $this->client = Client::create([
            'c_name' => 'Test Client Name',
            'c_phone' => '9800000000',
            'c_address' => 'Kathmandu',
            'email' => 'client@test.com',
            'created_by' => $this->admin->id
        ]);
    }

    public function test_dynamic_report_requires_authentication(): void
    {
        $response = $this->getJson('/api/reports/dynamic-summary');
        $response->assertStatus(401);
    }

    public function test_tenancy_role_scoping_on_list_and_export(): void
    {
        // 1. Create a claim created by Admin
        $adminClaim = Claim::create([
            'client_id' => $this->client->id,
            'claim_no' => 'CLM-ADMIN-99',
            'estimated_loss' => 45000.00,
            'created_by' => $this->admin->id
        ]);

        // 2. Create a claim created by Surveyor
        $surveyorClaim = Claim::create([
            'client_id' => $this->client->id,
            'claim_no' => 'CLM-SURV-11',
            'estimated_loss' => 30000.00,
            'created_by' => $this->surveyor->id
        ]);

        // 3. Admin can see both claims (filtering by prefix 'CLM-' to isolate test records)
        $this->actingAs($this->admin);
        $response = $this->getJson('/api/reports/dynamic-summary?claim_no=CLM-');
        $response->assertStatus(200);
        $claimsList = collect($response->json('data'));
        $this->assertTrue($claimsList->contains('id', $adminClaim->id));
        $this->assertTrue($claimsList->contains('id', $surveyorClaim->id));

        // 4. Surveyor can only see their own claim, not the admin's claim
        $this->actingAs($this->surveyor);
        $response2 = $this->getJson('/api/reports/dynamic-summary?claim_no=CLM-');
        $response2->assertStatus(200);
        $surveyorClaimsList = collect($response2->json('data'));
        $this->assertFalse($surveyorClaimsList->contains('id', $adminClaim->id));
        $this->assertTrue($surveyorClaimsList->contains('id', $surveyorClaim->id));

        // 5. Test export path scoping matches exactly
        $responseExport = $this->getJson('/api/reports/dynamic-summary?per_page=all&claim_no=CLM-');
        $responseExport->assertStatus(200);
        $exportClaimsList = collect($responseExport->json('data'));
        $this->assertFalse($exportClaimsList->contains('id', $adminClaim->id));
        $this->assertTrue($exportClaimsList->contains('id', $surveyorClaim->id));
    }

    public function test_invalid_date_filters_validation_returns_422(): void
    {
        $this->actingAs($this->admin);

        // Malformed dates
        $response = $this->getJson('/api/reports/dynamic-summary?from_date=not-a-date');
        $response->assertStatus(422);

        // to_date before from_date
        $response2 = $this->getJson('/api/reports/dynamic-summary?from_date=2026-07-03&to_date=2026-07-02');
        $response2->assertStatus(422);
    }

    public function test_falsy_values_zero_cylinders_and_mfg_year_regression(): void
    {
        $this->actingAs($this->admin);

        // Create claim with vehicle having 0 cylinders
        $claim = Claim::create([
            'client_id' => $this->client->id,
            'claim_no' => 'CLM-CYL-0',
            'estimated_loss' => 20000.00,
            'created_by' => $this->admin->id
        ]);
        VehicleParticular::create([
            'claim_id' => $claim->id,
            'type' => 'OD',
            'no_of_cylinders' => 0,
            'manufactured_year' => 2020
        ]);

        // Filter by no_of_cylinders = 0 (filtering by prefix 'CLM-CYL-' to isolate test records)
        $response = $this->getJson('/api/reports/dynamic-summary?no_of_cylinders=0&claim_no=CLM-CYL-');
        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('CLM-CYL-0', $response->json('data.0.claim_no'));
    }

    public function test_filter_narrowing_by_damage_type_and_claimed_range(): void
    {
        $this->actingAs($this->admin);

        $dtOd = DamageType::firstOrCreate(['name' => 'od'], ['display_name' => 'Own Damage']);
        $dtTp = DamageType::firstOrCreate(['name' => 'tp'], ['display_name' => 'Third Party']);

        // Claim 1: OD, 60k estimated loss
        $claim1 = Claim::create([
            'client_id' => $this->client->id,
            'claim_no' => 'CLM-OD-60K',
            'estimated_loss' => 60000.00,
            'damage_id' => $dtOd->id,
            'created_by' => $this->admin->id
        ]);

        // Claim 2: TP, 20k estimated loss
        $claim2 = Claim::create([
            'client_id' => $this->client->id,
            'claim_no' => 'CLM-TP-20K',
            'estimated_loss' => 20000.00,
            'damage_id' => $dtTp->id,
            'created_by' => $this->admin->id
        ]);

        // Filter by damage_type = od (filtering by prefix 'CLM-' to isolate test records)
        $resOd = $this->getJson('/api/reports/dynamic-summary?damage_type=od&claim_no=CLM-');
        $resOd->assertStatus(200);
        $this->assertTrue(collect($resOd->json('data'))->contains('claim_no', 'CLM-OD-60K'));
        $this->assertFalse(collect($resOd->json('data'))->contains('claim_no', 'CLM-TP-20K'));

        // Filter by claimed amount range 10k to 30k (filtering by prefix 'CLM-' to isolate test records)
        $resRange = $this->getJson('/api/reports/dynamic-summary?claimed_amount_min=10000&claimed_amount_max=30000&claim_no=CLM-');
        $resRange->assertStatus(200);
        $this->assertFalse(collect($resRange->json('data'))->contains('claim_no', 'CLM-OD-60K'));
        $this->assertTrue(collect($resRange->json('data'))->contains('claim_no', 'CLM-TP-20K'));
    }

    public function test_summary_totals_across_paginated_pages(): void
    {
        $this->actingAs($this->admin);

        // Create 3 claims with total estimated loss = 150k
        for ($i = 1; $i <= 3; $i++) {
            Claim::create([
                'client_id' => $this->client->id,
                'claim_no' => "CLM-PAGE-$i",
                'estimated_loss' => 50000.00,
                'created_by' => $this->admin->id
            ]);
        }

        // Fetch page 1 with per_page = 2 (filtering by prefix 'CLM-PAGE-' to isolate test records)
        $response = $this->getJson('/api/reports/dynamic-summary?per_page=2&page=1&claim_no=CLM-PAGE-');
        $response->assertStatus(200);

        // data list contains 2 records, but summary and count reflect all 3 records (150,000.00 NPR)
        $this->assertCount(2, $response->json('data'));
        $this->assertEquals(3, $response->json('count'));
        $this->assertEquals(3, $response->json('summary.total_claims'));
        $this->assertEquals(150000.00, $response->json('summary.total_claimed'));
    }

    public function test_filter_narrowing_by_vehicle_no_like_match(): void
    {
        $this->actingAs($this->admin);

        // Claim with vehicle number 'BA 1 KHA 1234'
        $claim1 = Claim::create([
            'client_id' => $this->client->id,
            'claim_no' => 'CLM-VEH-1',
            'estimated_loss' => 10000,
            'created_by' => $this->admin->id
        ]);
        \App\Models\VehicleParticular::create([
            'claim_id' => $claim1->id,
            'type' => 'OD',
            'vehicle_number' => 'BA 1 KHA 1234'
        ]);

        // Claim with vehicle number 'LU 2 CHA 5678'
        $claim2 = Claim::create([
            'client_id' => $this->client->id,
            'claim_no' => 'CLM-VEH-2',
            'estimated_loss' => 10000,
            'created_by' => $this->admin->id
        ]);
        \App\Models\VehicleParticular::create([
            'claim_id' => $claim2->id,
            'type' => 'OD',
            'vehicle_number' => 'LU 2 CHA 5678'
        ]);

        // Search for 'KHA 12' - should only return claim1
        $response = $this->getJson('/api/reports/dynamic-summary?vehicle_no=KHA 12&claim_no=CLM-VEH-');
        $response->assertStatus(200);
        $data = collect($response->json('data'));
        $this->assertTrue($data->contains('claim_no', 'CLM-VEH-1'));
        $this->assertFalse($data->contains('claim_no', 'CLM-VEH-2'));
    }

    public function test_export_hard_cap_returns_422(): void
    {
        $this->actingAs($this->admin);

        // Set export limit to 1
        config(['reports.export_limit' => 1]);

        // Create 2 claims
        for ($i = 0; $i < 2; $i++) {
            Claim::create([
                'client_id' => $this->client->id,
                'claim_no' => 'CLM-CAP-' . $i,
                'estimated_loss' => 10000,
                'created_by' => $this->admin->id
            ]);
        }

        // Attempt to export all
        $response = $this->getJson('/api/reports/dynamic-summary?per_page=all&claim_no=CLM-CAP-');
        
        $response->assertStatus(422);
        $response->assertJson([
            'message' => 'Export limit exceeded. Please narrow your filters to return 1 or fewer records.'
        ]);
    }

    public function test_invalid_per_page_returns_422(): void
    {
        $this->actingAs($this->admin);

        // 'banana' is invalid
        $response = $this->getJson('/api/reports/dynamic-summary?per_page=banana');
        $response->assertStatus(422);
        $response->assertJsonValidationErrors('per_page');
        
        // '-5' is invalid
        $response2 = $this->getJson('/api/reports/dynamic-summary?per_page=-5');
        $response2->assertStatus(422);
        $response2->assertJsonValidationErrors('per_page');
    }
}
