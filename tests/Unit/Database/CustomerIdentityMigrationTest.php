<?php

namespace Tests\Unit\Database;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

final class CustomerIdentityMigrationTest extends TestCase
{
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

    public function test_existing_tenant_id_unique_index_is_accepted_only_with_exact_definition(): void
    {
        $migration = $this->migration();

        $this->assertTrue($this->invoke($migration, 'indexMatches', [
            [
                'columns' => ['tenant_id', 'id'],
                'unique' => true,
                'type' => 'BTREE',
                'partial' => false,
            ],
            ['tenant_id', 'id'],
            true,
        ]));

        $this->assertFalse($this->invoke($migration, 'indexMatches', [
            [
                'columns' => ['id', 'tenant_id'],
                'unique' => true,
                'type' => 'BTREE',
                'partial' => false,
            ],
            ['tenant_id', 'id'],
            true,
        ]));

        $this->assertFalse($this->invoke($migration, 'indexMatches', [
            [
                'columns' => ['tenant_id', 'id'],
                'unique' => false,
                'type' => 'BTREE',
                'partial' => false,
            ],
            ['tenant_id', 'id'],
            true,
        ]));
    }

    public function test_merge_index_requires_non_unique_exact_columns(): void
    {
        $migration = $this->migration();

        $this->assertTrue($this->invoke($migration, 'indexMatches', [
            [
                'columns' => ['tenant_id', 'merged_into_customer_id'],
                'unique' => false,
                'type' => 'BTREE',
                'partial' => false,
            ],
            ['tenant_id', 'merged_into_customer_id'],
            false,
        ]));

        $this->assertFalse($this->invoke($migration, 'indexMatches', [
            [
                'columns' => ['tenant_id', 'merged_into_customer_id'],
                'unique' => true,
                'type' => 'BTREE',
                'partial' => false,
            ],
            ['tenant_id', 'merged_into_customer_id'],
            false,
        ]));

        $this->assertFalse($this->invoke($migration, 'indexMatches', [
            [
                'columns' => ['tenant_id', 'merged_into_customer_id'],
                'unique' => false,
                'type' => 'BTREE',
                'partial' => true,
            ],
            ['tenant_id', 'merged_into_customer_id'],
            false,
        ]));
    }

    public function test_merged_column_requires_unsigned_nullable_bigint(): void
    {
        $migration = $this->migration();

        $this->assertTrue($this->invoke($migration, 'columnMatches', [
            ['type' => 'bigint unsigned', 'nullable' => 'YES'],
            'bigint unsigned',
            'YES',
        ]));

        $this->assertFalse($this->invoke($migration, 'columnMatches', [
            ['type' => 'bigint', 'nullable' => 'YES'],
            'bigint unsigned',
            'YES',
        ]));

        $this->assertFalse($this->invoke($migration, 'columnMatches', [
            ['type' => 'bigint unsigned', 'nullable' => 'NO'],
            'bigint unsigned',
            'YES',
        ]));
    }

    public function test_user_foreign_key_requires_users_reference_and_set_null(): void
    {
        $migration = $this->migration();

        $this->assertTrue($this->invoke($migration, 'foreignKeyMatches', [
            [
                'columns' => ['user_id'],
                'referenced_table' => 'users',
                'referenced_columns' => ['id'],
                'update_rule' => 'NO ACTION',
                'delete_rule' => 'SET NULL',
            ],
            ['user_id'],
            'users',
            ['id'],
            ['NO ACTION', 'RESTRICT'],
            ['SET NULL'],
        ]));

        $this->assertFalse($this->invoke($migration, 'foreignKeyMatches', [
            [
                'columns' => ['user_id'],
                'referenced_table' => 'tenant_memberships',
                'referenced_columns' => ['user_id'],
                'update_rule' => 'NO ACTION',
                'delete_rule' => 'SET NULL',
            ],
            ['user_id'],
            'users',
            ['id'],
            ['NO ACTION', 'RESTRICT'],
            ['SET NULL'],
        ]));

        $this->assertFalse($this->invoke($migration, 'foreignKeyMatches', [
            [
                'columns' => ['user_id'],
                'referenced_table' => 'users',
                'referenced_columns' => ['id'],
                'update_rule' => 'NO ACTION',
                'delete_rule' => 'CASCADE',
            ],
            ['user_id'],
            'users',
            ['id'],
            ['NO ACTION', 'RESTRICT'],
            ['SET NULL'],
        ]));
    }

