<?php
// Read-only dump of the premium setup used by the premium tests.
$api = __DIR__.'/../../survey-api';
require $api.'/vendor/autoload.php';
(require $api.'/bootstrap/app.php')->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

// Fail loudly, and never leave an older dump for the tests to read.
@unlink(__DIR__.'/.settings.json');
set_exception_handler(function (Throwable $e) {
    fwrite(STDERR, 'Settings export failed: '.$e->getMessage().PHP_EOL);
    exit(1);
});

$data = [
    'departments' => DB::table('departments')->get(['id', 'name']),
    'products' => App\Models\Product::all()->map(fn ($p) => [
        'id' => $p->id, 'department_id' => (int) $p->department_id,
        'name' => $p->product_name, 'fields' => $p->policy_form_fields ?? [],
    ]),
    'rows' => App\Models\PolicyRateRule::orderBy('sort_order')
        ->orderByRaw("CASE WHEN row_type = 'group' THEN 0 ELSE 1 END")->orderBy('id')->get(),
    'formulas' => App\Models\PolicyFormulaRule::orderBy('sort_order')->get(),
    'settings' => DB::table('department_lookup_settings')->get(),
    // Same values the policy screen loads from /api/policy/fixed-lookups.
    'lookups' => app(App\Http\Controllers\Api\LookupController::class)->fixedValues(),
    'marine' => class_exists(App\Models\MarineRate::class) ? App\Models\MarineRate::all() : [],
];

file_put_contents(__DIR__.'/.settings.json', json_encode($data, JSON_THROW_ON_ERROR));
echo 'Dumped '.count($data['rows']).' rate rows, '.count($data['formulas']).' formulas'.PHP_EOL;
