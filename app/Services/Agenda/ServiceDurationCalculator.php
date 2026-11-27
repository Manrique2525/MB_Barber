<?php

namespace App\Services\Agenda;

use App\Models\Service;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ServiceDurationCalculator
{
    /**
     * @param  Collection<int, Service>|list<Service>  $services
     * @return array{service_ids:list<int>, total_duration_minutes:int, buffer_before_minutes:int, buffer_after_minutes:int, occupied_minutes:int, total_price_minor:int}
     */
    public function summarize(Collection|array $services): array
    {
        $services = collect($services)->values();

        if ($services->isEmpty()) {
            throw ValidationException::withMessages(['service_ids' => 'Debe seleccionar al menos un servicio.']);
        }

        $first = $services->first();
        $last = $services->last();
        $totalDuration = 0;
        $totalPrice = 0;
        $ids = [];

        foreach ($services as $service) {
            if (! $service instanceof Service) {
                throw ValidationException::withMessages(['service_ids' => 'Uno o más servicios no son válidos.']);
            }
            $totalDuration += (int) $service->duration_minutes;
            $totalPrice += (int) $service->price_minor;
            $ids[] = (int) $service->id;
        }

        $bufferBefore = (int) $first->buffer_before_minutes;
        $bufferAfter = (int) $last->buffer_after_minutes;

        return [
            'service_ids' => $ids,
            'total_duration_minutes' => $totalDuration,
            'buffer_before_minutes' => $bufferBefore,
            'buffer_after_minutes' => $bufferAfter,
            'occupied_minutes' => $bufferBefore + $totalDuration + $bufferAfter,
            'total_price_minor' => $totalPrice,
        ];
    }
}
