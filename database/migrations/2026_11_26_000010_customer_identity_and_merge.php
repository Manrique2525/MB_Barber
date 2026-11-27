<?php

use Illuminate\Database\Connection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLE = 'customers';

    private const LEGACY_MEMBERSHIP_FK = 'customers_tenant_id_user_id_membership_foreign';

    private const USER_FK = 'customers_user_id_foreign';

    private const USER_SUPPORT_INDEX = 'customers_user_id_support_index';

    private const TENANT_USER_INDEX = 'customers_tenant_id_user_id_unique';

    private const MERGED_COLUMN = 'merged_into_customer_id';

    private const TENANT_ID_INDEX = 'customers_tenant_id_id_unique';

    private const MERGE_INDEX = 'customers_merge_index';

    private const MERGE_FK = 'customers_merge_tenant_fk';

    private const COLUMN_NAME_ALIAS = 'introspected_column_name';

    private const COLUMN_TYPE_ALIAS = 'introspected_column_type';

    private const IS_NULLABLE_ALIAS = 'introspected_is_nullable';

    private const NON_UNIQUE_ALIAS = 'introspected_non_unique';

    private const INDEX_TYPE_ALIAS = 'introspected_index_type';

    private const SUB_PART_ALIAS = 'introspected_sub_part';

    private const REFERENCED_TABLE_ALIAS = 'introspected_referenced_table';

    private const REFERENCED_COLUMN_ALIAS = 'introspected_referenced_column';

    private const UPDATE_RULE_ALIAS = 'introspected_update_rule';

    private const DELETE_RULE_ALIAS = 'introspected_delete_rule';

    public function up(): void
    {
        $connection = $this->connection();
        $database = $this->database($connection);

        $this->ensureMergedColumn($connection, $database);
        $this->ensureUniqueIndex($connection, $database);
        $this->ensureMergeIndex($connection, $database);
        $this->ensureMergeForeignKey($connection, $database);
        $this->replaceUserForeignKey($connection, $database);
    }

    public function down(): void
    {
        $connection = $this->connection();
        $database = $this->database($connection);

        $this->restoreMembershipForeignKey($connection, $database);
    }

    private function connection(): Connection
    {
        $connection = Schema::getConnection();

        if (! $connection instanceof Connection) {
            $this->fail('La migración requiere una conexión Illuminate Database.');
        }

        return $connection;
    }

    private function database(Connection $connection): string
    {
        if ($connection->getDriverName() !== 'mysql') {
            $this->fail('La migración requiere una conexión MySQL.');
        }

        $database = $connection->getDatabaseName();

        if (! is_string($database) || $database === '') {
            $this->fail('La migración requiere un database name explícito.');
        }

        return $database;
    }

    private function ensureMergedColumn(Connection $connection, string $database): void
    {
        $column = $this->columnRow($connection, $database, self::MERGED_COLUMN);

        if ($column !== [] && ! $this->columnMatches($column, 'bigint unsigned', 'YES')) {
            $this->fail('La columna '.self::MERGED_COLUMN.' existe con una definición incompatible: '.$this->json($column).'.');
        }

        if ($column !== []) {
            return;
        }

        Schema::table(self::TABLE, function (Blueprint $table): void {
            $table->unsignedBigInteger(self::MERGED_COLUMN)->nullable()->after('user_id');
        });
    }

    private function ensureUniqueIndex(Connection $connection, string $database): void
    {
        $index = $this->indexRow($connection, $database, self::TENANT_ID_INDEX);

        if ($index !== [] && ! $this->indexMatches($index, ['tenant_id', 'id'], true)) {
            $this->fail('El índice '.self::TENANT_ID_INDEX.' existe con una definición incompatible: '.$this->json($index).'.');
        }

        if ($index !== []) {
            return;
        }

        Schema::table(self::TABLE, function (Blueprint $table): void {
            $table->unique(['tenant_id', 'id'], self::TENANT_ID_INDEX);
        });
    }

    private function ensureMergeIndex(Connection $connection, string $database): void
    {
        $index = $this->indexRow($connection, $database, self::MERGE_INDEX);

        if ($index !== [] && ! $this->indexMatches($index, ['tenant_id', self::MERGED_COLUMN], false)) {
            $this->fail('El índice '.self::MERGE_INDEX.' existe con una definición incompatible: '.$this->json($index).'.');
        }

        if ($index !== []) {
            return;
        }

        Schema::table(self::TABLE, function (Blueprint $table): void {
            $table->index(['tenant_id', self::MERGED_COLUMN], self::MERGE_INDEX);
        });
    }

    private function ensureMergeForeignKey(Connection $connection, string $database): void
    {
        $foreignKey = $this->foreignKeyRow($connection, $database, self::MERGE_FK);

        if ($foreignKey !== []) {
            if (! $this->foreignKeyMatches(
                $foreignKey,
                ['tenant_id', self::MERGED_COLUMN],
                self::TABLE,
                ['tenant_id', 'id'],
                ['CASCADE'],
                ['RESTRICT'],
            )) {
                $this->fail('La foreign key '.self::MERGE_FK.' existe con una definición incompatible: '.$this->json($foreignKey).'.');
            }

            return;
        }

        $owner = $this->foreignKeyNameOwner($connection, $database, self::MERGE_FK);

        if ($owner !== null) {
            $this->fail('El nombre '.self::MERGE_FK.' ya pertenece a otra restricción en '.$owner.'.');
        }

        Schema::table(self::TABLE, function (Blueprint $table): void {
            $table->foreign(['tenant_id', self::MERGED_COLUMN], self::MERGE_FK)
                ->references(['tenant_id', 'id'])
                ->on(self::TABLE)
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });
    }

    private function replaceUserForeignKey(Connection $connection, string $database): void
    {
        $legacy = $this->foreignKeyRow($connection, $database, self::LEGACY_MEMBERSHIP_FK);

        if ($legacy !== []) {
            if (! $this->foreignKeyMatches(
                $legacy,
                ['tenant_id', 'user_id'],
                'tenant_memberships',
                ['tenant_id', 'user_id'],
                ['CASCADE'],
                ['RESTRICT'],
            )) {
                $this->fail('La foreign key '.self::LEGACY_MEMBERSHIP_FK.' existe con una definición incompatible: '.$this->json($legacy).'.');
            }

            Schema::table(self::TABLE, function (Blueprint $table): void {
                $table->dropForeign(self::LEGACY_MEMBERSHIP_FK);
            });
        } else {
            $legacyOwner = $this->foreignKeyNameOwner($connection, $database, self::LEGACY_MEMBERSHIP_FK);

            if ($legacyOwner !== null) {
                $this->fail('El nombre '.self::LEGACY_MEMBERSHIP_FK.' ya pertenece a otra restricción en '.$legacyOwner.'.');
            }
        }

        $userForeignKey = $this->foreignKeyRow($connection, $database, self::USER_FK);

        if ($userForeignKey !== []) {
            if (! $this->foreignKeyMatches(
                $userForeignKey,
                ['user_id'],
                'users',
                ['id'],
                ['NO ACTION', 'RESTRICT'],
                ['SET NULL'],
            )) {
                $this->fail('La foreign key '.self::USER_FK.' existe con una definición incompatible: '.$this->json($userForeignKey).'.');
            }

            return;
        }

        $owner = $this->foreignKeyNameOwner($connection, $database, self::USER_FK);

        if ($owner !== null) {
            $this->fail('El nombre '.self::USER_FK.' ya pertenece a otra restricción en '.$owner.'.');
        }

        $this->ensureIndexOnColumn($connection, $database, 'user_id', self::USER_SUPPORT_INDEX);

        Schema::table(self::TABLE, function (Blueprint $table): void {
            $table->foreign('user_id', self::USER_FK)
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    private function restoreMembershipForeignKey(Connection $connection, string $database): void
    {
        $foreignKey = $this->foreignKeyRow($connection, $database, self::LEGACY_MEMBERSHIP_FK);

        if ($foreignKey !== []) {
            if (! $this->foreignKeyMatches(
                $foreignKey,
                ['tenant_id', 'user_id'],
                'tenant_memberships',
                ['tenant_id', 'user_id'],
                ['CASCADE'],
                ['RESTRICT'],
            )) {
                $this->fail('La foreign key '.self::LEGACY_MEMBERSHIP_FK.' existe con una definición incompatible: '.$this->json($foreignKey).'.');
            }

            return;
        }

        $owner = $this->foreignKeyNameOwner($connection, $database, self::LEGACY_MEMBERSHIP_FK);

        if ($owner !== null) {
            $this->fail('El nombre '.self::LEGACY_MEMBERSHIP_FK.' ya pertenece a otra restricción en '.$owner.'.');
        }

        $index = $this->indexRow($connection, $database, self::TENANT_USER_INDEX);

        if (! $this->indexMatches($index, ['tenant_id', 'user_id'], true)) {
            $this->fail('Falta el índice '.self::TENANT_USER_INDEX.' con la definición requerida para restaurar la foreign key '.self::LEGACY_MEMBERSHIP_FK.'.');
        }

        Schema::table(self::TABLE, function (Blueprint $table): void {
            $table->foreign(['tenant_id', 'user_id'], self::LEGACY_MEMBERSHIP_FK)
                ->references(['tenant_id', 'user_id'])
                ->on('tenant_memberships')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });
    }

    private function ensureIndexOnColumn(Connection $connection, string $database, string $column, string $indexName): void
    {
        $exists = $connection->table('information_schema.statistics')
            ->where('table_schema', $database)
            ->where('table_name', self::TABLE)
            ->where('column_name', $column)
            ->where('seq_in_index', 1)
            ->where('index_type', '=', 'BTREE')
            ->whereNull('sub_part')
            ->exists();

        if ($exists) {
            return;
        }

        if ($this->indexRow($connection, $database, $indexName) !== []) {
            $this->fail('El índice '.$indexName.' existe pero no cubre '.$column.' como primera columna completa.');
        }

        Schema::table(self::TABLE, function (Blueprint $table) use ($column, $indexName): void {
            $table->index($column, $indexName);
        });
    }

    private function columnRow(Connection $connection, string $database, string $column): array
    {
        $row = $connection->table('information_schema.columns')
            ->where('table_schema', $database)
            ->where('table_name', self::TABLE)
            ->where('column_name', $column)
            ->first([
                'column_name as '.self::COLUMN_NAME_ALIAS,
                'column_type as '.self::COLUMN_TYPE_ALIAS,
                'is_nullable as '.self::IS_NULLABLE_ALIAS,
            ]);

        if ($row === null) {
            return [];
        }

        return [
            'name' => (string) $row->{self::COLUMN_NAME_ALIAS},
            'type' => strtolower((string) $row->{self::COLUMN_TYPE_ALIAS}),
            'nullable' => strtoupper((string) $row->{self::IS_NULLABLE_ALIAS}),
        ];
    }

    private function columnMatches(array $column, string $type, string $nullable): bool
    {
        return ($column['type'] ?? null) === $type && ($column['nullable'] ?? null) === $nullable;
    }

    private function indexRow(Connection $connection, string $database, string $name): array
    {
        $rows = $connection->table('information_schema.statistics')
            ->where('table_schema', $database)
            ->where('table_name', self::TABLE)
            ->where('index_name', $name)
            ->orderBy('seq_in_index')
            ->get([
                'column_name as '.self::COLUMN_NAME_ALIAS,
                'non_unique as '.self::NON_UNIQUE_ALIAS,
                'index_type as '.self::INDEX_TYPE_ALIAS,
                'sub_part as '.self::SUB_PART_ALIAS,
            ]);

        if ($rows->isEmpty()) {
            return [];
        }

        $columns = [];
        $partial = false;

        foreach ($rows as $row) {
            $columns[] = (string) $row->{self::COLUMN_NAME_ALIAS};

            if ($row->{self::SUB_PART_ALIAS} !== null) {
                $partial = true;
            }
        }

        $first = $rows->first();

        return [
            'name' => $name,
            'columns' => $columns,
            'unique' => (int) $first->{self::NON_UNIQUE_ALIAS} === 0,
            'type' => strtoupper((string) $first->{self::INDEX_TYPE_ALIAS}),
            'partial' => $partial,
        ];
    }

    private function indexMatches(array $index, array $columns, bool $unique): bool
    {
        return ($index['columns'] ?? null) === $columns
            && ($index['unique'] ?? null) === $unique
            && ($index['type'] ?? null) === 'BTREE'
            && ($index['partial'] ?? null) === false;
    }

    private function foreignKeyRow(Connection $connection, string $database, string $name): array
    {
        $constraint = $connection->table('information_schema.table_constraints')
            ->where('constraint_schema', $database)
            ->where('table_schema', $database)
            ->where('table_name', self::TABLE)
            ->where('constraint_name', $name)
            ->where('constraint_type', '=', 'FOREIGN KEY')
            ->first(['constraint_name']);

        if ($constraint === null) {
            return [];
        }

        $columns = $connection->table('information_schema.key_column_usage')
            ->where('constraint_schema', $database)
            ->where('table_schema', $database)
            ->where('table_name', self::TABLE)
            ->where('constraint_name', $name)
            ->whereNotNull('referenced_table_name')
            ->orderBy('ordinal_position')
            ->get([
                'column_name as '.self::COLUMN_NAME_ALIAS,
                'referenced_table_name as '.self::REFERENCED_TABLE_ALIAS,
                'referenced_column_name as '.self::REFERENCED_COLUMN_ALIAS,
            ]);

        if ($columns->isEmpty()) {
            $this->fail('La foreign key '.$name.' no tiene columnas referenciadas verificables.');
        }

        $referencedColumns = [];

        foreach ($columns as $column) {
            $referencedColumns[] = (string) $column->{self::REFERENCED_COLUMN_ALIAS};
        }

        $rules = $connection->table('information_schema.referential_constraints')
            ->where('constraint_schema', $database)
            ->where('table_name', self::TABLE)
            ->where('constraint_name', $name)
            ->first([
                'update_rule as '.self::UPDATE_RULE_ALIAS,
                'delete_rule as '.self::DELETE_RULE_ALIAS,
            ]);

        if ($rules === null) {
            $this->fail('La foreign key '.$name.' no tiene reglas referenciales verificables.');
        }

        return [
            'name' => $name,
            'columns' => array_map(static fn (object $column): string => (string) $column->{self::COLUMN_NAME_ALIAS}, $columns->all()),
            'referenced_table' => (string) $columns->first()->{self::REFERENCED_TABLE_ALIAS},
            'referenced_columns' => $referencedColumns,
            'update_rule' => strtoupper((string) $rules->{self::UPDATE_RULE_ALIAS}),
            'delete_rule' => strtoupper((string) $rules->{self::DELETE_RULE_ALIAS}),
        ];
    }

    private function foreignKeyNameOwner(Connection $connection, string $database, string $name): ?string
    {
        $table = $connection->table('information_schema.table_constraints')
            ->where('constraint_schema', $database)
            ->where('constraint_name', $name)
            ->where('constraint_type', '=', 'FOREIGN KEY')
            ->value('table_name');

        return $table === null ? null : (string) $table;
    }

    private function foreignKeyMatches(
        array $foreignKey,
        array $columns,
        string $referencedTable,
        array $referencedColumns,
        array $updateRules,
        array $deleteRules,
    ): bool {
        if (($foreignKey['columns'] ?? null) !== $columns) {
            return false;
        }

        if (($foreignKey['referenced_table'] ?? null) !== $referencedTable) {
            return false;
        }

        if (($foreignKey['referenced_columns'] ?? null) !== $referencedColumns) {
            return false;
        }

        $updateRule = strtoupper((string) ($foreignKey['update_rule'] ?? ''));
        $deleteRule = strtoupper((string) ($foreignKey['delete_rule'] ?? ''));

        return in_array($updateRule, array_map('strtoupper', $updateRules), true)
            && in_array($deleteRule, array_map('strtoupper', $deleteRules), true);
    }

    private function json(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    private function fail(string $message): never
    {
        throw new RuntimeException($message);
    }
};
