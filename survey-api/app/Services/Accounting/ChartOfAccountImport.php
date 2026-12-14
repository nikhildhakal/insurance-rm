<?php

namespace App\Services\Accounting;

use App\Models\Account\AccountSubType;
use App\Models\Account\ChartOfAccount;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

/**
 * Chart of accounts import from CSV / XLSX, keyed on Code:
 *
 *  - a code that exists is updated, a new code is created, a code of a deleted head
 *    restores it; heads not in the file are left alone
 *  - the sub-type is found by its code
 *  - columns are matched by header name, in any order, so the page's export can be edited
 *    and imported back; other columns are ignored. Remarks is optional: without the column,
 *    remarks are kept
 *
 * Nothing is saved unless every row is valid.
 */
class ChartOfAccountImport
{
    public const MAX_ROWS = 5000;

    /** field => accepted headers (compared lower-case, without spaces, _ or -) */
    public const COLUMNS = [
        'code' => ['code', 'accountcode', 'ledgercode'],
        'account_name' => ['accountname', 'name', 'ledgername'],
        'sub_type_code' => ['ledgergroupcode', 'groupcode', 'subtypecode', 'accountsubtypecode'],
        'budget_code' => ['budgetcode'],
        'remarks' => ['remarks', 'remark'],
    ];

    public const REQUIRED = ['code', 'account_name', 'sub_type_code', 'budget_code'];

    /**
     * @return array{rows: list<array>, errors: list<array{row: ?int, messages: list<string>}>, valid: bool,
     *               summary: array{create: int, update: int, restore: int, unchanged: int}}
     */
    public function preview(UploadedFile $file): array
    {
        $table = $this->read($file);
        $map = $this->columnMap(array_shift($table) ?? []);

        $subTypes = AccountSubType::query()->get(['id', 'code', 'name'])
            ->keyBy(fn ($subType) => mb_strtolower(trim((string) $subType->code)));
        $existing = ChartOfAccount::withTrashed()->with('bankAccount')->get()
            ->keyBy(fn ($account) => mb_strtolower($account->code));
        $codeByName = $existing->mapWithKeys(fn ($account) => [mb_strtolower($account->account_name) => mb_strtolower($account->code)]);

        $rows = [];
        $errors = [];
        $seenCodes = [];
        $seenNames = [];

        foreach ($table as $i => $cells) {
            if (collect($cells)->every(fn ($v) => $v === null || trim((string) $v) === '')) {
                continue;
            }
            $rowNumber = $i + 2;
            $data = [];
            foreach ($map as $field => $index) {
                $value = trim((string) ($cells[$index] ?? ''));
                // Undo the export's formula guard ('=..., '-..., ...).
                $data[$field] = preg_match("/^'[=+\\-@]/", $value) ? substr($value, 1) : $value;
            }
            $messages = [];

            foreach (self::REQUIRED as $field) {
                if ($data[$field] === '') {
                    $messages[] = ucfirst(str_replace('_', ' ', $field)).' is required.';
                }
            }
            foreach (['code', 'account_name', 'budget_code'] as $field) {
                if (mb_strlen($data[$field]) > 255) {
                    $messages[] = ucfirst(str_replace('_', ' ', $field)).' must be at most 255 characters.';
                }
            }

            $codeKey = mb_strtolower($data['code']);
            $nameKey = mb_strtolower($data['account_name']);
            if ($data['code'] !== '' && isset($seenCodes[$codeKey])) {
                $messages[] = "Code {$data['code']} is repeated (row {$seenCodes[$codeKey]}).";
            }
            if ($data['account_name'] !== '' && isset($seenNames[$nameKey])) {
                $messages[] = "Account name '{$data['account_name']}' is repeated (row {$seenNames[$nameKey]}).";
            }
            $owner = $codeByName[$nameKey] ?? null;
            if ($data['account_name'] !== '' && $owner !== null && $owner !== $codeKey && !$this->renamedInFile($owner, $nameKey, $table, $map)) {
                $messages[] = "Account name '{$data['account_name']}' already belongs to code {$existing[$owner]->code}.";
            }

            $subType = $subTypes[mb_strtolower($data['sub_type_code'])] ?? null;
            if ($data['sub_type_code'] !== '' && !$subType) {
                $messages[] = "No ledger group with code {$data['sub_type_code']}.";
            }

            $account = $existing[$codeKey] ?? null;
            if ($account?->bankAccount && $subType && $subType->id !== $account->account_sub_type_id) {
                $messages[] = 'This ledger belongs to a bank account, so its ledger group cannot be changed here.';
            }

            $seenCodes[$codeKey] ??= $rowNumber;
            $seenNames[$nameKey] ??= $rowNumber;

            if ($messages) {
                $errors[] = ['row' => $rowNumber, 'messages' => $messages];
                continue;
            }

            $values = [
                'account_sub_type_id' => $subType->id,
                'code' => $data['code'],
                'budget_code' => $data['budget_code'],
                'account_name' => $data['account_name'],
            ];
            if (array_key_exists('remarks', $data)) {
                $values['remarks'] = $data['remarks'] === '' ? null : $data['remarks'];
            }

            $rows[] = [
                'row' => $rowNumber,
                'action' => $this->action($account, $values),
                'id' => $account?->id,
                'sub_type_name' => $subType->name,
                'values' => $values,
            ];
        }

        if (!$rows && !$errors) {
            $errors[] = ['row' => null, 'messages' => ['The file has no rows to import.']];
        }

        $summary = ['create' => 0, 'update' => 0, 'restore' => 0, 'unchanged' => 0];
        foreach ($rows as $row) {
            $summary[$row['action']]++;
        }

        return ['rows' => $rows, 'errors' => $errors, 'valid' => !$errors, 'summary' => $summary];
    }

