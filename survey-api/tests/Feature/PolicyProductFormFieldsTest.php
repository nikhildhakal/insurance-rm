<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\PolicyController;
use App\Models\Product;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PolicyProductFormFieldsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'policy_form_fields_test',
            'database.connections.policy_form_fields_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('policy_form_fields_test');

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->nullable()->constrained('departments');
            $table->json('policy_form_fields')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function test_table_column_visible_if_is_persisted(): void
    {
        $departmentId = DB::table('departments')->insertGetId([
            'name' => 'Property Insurance',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $productId = DB::table('products')->insertGetId([
            'department_id' => $departmentId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $request = Request::create('/api/policy/product-form-fields', 'POST', [
            'product_id' => $productId,
            'fields' => [[
                'value' => 'insured_items',
                'label' => 'Insured Items',
                'control' => 'table',
                'columns' => [[
                    'value' => 'description',
                    'label' => 'Description',
                    'control' => 'input',
                ], [
                    'value' => 'limit',
                    'label' => 'Limit',
                    'control' => 'input',
                    'visibleIf' => [
                        'field' => 'include_limit',
                        'value' => 'Yes',
                    ],
                ]],
            ]],
        ]);

        app(PolicyController::class)->storeProductFormFields($request);

        $storedFields = Product::findOrFail($productId)->policy_form_fields;
        $this->assertSame(
            ['field' => 'include_limit', 'value' => 'Yes'],
            $storedFields[0]['columns'][1]['visibleIf'],
        );
    }

    public function test_table_item_list_is_persisted(): void
    {
        $productId = $this->createPropertyProduct();

        app(PolicyController::class)->storeProductFormFields(
            $this->itemListRequest($productId, 'sum_insured'),
        );

        $itemList = Product::findOrFail($productId)->policy_form_fields[0]['itemList'];
        $this->assertTrue($itemList['enabled']);
        $this->assertSame('Item Details', $itemList['label']);
        $this->assertSame(['item_name', 'quantity', 'amount'], array_column($itemList['columns'], 'value'));
        $this->assertSame('amount', $itemList['totalColumn']);
        $this->assertSame('sum_insured', $itemList['targetColumn']);
    }

    public function test_item_list_target_column_must_be_numeric_table_column(): void
    {
        $productId = $this->createPropertyProduct();

        $this->expectException(ValidationException::class);

        app(PolicyController::class)->storeProductFormFields(
            $this->itemListRequest($productId, 'description'),
        );
    }

    private function createPropertyProduct(): int
    {
        $departmentId = DB::table('departments')->insertGetId([
            'name' => 'Property Insurance',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('products')->insertGetId([
            'department_id' => $departmentId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function itemListRequest(int $productId, string $targetColumn): Request
    {
        return Request::create('/api/policy/product-form-fields', 'POST', [
            'product_id' => $productId,
            'fields' => [[
                'value' => 'insured_items',
                'label' => 'Insured Items',
                'control' => 'table',
                'columns' => [[
                    'value' => 'description',
                    'label' => 'Description',
                    'control' => 'input',
                    'type' => 'text',
                ], [
                    'value' => 'sum_insured',
                    'label' => 'Sum Insured',
                    'control' => 'input',
                    'type' => 'number',
                    'numeric' => true,
                ]],
                'itemList' => [
                    'enabled' => true,
                    'label' => 'Item Details',
                    'totalColumn' => 'amount',
                    'targetColumn' => $targetColumn,
                    'columns' => [
                        ['value' => 'item_name', 'label' => 'Item Name', 'control' => 'input', 'type' => 'text', 'numeric' => false],
                        ['value' => 'quantity', 'label' => 'Quantity', 'control' => 'input', 'type' => 'number', 'numeric' => true],
                        ['value' => 'amount', 'label' => 'Amount', 'control' => 'input', 'type' => 'number', 'numeric' => true],
                    ],
                ],
            ]],
        ]);
    }
}
