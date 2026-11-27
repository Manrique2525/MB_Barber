<?php

namespace Tests\Unit\Loyalty;

use App\Support\AuditLogger;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Eloquent\Model;
use Mockery;
use RuntimeException;
use Tests\TestCase;

final class AuditLoggerFailSafeTest extends TestCase
{
    public function test_audit_failure_is_reported_without_breaking_validation(): void
    {
        $connection = Mockery::mock(ConnectionInterface::class);
        $connection->shouldReceive('query')->andThrow(new RuntimeException('auditoría no disponible'));

        $resolver = Mockery::mock(ConnectionResolverInterface::class);
        $resolver->shouldReceive('connection')->andReturn($connection);
        $resolver->shouldReceive('getDefaultConnection')->andReturn('mysql');
        $resolver->shouldIgnoreMissing();

        $handler = Mockery::mock(ExceptionHandler::class);
        $handler->shouldReceive('report')->once();
        $this->app->instance(ExceptionHandler::class, $handler);

        $previous = Model::getConnectionResolver();
        Model::setConnectionResolver($resolver);

        try {
            AuditLogger::log('loyalty_card.validation_failed', 'loyalty', 'invalid', tenantId: 17, context: [
                'reason' => 'not_found',
            ]);

            $this->assertTrue(true);
        } finally {
            if ($previous === null) {
                Model::unsetConnectionResolver();
            } else {
                Model::setConnectionResolver($previous);
            }
        }
    }
}
