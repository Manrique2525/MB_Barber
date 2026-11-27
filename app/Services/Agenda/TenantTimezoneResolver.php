<?php

namespace App\Services\Agenda;

use App\Models\Branch;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeZone;
use InvalidArgumentException;

class TenantTimezoneResolver
{
    public function resolve(?Tenant $tenant = null, ?Branch $branch = null): string
    {
        $timezone = $branch?->timezone ?: $tenant?->timezone ?: 'UTC';

        return $this->assertValidTimezone($timezone);
    }

    public function assertValidIanaTimezone(string $timezone): string
    {
        return $this->assertValidTimezone($timezone);
    }

    public function assertValidTimezone(string $timezone): string
    {
        $timezone = trim($timezone);

        if ($timezone === '' || ! in_array($timezone, timezone_identifiers_list(), true)) {
            throw new InvalidArgumentException('La zona horaria configurada no es válida.');
        }

        return $timezone;
    }

    public function toUtc(string $localDateTime, string $timezone, bool $allowAmbiguous = false, ?bool $dst = null): CarbonImmutable
    {
        $timezone = $this->assertValidTimezone($timezone);
        $localDateTime = $this->normalizeLocalDateTime($localDateTime);

        $zone = new DateTimeZone($timezone);
        $timestamp = strtotime($localDateTime);
        $wall = CarbonImmutable::createFromFormat('Y-m-d H:i:s', $localDateTime, $zone);

        if ($wall === false || $wall->format('Y-m-d H:i:s') !== $localDateTime) {
            throw new InvalidArgumentException('La fecha u hora local indicada no es válida.');
        }

        $offsets = $this->offsetsForLocalDateTime($localDateTime, $zone);

        if ($offsets === []) {
            throw new InvalidArgumentException('La hora indicada no existe en la zona horaria seleccionada por cambio de horario.');
        }

        if (count($offsets) > 1) {
            if (! $allowAmbiguous || $dst === null) {
                throw new InvalidArgumentException('La hora indicada es ambigua por cambio de horario. Debe seleccionar explícitamente la ocurrencia correcta.');
            }

            $targetOffset = $dst ? max($offsets) : min($offsets);
            $utcTimestamp = $timestamp - $targetOffset;

            return CarbonImmutable::createFromTimestampUTC($utcTimestamp)->setTimezone('UTC');
        }

        return CarbonImmutable::createFromFormat('Y-m-d H:i:s', $localDateTime, $zone)->utc();
    }

    public function toLocal(CarbonInterface|string $utcDateTime, string $timezone): CarbonImmutable
    {
        $timezone = $this->assertValidTimezone($timezone);
        $utc = $utcDateTime instanceof CarbonInterface
            ? CarbonImmutable::instance($utcDateTime)->utc()
            : CarbonImmutable::parse($utcDateTime, 'UTC')->utc();

        return $utc->setTimezone($timezone);
    }

    public function localDateAt(CarbonInterface|string $utcDateTime, string $timezone): string
    {
        return $this->toLocal($utcDateTime, $timezone)->toDateString();
    }

    /** @return list<int> */
    private function offsetsForLocalDateTime(string $localDateTime, DateTimeZone $zone): array
    {
        $localTs = strtotime($localDateTime.' UTC');
        $start = $localTs - 36 * 3600;
        $end = $localTs + 36 * 3600;
        $transitions = $zone->getTransitions($start, $end);
        $candidateOffsets = [];
        foreach ($transitions ?: [] as $transition) {
            $candidateOffsets[] = (int) $transition['offset'];
        }
        $candidateOffsets[] = $zone->getOffset(new \DateTimeImmutable('@'.($localTs - 3600)));
        $candidateOffsets[] = $zone->getOffset(new \DateTimeImmutable('@'.($localTs + 3600)));
        $candidateOffsets = array_values(array_unique($candidateOffsets));

        $offsets = [];
        foreach ($candidateOffsets as $candidateOffset) {
            $candidateUtc = $localTs - $candidateOffset;
            $rendered = gmdate('Y-m-d H:i:s', $candidateUtc + $this->offsetAt($candidateUtc, $zone));
            if ($rendered === $localDateTime) {
                $offsets[] = $this->offsetAt($candidateUtc, $zone);
            }
        }

        $offsets = array_values(array_unique($offsets));
        sort($offsets);

        return $offsets;
    }

    private function offsetAt(int $utcTimestamp, DateTimeZone $zone): int
    {
        return $zone->getOffset(new \DateTimeImmutable('@'.$utcTimestamp));
    }

    private function normalizeLocalDateTime(string $localDateTime): string
    {
        $localDateTime = trim(str_replace('T', ' ', $localDateTime));

        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $localDateTime) === 1) {
            return $localDateTime.':00';
        }

        return $localDateTime;
    }
}