    /**
     * Saves the rows when the whole file is valid.
     *
     * @return array{create: int, update: int, restore: int, unchanged: int}
     */
    public function import(UploadedFile $file, ?int $userId): array
    {
        $preview = $this->preview($file);
        if (!$preview['valid']) {
            throw ValidationException::withMessages([
                'file' => collect($preview['errors'])
                    ->map(fn ($error) => ($error['row'] ? "Row {$error['row']}: " : '').implode(' ', $error['messages']))
                    ->take(20)
                    ->all(),
            ]);
        }

        DB::transaction(function () use ($preview, $userId) {
            $rows = collect($preview['rows'])->reject(fn ($row) => $row['action'] === 'unchanged');

            // Renames can swap names between heads: park the names first so the unique
            // index on account_name doesn't trip half-way.
            $renamed = $rows->filter(fn ($row) => $row['id'])->pluck('id');
            if ($renamed->isNotEmpty()) {
                ChartOfAccount::withTrashed()->whereKey($renamed)->lockForUpdate()->get()
                    ->each(fn ($account) => $account->newQuery()->withTrashed()->whereKey($account->id)
                        ->update(['account_name' => '__import__'.$account->id]));
            }

            foreach ($rows as $row) {
                $values = $row['values'] + ['user_id' => $userId];
                if ($row['id']) {
                    $account = ChartOfAccount::withTrashed()->findOrFail($row['id']);
                    if ($account->trashed()) {
                        $account->restore();
                    }
                    $account->update($values);
                } else {
                    ChartOfAccount::create($values);
                }
            }
        });

        return $preview['summary'];
    }

    private function action(?ChartOfAccount $account, array $values): string
    {
        if (!$account) {
            return 'create';
        }
        if ($account->trashed()) {
            return 'restore';
        }
        foreach ($values as $field => $value) {
            if ((string) $account->{$field} !== (string) $value) {
                return 'update';
            }
        }

        return 'unchanged';
    }

    /** Whether the file gives the head that owns this name a different name (a swap). */
    private function renamedInFile(string $ownerCode, string $nameKey, array $table, array $map): bool
    {
        foreach ($table as $cells) {
            if (mb_strtolower(trim((string) ($cells[$map['code']] ?? ''))) === $ownerCode) {
                return mb_strtolower(trim((string) ($cells[$map['account_name']] ?? ''))) !== $nameKey;
            }
        }

        return false;
    }

    /** @return array<string, int> field => column index */
    private function columnMap(array $header): array
    {
        if (isset($header[0])) {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        }
        $normalized = array_map(fn ($h) => preg_replace('/[\s_\-]+/', '', mb_strtolower(trim((string) $h))), $header);

        $map = [];
        foreach (self::COLUMNS as $field => $names) {
            foreach ($normalized as $index => $name) {
                if (in_array($name, $names, true)) {
                    $map[$field] = $index;
                    break;
                }
            }
        }

        $missing = array_diff(self::REQUIRED, array_keys($map));
        if ($missing) {
            throw ValidationException::withMessages([
                'file' => 'Missing column(s): '.implode(', ', array_map(fn ($f) => $f === 'sub_type_code' ? 'Ledger Group Code' : ucwords(str_replace('_', ' ', $f)), $missing))
                    .'. Use the template, or the Excel/CSV export of this page.',
            ]);
        }

        return $map;
    }

    /** @return list<list<mixed>> */
    private function read(UploadedFile $file): array
    {
        try {
            if (strtolower($file->getClientOriginalExtension()) === 'xlsx') {
                $reader = new Xlsx;
                $reader->setReadDataOnly(true);
                $info = $reader->listWorksheetInfo($file->getRealPath());
                if (($info[0]['totalRows'] ?? 0) > self::MAX_ROWS + 1) {
                    throw ValidationException::withMessages(['file' => 'Import at most '.number_format(self::MAX_ROWS).' rows at a time.']);
                }
                $book = $reader->load($file->getRealPath());
                // Formula evaluation is deliberately disabled for uploaded workbooks.
                $rows = $book->getSheet(0)->toArray(null, false, false, false);
                $book->disconnectWorksheets();

                return $rows;
            }

            $rows = [];
            $handle = fopen($file->getRealPath(), 'rb');
            try {
                while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                    $rows[] = $row;
                    if (count($rows) > self::MAX_ROWS + 1) {
                        throw ValidationException::withMessages(['file' => 'Import at most '.number_format(self::MAX_ROWS).' rows at a time.']);
                    }
                }
            } finally {
                fclose($handle);
            }

            return $rows;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable) {
            throw ValidationException::withMessages(['file' => 'The file could not be read. Upload a CSV or XLSX file.']);
        }
    }
}
