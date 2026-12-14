<?php

namespace Database\Seeders;

use App\Models\Account\AccountHeadMapping;
use App\Models\Account\AccountSubType;
use App\Models\Account\AccountType;
use App\Models\Account\ChartOfAccount;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Insurance ledger heads and the default voucher head mapping, from the accountants'
 * Premium / Collection Mapping and Premium (Underwriting) Account Head sheets.
 *
 * Codes: sub types A.10+ / B.10+ / C.10+ / D.10+ (after the existing A.1-D.3), heads
 * "{sub type}.{nn}". Per-class heads use a fixed class number, so a class keeps the
 * same nn in every group (Motor = 01, ... Health = 10).
 *
 * Safe to re-run: only adds what is missing. Renamed heads and mapping rows someone
 * already set are left alone.
 *
 *   php artisan db:seed --class=PolicyAccountingSeeder
 */
class PolicyAccountingSeeder extends Seeder
{
    /** Class number => [short name, department name]. */
    private const CLASSES = [
        '01' => ['Motor', 'Motor Insurance'],
        '02' => ['Property', 'Property Insurance'],
        '03' => ['Marine', 'Marine Insurance'],
        '04' => ['Engineering', 'Engineering Insurance'],
        '05' => ['Aviation', 'Aviation Insurance'],
        '06' => ['Agriculture', 'Agriculture And Livestock Insurance'],
        '07' => ['Micro', 'Micro Insurance Insurance'],
        '08' => ['Miscellaneous', 'Miscellaneous Insurance'],
        '09' => ['Liability', 'Liability Insurance'],
        '10' => ['Health', 'Health Insurance'],
    ];

    /** Sub type code => [account type slug, name]. */
    private const SUB_TYPES = [
        'A.10' => ['income', 'Premium Income'],
        'A.11' => ['income', 'RSD/MD/ST Premium Income'],
        'A.12' => ['income', 'Motor Add-on Premium Income'],
        'A.13' => ['income', 'Other Insurance Income'],
        'B.10' => ['expenses', 'Agency Commission'],
        'C.10' => ['assets', 'Premium Receivable'],
        'C.12' => ['assets', 'TDS Receivable'],
        'D.10' => ['liabilities', 'Duties & Taxes'],
        'D.11' => ['liabilities', 'TDS on Agency Commission'],
        'D.12' => ['liabilities', 'Agent Payable'],
        'D.13' => ['liabilities', 'Customer Deposits'],
        'D.14' => ['liabilities', 'Refund Premium Payable'],
    ];

    /** Sub types with one head per class; name pattern uses {class}. */
    private const PER_CLASS_HEADS = [
        'A.10' => '{class} Premium Income',
        'A.11' => '{class} RSD/MD/ST Premium Income',
        'B.10' => '{class} Agency Commission Expense',
        'D.11' => 'TDS on {class} Agency Commission',
    ];

    /** Single heads: code => [sub type, name]. */
    private const SINGLE_HEADS = [
        'A12.01' => ['A.12', 'Motor Third Party Premium Income'],
        'A12.02' => ['A.12', 'Motor PA Premium Income'],
        'A13.01' => ['A.13', 'Other Income'],
        'A13.02' => ['A.13', 'Miscellaneous Income'],
        'C10.01' => ['C.10', 'Premium Receivable (Party Control)'],
        'C12.01' => ['C.12', 'TDS on Premium'],
        'D10.01' => ['D.10', 'VAT Payable'],
        'D10.02' => ['D.10', 'Policy Stamp Payable'],
        'D12.01' => ['D.12', 'Agent Payable (Agent Control)'],
        'D13.01' => ['D.13', 'Customer Deposit'],
        'D14.01' => ['D.14', 'Refund Premium Payable'],
    ];

    /**
     * Default mapping: voucher type => component => head code for all classes,
     * or a per-class sub type ("per_class:A.10"), or ["01" => code] for named classes only.
     */
    private const MAPPINGS = [
        AccountHeadMapping::VOUCHER_PREMIUM => [
            'party_receivable' => 'C10.01',
            AccountHeadMapping::COMPONENT_PREMIUM => 'per_class:A.10',
            AccountHeadMapping::COMPONENT_THIRD_PARTY => ['01' => 'A12.01'],
            AccountHeadMapping::COMPONENT_RSD_MD_ST => 'per_class:A.11',
            AccountHeadMapping::COMPONENT_PA => ['01' => 'A12.02'],
            AccountHeadMapping::COMPONENT_OTHER_INCOME => 'A13.01',
            'vat' => 'D10.01',
            'stamp_duty' => 'D10.02',
            'agency_commission' => 'per_class:B.10',
            'tds_on_commission' => 'per_class:D.11',
            'agent_payable' => 'D12.01',
        ],
        AccountHeadMapping::VOUCHER_COLLECTION => [
            'tds_on_premium' => 'C12.01',
            'party_receivable' => 'C10.01',
            'client_deposit' => 'D13.01',
            'misc_income' => 'A13.02',
        ],
    ];

    private int $userId;

    /** @var array<string, int> head code => chart_of_accounts.id */
    private array $heads = [];

    /** @var array<string, int> class number => departments.id */
    private array $departments = [];

    private array $created = ['sub types' => 0, 'ledger heads' => 0, 'mappings' => 0];

