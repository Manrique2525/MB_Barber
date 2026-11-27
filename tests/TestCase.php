<?php

namespace Tests;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->guardProtectedIntegrationDatabase();
        $this->withoutVite();
    }

    protected function setUpTraits(): void
    {
        if ($this->isProtectedIntegrationDatabase() && ! $this->declaresOnlyDatabaseTransactions()) {
            $this->throwProtectedDatabaseException();
        }

        parent::setUpTraits();
    }

    private function guardProtectedIntegrationDatabase(): void
    {
        if (! $this->isProtectedIntegrationDatabase()) {
            return;
        }

        if (! $this->hasSafeTransactionalIsolation()) {
            $this->throwProtectedDatabaseException();
        }
    }

    private function isProtectedIntegrationDatabase(): bool
    {
        $db = (string) config('database.connections.mysql.database');
        $port = (int) config('database.connections.mysql.port');
        $name = (string) config('database.default');

        return $name === 'mysql' && $db === 'mb_barber_stage2_integration' && $port === 3310;
    }

    private function declaresOnlyDatabaseTransactions(): bool
    {
        $uses = $this->traitsUsedByTest ?? class_uses_recursive(static::class);

        return isset($uses[DatabaseTransactions::class])
            && ! isset($uses[RefreshDatabase::class])
            && ! isset($uses[DatabaseMigrations::class])
            && ! isset($uses[DatabaseTruncation::class]);
    }

    private function hasSafeTransactionalIsolation(): bool
    {
        return $this->declaresOnlyDatabaseTransactions() && app()->bound('db.transactions');
    }

    private function throwProtectedDatabaseException(): never
    {
        throw new RuntimeException(
            'Pruebas bloqueadas: la conexión apunta a mb_barber_stage2_integration:3310. '.
            'Sólo se permiten pruebas DatabaseTransactions puras; no ejecutes migraciones ni RefreshDatabase contra integración.'
        );
    }
}