    public function test_composite_foreign_keys_require_exact_column_order_and_rules(): void
    {
        $migration = $this->migration();

        $this->assertTrue($this->invoke($migration, 'foreignKeyMatches', [
            [
                'columns' => ['tenant_id', 'user_id'],
                'referenced_table' => 'tenant_memberships',
                'referenced_columns' => ['tenant_id', 'user_id'],
                'update_rule' => 'CASCADE',
                'delete_rule' => 'RESTRICT',
            ],
            ['tenant_id', 'user_id'],
            'tenant_memberships',
            ['tenant_id', 'user_id'],
            ['CASCADE'],
            ['RESTRICT'],
        ]));

        $this->assertFalse($this->invoke($migration, 'foreignKeyMatches', [
            [
                'columns' => ['user_id', 'tenant_id'],
                'referenced_table' => 'tenant_memberships',
                'referenced_columns' => ['tenant_id', 'user_id'],
                'update_rule' => 'CASCADE',
                'delete_rule' => 'RESTRICT',
            ],
            ['tenant_id', 'user_id'],
            'tenant_memberships',
            ['tenant_id', 'user_id'],
            ['CASCADE'],
            ['RESTRICT'],
        ]));

        $this->assertTrue($this->invoke($migration, 'foreignKeyMatches', [
            [
                'columns' => ['tenant_id', 'merged_into_customer_id'],
                'referenced_table' => 'customers',
                'referenced_columns' => ['tenant_id', 'id'],
                'update_rule' => 'CASCADE',
                'delete_rule' => 'RESTRICT',
            ],
            ['tenant_id', 'merged_into_customer_id'],
            'customers',
            ['tenant_id', 'id'],
            ['CASCADE'],
            ['RESTRICT'],
        ]));

        $this->assertFalse($this->invoke($migration, 'foreignKeyMatches', [
            [
                'columns' => ['tenant_id', 'merged_into_customer_id'],
                'referenced_table' => 'customers',
                'referenced_columns' => ['id', 'tenant_id'],
                'update_rule' => 'CASCADE',
                'delete_rule' => 'RESTRICT',
            ],
            ['tenant_id', 'merged_into_customer_id'],
            'customers',
            ['tenant_id', 'id'],
            ['CASCADE'],
            ['RESTRICT'],
        ]));
    }

    public function test_down_is_non_destructive_for_identity_objects(): void
    {
        $source = $this->migrationSource();

        $this->assertStringNotContainsString('dropForeign(self::MERGE_FK)', $source);
        $this->assertStringNotContainsString('dropIndex(self::MERGE_INDEX)', $source);
        $this->assertStringNotContainsString('dropColumn(self::MERGED_COLUMN)', $source);
        $this->assertStringNotContainsString('dropUnique(self::TENANT_ID_INDEX)', $source);
        $this->assertStringNotContainsString('dropForeign(self::USER_FK)', $source);
        $this->assertStringContainsString('restoreMembershipForeignKey($connection, $database)', $source);
    }

    public function test_membership_restore_requires_exact_definition_and_support_index(): void
    {
        $source = $this->migrationSource();

        $this->assertStringContainsString('foreignKeyRow($connection, $database, self::LEGACY_MEMBERSHIP_FK)', $source);
        $this->assertStringContainsString("'tenant_memberships'", $source);
        $this->assertStringContainsString("['tenant_id', 'user_id']", $source);
        $this->assertStringContainsString("['CASCADE']", $source);
        $this->assertStringContainsString("['RESTRICT']", $source);
        $this->assertStringContainsString('cascadeOnUpdate()', $source);
        $this->assertStringContainsString('restrictOnDelete()', $source);
        $this->assertStringContainsString('indexRow($connection, $database, self::TENANT_USER_INDEX)', $source);
    }