    public function run(): void
    {
        $userId = User::query()->orderBy('id')->value('id');
        if (!$userId) {
            $this->command?->warn('No user found; ledger heads need a creator. Nothing seeded.');

            return;
        }
        $this->userId = $userId;

        DB::transaction(function () {
            $this->resolveDepartments();
            $subTypes = $this->seedSubTypes();
            $this->seedHeads($subTypes);
            $this->seedMappings();
        });

        $this->command?->info(sprintf(
            'Policy accounting: %d sub types, %d ledger heads, %d mapping rows added.',
            $this->created['sub types'],
            $this->created['ledger heads'],
            $this->created['mappings'],
        ));
    }

    private function resolveDepartments(): void
    {
        $byName = Department::query()->pluck('id', 'name')
            ->mapWithKeys(fn ($id, $name) => [Str::lower(trim($name)) => $id]);

        foreach (self::CLASSES as $number => [$short, $name]) {
            $id = $byName->get(Str::lower($name));
            if ($id) {
                $this->departments[$number] = $id;
            } else {
                $this->command?->warn("Class '{$name}' not found; its per-class mapping rows are skipped.");
            }
        }
    }

    /** @return array<string, int> sub type code => id */
    private function seedSubTypes(): array
    {
        $types = AccountType::query()->pluck('id', 'slug');
        $ids = [];

        foreach (self::SUB_TYPES as $code => [$typeSlug, $name]) {
            $typeId = $types->get($typeSlug) ?? AccountType::create([
                'name' => Str::headline($typeSlug),
                'slug' => $typeSlug,
                'status' => 1,
            ])->id;
            $types->put($typeSlug, $typeId);

            // Names are unique too: reuse a sub type someone already made with this name.
            $subType = AccountSubType::withTrashed()->where('code', $code)->first()
                ?? AccountSubType::withTrashed()->where('name', $name)->first()
                ?? AccountSubType::create([
                    'user_id' => $this->userId,
                    'account_type_id' => $typeId,
                    'code' => $code,
                    'name' => $name,
                ]);
            if ($subType->trashed()) {
                $subType->restore();
            }
            $this->created['sub types'] += $subType->wasRecentlyCreated ? 1 : 0;
            $ids[$code] = $subType->id;
        }

        return $ids;
    }

    private function seedHeads(array $subTypes): void
    {
        foreach (self::PER_CLASS_HEADS as $subTypeCode => $pattern) {
            foreach (self::CLASSES as $number => [$short]) {
                $this->seedHead(
                    str_replace('.', '', $subTypeCode) . '.' . $number,
                    $subTypes[$subTypeCode],
                    str_replace('{class}', $short, $pattern),
                );
            }
        }

        foreach (self::SINGLE_HEADS as $code => [$subTypeCode, $name]) {
            $this->seedHead($code, $subTypes[$subTypeCode], $name);
        }
    }

    private function seedHead(string $code, int $subTypeId, string $name): void
    {
        $head = ChartOfAccount::withTrashed()->where('code', $code)->first();
        if (!$head) {
            if (ChartOfAccount::withTrashed()->where('account_name', $name)->exists()) {
                $this->command?->warn("Ledger head name '{$name}' already used by another code; {$code} skipped.");

                return;
            }
            $head = ChartOfAccount::create([
                'user_id' => $this->userId,
                'account_sub_type_id' => $subTypeId,
                'code' => $code,
                'budget_code' => 'N/A',
                'account_name' => $name,
            ]);
            $this->created['ledger heads']++;
        } elseif ($head->trashed()) {
            $head->restore();
        }

        $this->heads[$code] = $head->id;
    }

    private function seedMappings(): void
    {
        foreach (self::MAPPINGS as $voucherType => $components) {
            $sortOrder = array_flip(array_keys(AccountHeadMapping::COMPONENTS[$voucherType]));

            foreach ($components as $component => $target) {
                if (is_array($target)) {
                    foreach ($target as $number => $code) {
                        $this->seedMapping($voucherType, $component, $this->departments[$number] ?? false, $code, $sortOrder[$component]);
                    }
                } elseif (str_starts_with($target, 'per_class:')) {
                    $prefix = str_replace('.', '', Str::after($target, 'per_class:'));
                    foreach (array_keys(self::CLASSES) as $number) {
                        $this->seedMapping($voucherType, $component, $this->departments[$number] ?? false, "{$prefix}.{$number}", $sortOrder[$component]);
                    }
                } else {
                    $this->seedMapping($voucherType, $component, null, $target, $sortOrder[$component]);
                }
            }
        }
    }

    /** @param int|null|false $departmentId null = all classes, false = class missing (skip) */
    private function seedMapping(string $voucherType, string $component, int|null|false $departmentId, string $code, int $sortOrder): void
    {
        $headId = $this->heads[$code] ?? null;
        if ($departmentId === false || !$headId) {
            return;
        }

        $exists = AccountHeadMapping::query()
            ->where('voucher_type', $voucherType)
            ->where('component', $component)
            ->when($departmentId, fn ($q) => $q->where('department_id', $departmentId), fn ($q) => $q->whereNull('department_id'))
            ->exists();
        if ($exists) {
            return;
        }

        $definition = AccountHeadMapping::componentDefinition($voucherType, $component);
        AccountHeadMapping::create([
            'voucher_type' => $voucherType,
            'component' => $component,
            'department_id' => $departmentId,
            'chart_of_account_id' => $headId,
            'side' => $definition['side'],
            'party_role' => $definition['party_role'],
            'sort_order' => $sortOrder,
            'is_active' => true,
            'updated_by' => $this->userId,
        ]);
        $this->created['mappings']++;
    }
}
