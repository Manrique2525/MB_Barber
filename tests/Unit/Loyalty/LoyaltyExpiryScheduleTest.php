<?php

namespace Tests\Unit\Loyalty;

use App\Console\Scheduling\LoyaltyExpirySchedule;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class LoyaltyExpiryScheduleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('loyalty.expiry.scheduler.enabled', true);
        config()->set('loyalty.expiry.scheduler.expression', '15 4 * * *');
        config()->set('loyalty.expiry.scheduler.timezone', null);
        config()->set('loyalty.expiry.scheduler.overlap_ttl', 45);
        config()->set('loyalty.expiry.scheduler.distributed_lock', false);
        config()->set('app.timezone', 'UTC');
    }

    public function test_registra_una_unica_tarea_diaria_configurable(): void
    {
        $events = $this->registerSchedule()->events();

        $this->assertCount(1, $events);
        $this->assertStringContainsString(LoyaltyExpirySchedule::COMMAND, $events[0]->command);
        $this->assertSame('15 4 * * *', $events[0]->expression);
        $this->assertSame('UTC', $events[0]->timezone);
        $this->assertTrue($events[0]->withoutOverlapping);
        $this->assertSame(45, $events[0]->expiresAt);
        $this->assertFalse($events[0]->onOneServer);
    }

    public function test_bloqueo_distribuido_es_configurable_y_no_por_defecto(): void
    {
        config()->set('loyalty.expiry.scheduler.distributed_lock', true);

        $events = $this->registerSchedule()->events();

        $this->assertCount(1, $events);
        $this->assertTrue($events[0]->onOneServer);
    }

    public function test_no_registra_la_tarea_cuando_la_configuracion_la_deshabilita(): void
    {
        config()->set('loyalty.expiry.scheduler.enabled', false);

        $this->assertSame([], $this->registerSchedule()->events());
    }

    public function test_no_expone_el_orquestador_como_ruta_http(): void
    {
        $uris = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            $uris[] = $route->uri();
        }

        foreach ($uris as $uri) {
            $this->assertStringNotContainsString('expire-lots', $uri);
            $this->assertStringNotContainsString('scheduled-expiry', $uri);
        }
    }

    private function registerSchedule(): Schedule
    {
        $schedule = new Schedule;
        LoyaltyExpirySchedule::register($schedule);

        return $schedule;
    }
}
