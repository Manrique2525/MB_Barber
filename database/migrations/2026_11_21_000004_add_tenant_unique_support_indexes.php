<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var list<string> */
    private array $tables = [
        'branches',
        'customers',
        'services',
        'barbers',
    ];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            $indexName = $this->indexName($tableName);

            if (! Schema::hasTable($tableName) || $this->indexExists($tableName, $indexName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($indexName): void {
                $table->unique(['tenant_id', 'id'], $indexName);
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            $indexName = $this->indexName($tableName);

            if (! Schema::hasTable($tableName) || ! $this->indexExists($tableName, $indexName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($indexName): void {
                $table->dropUnique($indexName);
            });
        }
    }

    private function indexName(string $table): string
    {
        return $table.'_tenant_id_id_unique';
    }

    private function indexExists(string $table, string $index): bool
    {
        $connection = Schema::getConnection();
        $database = $connection->getDatabaseName();

        return $connection->table('information_schema.statistics')
            ->where('table_schema', $database)
            ->where('table_name', $table)
            ->where('index_name', $index)
            ->exists();
    }
};
