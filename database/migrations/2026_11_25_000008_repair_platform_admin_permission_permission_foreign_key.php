<?php

use Illuminate\Database\Connection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLE = 'platform_admin_permission';

    private const COLUMN = 'permission';

    private const REFERENCED_TABLE = 'platform_permissions';

    private const REFERENCED_COLUMN = 'slug';

    private const FOREIGN_KEY = 'platform_admin_permission_permission_foreign';

    private const INDEX = 'platform_admin_permission_permission_index';

    public function up(): void
    {
        $connection = Schema::getConnection();
        $database = $this->database($connection);

        $foreignKeys = $this->foreignKeysOnColumn($connection, $database);
        $nameOwner = $this->foreignKeyNameOwner($connection, $database);

        if ($foreignKeys !== []) {
            if (count($foreignKeys) > 1) {
                throw new RuntimeException(
                    'La reparación 000008 se detiene: existen múltiples foreign keys sobre '
                    .self::TABLE.'.'.self::COLUMN.': '.implode(', ', array_column($foreignKeys, 'name')).'.'
                );
            }

            if ($this->foreignKeyIsCorrect($connection, $database, $foreignKeys[0])) {
                return;
            }

            throw new RuntimeException(
                'La reparación 000008 se detiene: la foreign key '.$foreignKeys[0]['name']
                .' sobre '.self::TABLE.'.'.self::COLUMN.' no cumple la definición esperada.'
            );
        }

        if ($nameOwner !== null) {
            throw new RuntimeException(
                'La reparación 000008 se detiene: el nombre '.self::FOREIGN_KEY
                .' ya está usado por una restricción en '.$nameOwner.' con otra definición.'
            );
        }

        $this->ensureIndex($connection, $database);

        Schema::table(self::TABLE, function (Blueprint $table): void {
            $table->foreign(self::COLUMN, self::FOREIGN_KEY)
                ->references(self::REFERENCED_COLUMN)
                ->on(self::REFERENCED_TABLE)
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void {}

    private function database(Connection $connection): string
    {
        if ($connection->getDriverName() !== 'mysql') {
            throw new RuntimeException('La reparación 000008 requiere una conexión MySQL.');
        }

        $database = $connection->getDatabaseName();

        if (! is_string($database) || $database === '') {
            throw new RuntimeException('La reparación 000008 requiere un database name explícito.');
        }

        return $database;
    }

    private function foreignKeysOnColumn(Connection $connection, string $database): array
    {
        return $connection->table('information_schema.key_column_usage as kcu')
            ->join('information_schema.table_constraints as tc', function (JoinClause $join): void {
                $join->on('tc.constraint_schema', '=', 'kcu.constraint_schema')
                    ->on('tc.table_schema', '=', 'kcu.table_schema')
                    ->on('tc.table_name', '=', 'kcu.table_name')
                    ->on('tc.constraint_name', '=', 'kcu.constraint_name')
                    ->where('tc.constraint_type', '=', 'FOREIGN KEY');
            })
            ->where('kcu.constraint_schema', $database)
            ->where('kcu.table_schema', $database)
            ->where('kcu.table_name', self::TABLE)
            ->where('kcu.column_name', self::COLUMN)
            ->whereNotNull('kcu.constraint_name')
            ->get([
                'kcu.constraint_name as name',
                'kcu.table_name as table',
                'kcu.referenced_table_schema as referenced_schema',
                'kcu.referenced_table_name as referenced_table',
                'kcu.referenced_column_name as referenced_column',
            ])
            ->map(fn (object $row): array => [
                'name' => (string) $row->name,
                'table' => (string) $row->table,
                'referenced_schema' => (string) $row->referenced_schema,
                'referenced_table' => (string) $row->referenced_table,
                'referenced_column' => (string) $row->referenced_column,
            ])
            ->all();
    }

    private function foreignKeyNameOwner(Connection $connection, string $database): ?string
    {
        $table = $connection->table('information_schema.table_constraints')
            ->where('constraint_schema', $database)
            ->where('constraint_name', self::FOREIGN_KEY)
            ->where('constraint_type', '=', 'FOREIGN KEY')
            ->value('table_name');

        return $table === null ? null : (string) $table;
    }

    private function foreignKeyIsCorrect(Connection $connection, string $database, array $foreignKey): bool
    {
        if ($foreignKey['referenced_schema'] !== $database
            || $foreignKey['referenced_table'] !== self::REFERENCED_TABLE
            || $foreignKey['referenced_column'] !== self::REFERENCED_COLUMN) {
            return false;
        }

        $rules = $connection->table('information_schema.referential_constraints')
            ->where('constraint_schema', $database)
            ->where('constraint_name', $foreignKey['name'])
            ->where('table_name', self::TABLE)
            ->where('referenced_table_name', self::REFERENCED_TABLE)
            ->get(['UPDATE_RULE as update_rule', 'DELETE_RULE as delete_rule']);

        if ($rules->count() !== 1) {
            return false;
        }

        $rule = $rules->first();

        return strtoupper((string) $rule->update_rule) === 'CASCADE'
            && strtoupper((string) $rule->delete_rule) === 'CASCADE';
    }

    private function ensureIndex(Connection $connection, string $database): void
    {
        $suitableIndexes = $connection->table('information_schema.statistics')
            ->where('table_schema', $database)
            ->where('table_name', self::TABLE)
            ->where('column_name', self::COLUMN)
            ->where('seq_in_index', 1)
            ->where('index_type', '=', 'BTREE')
            ->whereNull('sub_part')
            ->pluck('index_name')
            ->all();

        if ($suitableIndexes !== []) {
            return;
        }

        $namedIndexExists = $connection->table('information_schema.statistics')
            ->where('table_schema', $database)
            ->where('table_name', self::TABLE)
            ->where('index_name', self::INDEX)
            ->exists();

        if ($namedIndexExists) {
            throw new RuntimeException(
                'La reparación 000008 se detiene: el índice '.self::INDEX
                .' existe pero no cubre '.self::COLUMN.' como primera columna completa.'
            );
        }

        Schema::table(self::TABLE, function (Blueprint $table): void {
            $table->index(self::COLUMN, self::INDEX);
        });
    }
};
