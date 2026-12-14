<?php

namespace App\Services\Accounting;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

class BankStatementImport
{
    public const HEADERS = ['transaction_date', 'reference', 'description', 'amount', 'running_balance'];

    public function parse(UploadedFile $file, array $period): array
    {
        try {
            return $this->parseFile($file, $period);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['file' => 'The statement file could not be read. Upload a valid CSV or XLSX template.']);
        }
    }

    private function parseFile(UploadedFile $file, array $period): array
    {
        $rows = [];
        if (strtolower($file->getClientOriginalExtension()) === 'xlsx') {
            $reader = new Xlsx;
            $reader->setReadDataOnly(true);
            $info = $reader->listWorksheetInfo($file->getRealPath());
            if (count($info) !== 1 || $info[0]['totalRows'] > 10001 || $info[0]['totalColumns'] > 5) {
                throw ValidationException::withMessages(['file' => 'Use one worksheet, the five template columns, and at most 10,000 lines.']);
            }
            $book = $reader->load($file->getRealPath());
            // Formula evaluation is deliberately disabled for uploaded workbooks.
            $rows = $book->getActiveSheet()->toArray(null, false, false, false);
            $book->disconnectWorksheets();
        } else {
            $handle = fopen($file->getRealPath(), 'rb');
            try {
                while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                    $rows[] = $row;
                    if (count($rows) > 10001) {
                        throw ValidationException::withMessages(['file' => 'A statement can contain at most 10,000 lines.']);
                    }
                }
            } finally {
                fclose($handle);
            }
        }
        $header = array_map(fn ($v) => trim((string) $v), array_shift($rows) ?? []);
        if (isset($header[0])) {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        }
        if ($header !== self::HEADERS) {
            throw ValidationException::withMessages(['file' => 'Use the provided template columns in the original order. Dates must be text in YYYY-MM-DD format.']);
        }
        $normalized = [];
        $errors = [];
        $running = Money::value($period['opening_balance']);
        foreach ($rows as $i => $row) {
            if (collect($row)->every(fn ($v) => $v === null || trim((string) $v) === '')) {
                continue;
            }
            $rowNumber = $i + 2;
            if (count($row) !== 5) {
                $errors[] = ['row' => $rowNumber, 'messages' => ['Expected exactly five columns.']];

                continue;
            }
            $data = array_combine(self::HEADERS, array_map(fn ($v) => trim((string) $v), $row));
            $validator = Validator::make($data, self::rules($period));
            if ($validator->fails()) {
                $errors[] = ['row' => $rowNumber, 'messages' => $validator->errors()->all()];

                continue;
            }
            try {
                $amount = Money::value($data['amount']);
                if ($amount->isZero()) {
                    throw ValidationException::withMessages(['amount' => 'Amount must be non-zero.']);
                }
                $running = $running->plus($amount);
                if ($data['running_balance'] !== '' && ! Money::equal($running, Money::value($data['running_balance']))) {
                    throw ValidationException::withMessages(['running_balance' => 'Running balance does not agree with the preceding rows.']);
                }
                $normalized[] = array_merge($data, [
                    'amount' => (string) $amount, 'reference' => $data['reference'] ?: null,
                    'running_balance' => $data['running_balance'] === '' ? null : (string) Money::value($data['running_balance']),
                    'source_type' => 'import', 'source_row_number' => $rowNumber,
                ]);
            } catch (ValidationException $e) {
                $errors[] = ['row' => $rowNumber, 'messages' => collect($e->errors())->flatten()->all()];
            }
        }
        if (! Money::equal($running, $period['closing_balance'])) {
            $errors[] = ['row' => null, 'messages' => ['Opening balance plus statement amounts must equal the closing balance.']];
        }

        return ['lines' => $normalized, 'errors' => $errors, 'valid' => count($errors) === 0, 'file_hash' => hash_file('sha256', $file->getRealPath())];
    }

    public static function rules(array $period): array
    {
        return [
            'transaction_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$period['period_start'], 'before_or_equal:'.$period['period_end']],
            'reference' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'amount' => ['required', 'regex:/^-?\d{1,16}(?:\.\d{1,2})?$/D', 'not_in:0,0.0,0.00,-0,-0.0,-0.00'],
            'running_balance' => ['nullable', 'regex:/^-?\d{1,16}(?:\.\d{1,2})?$/D'],
        ];
    }
}
