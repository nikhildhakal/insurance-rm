<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Console\Migrations\FreshCommand as BaseFreshCommand;

class FreshCommand extends BaseFreshCommand
{
    protected $description = 'Drop all tables except legacy backups and re-run all migrations';

    protected array $keepTables = [
        'workshops_backup',
        'company_data_backup',
    ];

    public function handle()
    {
        if ($this->isProhibited() || ! $this->confirmToProceed()) {
            return Command::FAILURE;
        }

        $database = $this->input->getOption('database');

        $this->dropAllTablesExcept($database);

        $this->newLine();

        $this->call('migrate', array_filter([
            '--database' => $database,
            '--path' => $this->input->getOption('path'),
            '--realpath' => $this->input->getOption('realpath'),
            '--schema-path' => $this->input->getOption('schema-path'),
            '--force' => true,
            '--step' => $this->option('step'),
        ]));

        if ($this->laravel->bound(Dispatcher::class)) {
            $this->laravel[Dispatcher::class]->dispatch(new \Illuminate\Database\Events\DatabaseRefreshed($database, $this->needsSeeding()));
        }

        if ($this->needsSeeding()) {
            $this->runSeeder($database);
        }

        return 0;
    }

    private function dropAllTablesExcept(?string $database): void
    {
        $conn = $this->laravel['db']->connection($database);
        $schema = $conn->getSchemaBuilder();

        $this->newLine();
        $this->components->task('Dropping app tables', function () use ($schema) {
            $schema->disableForeignKeyConstraints();

            foreach ($schema->getTableListing(null, false) as $table) {
                if (in_array($table, $this->keepTables, true)) {
                    continue;
                }

                $schema->dropIfExists($table);
            }

            $schema->enableForeignKeyConstraints();

            return true;
        });
    }
}
