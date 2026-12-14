<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\RunSystemTest;
use App\Models\Product;
use App\Models\SystemTestRun;
use App\Services\SystemTesting\MotorcycleSuite;
use Database\Seeders\MotorcycleScenarioSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Super admin only (see routes). */
class SystemTestingController extends Controller
{
    public function classes()
    {
        $this->ensureEnabled();

        return Product::query()->join('departments', 'departments.id', '=', 'products.department_id')
            ->orderBy('departments.name')->orderBy('products.product_name')
            ->get(['products.id', 'products.product_name', 'products.department_id', 'departments.name as department_name'])
            ->map(fn ($product) => [
                'id' => $product->id,
                'name' => $product->product_name,
                'department_id' => $product->department_id,
                'department_name' => $product->department_name,
                'has_tests' => MotorcycleSuite::supports($product),
            ]);
    }

    public function index(Request $request)
    {
        $this->ensureEnabled();
        $data = $request->validate(['product_id' => 'required|integer']);
        $this->expireStaleRuns();

        return SystemTestRun::where('product_id', $data['product_id'])->latest('id')->limit(10)->get()
            ->map(fn ($run) => $this->header($run) + ['summary' => SystemTestRun::summarize($run->liveResults())]);
    }

    public function show(SystemTestRun $run)
    {
        $this->ensureEnabled();
        $this->expireStaleRuns();
        $run->refresh();
        $results = $run->liveResults();
        // Only records that were kept, or created from this page, still exist and can be opened.
        $kept = array_filter($results, fn ($result) => $run->keep_records || !empty($result['created']));
        $policies = $this->policies(collect($kept)->pluck('policy_id')->filter()->all());
        $computed = $this->computed($run);
        $finished = !in_array($run->status, SystemTestRun::ACTIVE, true);

        return $this->header($run) + [
            'error' => $run->error,
            'summary' => SystemTestRun::summarize($results),
            'results' => array_map(fn ($result) => $result + [
                'policy' => $run->keep_records || !empty($result['created']) ? $policies->get($result['policy_id'] ?? 0) : null,
                'can_create' => $finished && MotorcycleScenarioSeeder::hasCase($computed, $result['name']),
            ], $results),
            'report' => SystemTestRun::markdown($results),
        ];
    }

    public function store(Request $request)
    {
        $this->ensureEnabled();
        $data = $request->validate(['product_id' => 'required|exists:products,id', 'keep_records' => 'required|boolean']);
        $product = Product::findOrFail($data['product_id']);
        abort_unless(MotorcycleSuite::supports($product), 422, 'No tests exist for this class yet.');

        $run = Cache::lock('system-testing-start', 10)->block(5, function () use ($request, $data, $product) {
            $this->expireStaleRuns();
            abort_if(SystemTestRun::whereIn('status', SystemTestRun::ACTIVE)->exists(), 409, 'A test run is already in progress.');

            return SystemTestRun::create([
                'department_id' => $product->department_id,
                'product_id' => $product->id,
                'user_id' => $request->user()->id,
                'keep_records' => $data['keep_records'],
                'status' => 'queued',
            ]);
        });
        RunSystemTest::dispatch($run->id);

        return response()->json($this->header($run), 201);
    }

    /** The worker sees the new status, kills the running tests and leaves this result as it is. */
    public function stop(SystemTestRun $run)
    {
        $this->ensureEnabled();
        SystemTestRun::whereKey($run->id)->whereIn('status', SystemTestRun::ACTIVE)->update([
            'status' => 'stopped', 'step' => null, 'results' => json_encode($run->liveResults()),
            'error' => 'Stopped by user.', 'finished_at' => now(),
        ]);

        return $this->header($run->refresh());
    }

    /** Creates the records of one case and keeps them, so the failing document can be opened. */
    public function createCase(Request $request, SystemTestRun $run)
    {
        $this->ensureEnabled();
        $name = $request->validate(['name' => 'required|string|max:200'])['name'];
        abort_if(in_array($run->status, SystemTestRun::ACTIVE, true), 409, 'Wait for the test run to finish.');
        abort_unless(MotorcycleScenarioSeeder::hasCase($this->computed($run), $name), 422, 'This check has no policy to create.');

        $seeder = new MotorcycleScenarioSeeder();
        $seeder->runDirectory = $run->directory();
        $seeder->userId = $request->user()->id;
        try {
            $policyId = DB::transaction(function () use ($seeder, $name) {
                $seeder->prepare();

                return $seeder->createCase($name);
            });
        } finally {
            // The seeder calls the policy controllers with its own requests.
            app()->instance('request', $request);
        }

        $run->update(['results' => array_map(
            fn ($result) => $result['name'] === $name ? array_merge($result, ['policy_id' => $policyId, 'created' => true]) : $result,
            $run->results ?? [],
        )]);

        return response()->json($this->policies([$policyId])->first(), 201);
    }

    private function policies(array $ids)
    {
        return DB::table('policies as p')->join('products as pr', 'pr.id', '=', 'p.product_id')
            ->whereIn('p.id', $ids)->whereNull('p.deleted_at')
            ->get(['p.id', 'p.client_id', 'p.document_no', 'pr.product_code'])->keyBy('id');
    }

    private function computed(SystemTestRun $run): array
    {
        $file = $run->directory() . '/computed.json';

        return is_file($file) ? json_decode(file_get_contents($file), true) : [];
    }

    private function ensureEnabled(): void
    {
        abort_unless(config('system_testing.enabled'), 404, 'System testing is switched off.');
    }

    /** A run whose worker died must not block new runs. */
    private function expireStaleRuns(): void
    {
        SystemTestRun::whereIn('status', SystemTestRun::ACTIVE)->where('updated_at', '<', now()->subMinutes(15))->update([
            'status' => 'error', 'error' => 'No response from the queue worker.', 'finished_at' => now(),
        ]);
    }

    private function header(SystemTestRun $run): array
    {
        return $run->only(['id', 'product_id', 'status', 'step', 'keep_records', 'created_at', 'started_at', 'finished_at'])
            + ['user' => DB::table('users')->where('id', $run->user_id)->value('name')];
    }
}
