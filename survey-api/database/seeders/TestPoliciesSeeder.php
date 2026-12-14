<?php

namespace Database\Seeders;

use App\Http\Controllers\Api\PolicyController;
use App\Models\Branch;
use App\Models\Client;
use App\Models\FiscalYear;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Http\Request;

/**
 * TEST DATA ONLY: for each of the 5 test branches (see TestBranchesSeeder) creates draft policies
 * (PER_CLASS per enabled class, default 1) with an insured (client) attached, created by that branch's user
 * (Head Office policies are created by the super admin), dated inside the default fiscal year, never later than today. Goes through PolicyController::storePolicy so document numbers
 * are generated normally. No tax invoices, collections or approvals are created.
 *
 *   php artisan db:seed --class=TestPoliciesSeeder        (PER_CLASS=2 to change the count)
 */
class TestPoliciesSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command->error('Refusing to seed test policies in production.');
            return;
        }

        $fy = FiscalYear::where('is_default', true)->firstOrFail();
        $this->call(TestBranchesSeeder::class);
        $admin = User::whereIn('id', TestBranchesSeeder::superAdminIds())->orderBy('id')->firstOrFail();
        $clients = Client::orderBy('id')->pluck('id')->values();
        abort_if($clients->isEmpty(), 500, 'No clients exist to use as insured.');

        $perClass = (int) env('PER_CLASS', 1);
        $start = Carbon::parse($fy->start_date);
        // Never date a policy in the future: the policy list only shows records up to today.
        $end = Carbon::parse($fy->end_date)->min(now()->startOfDay());
        $span = max(1, $start->diffInDays($end));
        $controller = app(PolicyController::class);
        $n = 0;
        $skipped = [];

        $products = Product::with('department')->where('is_enabled', true)->orderBy('id')->get();
        foreach (Branch::whereIn('branch_code', array_column(TestBranchesSeeder::BRANCHES, 0))->orderBy('branch_code')->get() as $branch) {
          $user = $branch->branch_code === '101' ? $admin : (User::where('branch_id', $branch->id)->orderBy('id')->first() ?? $admin);
          foreach ($products as $product) {
            for ($i = 0; $i < $perClass; $i++, $n++) {
                $issue = $start->copy()->addDays(($n * 7) % $span);
                $request = Request::create('/api/policy/policies', 'POST', [
                    'department_id' => $product->department_id,
                    'product_id' => $product->id,
                    'branch_id' => $branch->id,
                    'fiscal_year_id' => $fy->id,
                    'client_id' => $clients[$n % $clients->count()],
                    'proposal_date' => $issue->toDateString(),
                    'issue_date_ad' => $issue->toDateString(),
                    'policy_period_from' => $issue->toDateString(),
                    'policy_period_to' => $issue->copy()->addYear()->subDay()->toDateString(),
                    'policy_data' => ['seeded_test_data' => true],
                ]);
                $request->setUserResolver(fn () => $user);

                try {
                    $id = $controller->storePolicy($request)->getData()->id;
                    // The policy list filters its date range on created_at, so back-date it to the issue date.
                    \DB::table('policies')->where('id', $id)->update(['created_at' => $issue, 'updated_at' => $issue]);
                } catch (\Throwable $e) {
                    $skipped[$branch->id . '-' . $product->id] = $branch->branch_code . ' ' . $product->product_name . ': ' . ($e instanceof \Illuminate\Validation\ValidationException
                        ? collect($e->errors())->flatten()->first() : $e->getMessage());
                    break;
                }
            }
          }
        }

        $this->command->info('Policies created: ' . \DB::table('policies')->count());
        foreach ($skipped as $s) $this->command->warn("Skipped $s");
    }
}