    public function test_index_row_reads_explicit_mysql_introspection_aliases(): void
    {
        $builder = $this->createMock(Builder::class);
        $builder->method('where')->willReturnSelf();
        $builder->method('orderBy')->willReturnSelf();
        $builder->method('get')->willReturn(new Collection([
            (object) [
                'introspected_column_name' => 'tenant_id',
                'introspected_non_unique' => 0,
                'introspected_index_type' => 'BTREE',
                'introspected_sub_part' => null,
            ],
            (object) [
                'introspected_column_name' => 'id',
                'introspected_non_unique' => 0,
                'introspected_index_type' => 'BTREE',
                'introspected_sub_part' => null,
            ],
        ]));

        $connection = $this->createMock(Connection::class);
        $connection->method('table')->willReturn($builder);

        $result = $this->invoke($this->migration(), 'indexRow', [
            $connection,
            'mb_barber',
            'customers_tenant_id_id_unique',
        ]);

        $this->assertSame([
            'name' => 'customers_tenant_id_id_unique',
            'columns' => ['tenant_id', 'id'],
            'unique' => true,
            'type' => 'BTREE',
            'partial' => false,
        ], $result);
    }

    public function test_column_row_reads_explicit_mysql_introspection_aliases(): void
    {
        $builder = $this->createMock(Builder::class);
        $builder->method('where')->willReturnSelf();
        $builder->method('first')->willReturn((object) [
            'introspected_column_name' => 'merged_into_customer_id',
            'introspected_column_type' => 'bigint unsigned',
            'introspected_is_nullable' => 'YES',
        ]);

        $connection = $this->createMock(Connection::class);
        $connection->method('table')->willReturn($builder);

        $result = $this->invoke($this->migration(), 'columnRow', [
            $connection,
            'mb_barber',
            'merged_into_customer_id',
        ]);

        $this->assertSame([
            'name' => 'merged_into_customer_id',
            'type' => 'bigint unsigned',
            'nullable' => 'YES',
        ], $result);
    }

    public function test_information_schema_selects_use_explicit_aliases_for_every_read_property(): void
    {
        $source = $this->migrationSource();

        foreach ([
            "/'column_name as '\s*\.\s*self::COLUMN_NAME_ALIAS/",
            "/'column_type as '\s*\.\s*self::COLUMN_TYPE_ALIAS/",
            "/'is_nullable as '\s*\.\s*self::IS_NULLABLE_ALIAS/",
            "/'non_unique as '\s*\.\s*self::NON_UNIQUE_ALIAS/",
            "/'index_type as '\s*\.\s*self::INDEX_TYPE_ALIAS/",
            "/'sub_part as '\s*\.\s*self::SUB_PART_ALIAS/",
            "/'referenced_table_name as '\s*\.\s*self::REFERENCED_TABLE_ALIAS/",
            "/'referenced_column_name as '\s*\.\s*self::REFERENCED_COLUMN_ALIAS/",
            "/'update_rule as '\s*\.\s*self::UPDATE_RULE_ALIAS/",
            "/'delete_rule as '\s*\.\s*self::DELETE_RULE_ALIAS/",
        ] as $pattern) {
            $this->assertMatchesRegularExpression($pattern, $source);
        }

        foreach ([
            self::COLUMN_NAME_ALIAS,
            self::COLUMN_TYPE_ALIAS,
            self::IS_NULLABLE_ALIAS,
            self::NON_UNIQUE_ALIAS,
            self::INDEX_TYPE_ALIAS,
            self::SUB_PART_ALIAS,
            self::REFERENCED_TABLE_ALIAS,
            self::REFERENCED_COLUMN_ALIAS,
            self::UPDATE_RULE_ALIAS,
            self::DELETE_RULE_ALIAS,
        ] as $alias) {
            $this->assertStringContainsString("'".$alias."'", $source);
        }

        foreach ([
            '$row->column_name',
            '$row->column_type',
            '$row->is_nullable',
            '$row->non_unique',
            '$row->index_type',
            '$row->sub_part',
            '$first->non_unique',
            '$first->index_type',
            '$column->column_name',
            '$column->referenced_column_name',
            '$columns->first()->referenced_table_name',
            '$rules->update_rule',
            '$rules->delete_rule',
        ] as $fragment) {
            $this->assertStringNotContainsString($fragment, $source);
        }
    }

    private function migration(): object
    {
        /** @var object $migration */
        $migration = require $this->migrationPath();

        return $migration;
    }

    private function migrationPath(): string
    {
        return dirname(__DIR__, 3).'/database/migrations/2026_11_26_000010_customer_identity_and_merge.php';
    }

    private function migrationSource(): string
    {
        return (string) file_get_contents($this->migrationPath());
    }

    private function invoke(object $migration, string $method, array $arguments = []): mixed
    {
        $reflection = new ReflectionMethod($migration, $method);
        $reflection->setAccessible(true);

        return $reflection->invokeArgs($migration, $arguments);
    }
}
