<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemTestRun extends Model
{
    public const ACTIVE = ['queued', 'running'];

    protected $guarded = [];

    protected $casts = [
        'keep_records' => 'boolean',
        'results' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    /** Working folder of this run: live settings, calculated premiums and results. */
    public function directory(): string
    {
        return storage_path("app/system-tests/{$this->id}");
    }

    /** Results written so far; the test processes append one line per finished check. */
    public function liveResults(): array
    {
        $file = $this->directory() . '/results.jsonl';
        if (!in_array($this->status, self::ACTIVE, true) || !is_file($file)) {
            return $this->results ?? [];
        }

        return self::readResults($file);
    }

    public static function readResults(string $file): array
    {
        if (!is_file($file)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn ($line) => json_decode($line, true),
            file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
        )));
    }

    public static function summarize(array $results): array
    {
        $findings = collect($results)->flatMap(fn ($result) => $result['findings'] ?? []);
        $tagged = fn (string $pattern) => $findings->filter(fn ($line) => preg_match($pattern, $line))->unique()->count();
        $blanks = collect($results)->flatMap(fn ($result) => $result['blanks'] ?? [])->unique();

        return [
            'checks' => count($results),
            'passed' => collect($results)->where('passed', true)->count(),
            'failed' => collect($results)->where('passed', false)->count(),
            'errors' => $findings->count(),
            'calculation_errors' => $tagged('/^\[(formula|summary|config|endorsement)\]/'),
            'empty_fields' => $blanks->count(),
        ];
    }

    public static function markdown(array $results): string
    {
        $summary = self::summarize($results);
        $lines = ['# System test report', "{$summary['passed']} of {$summary['checks']} checks passed, {$summary['errors']} errors."];
        foreach (collect($results)->groupBy('suite') as $suite => $group) {
            $lines[] = '## ' . ($suite === 'premium' ? 'Premiums and schedules' : 'Customer, policy and endorsement workflow');
            foreach ($group as $result) {
                $lines[] = '### ' . ($result['passed'] ? 'PASS' : 'FAIL') . " {$result['name']}";
                foreach ($result['findings'] ?? [] as $finding) {
                    $lines[] = "- {$finding}";
                }
            }
        }

        $blanks = [];
        foreach ($results as $result) {
            foreach (array_unique($result['blanks'] ?? []) as $field) {
                $blanks[$field][] = $result['name'];
            }
        }
        if ($blanks) {
            $lines[] = '## Blank fields on the schedule (for review, not errors)';
            foreach ($blanks as $field => $names) {
                $lines[] = "### {$field}";
                foreach ($names as $name) {
                    $lines[] = "- {$name}";
                }
            }
        }

        return implode("\n", $lines);
    }
}
