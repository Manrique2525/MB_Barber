<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\Availability\AvailabilityRequest;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\Service;
use App\Services\Agenda\AppointmentAvailabilityService;
use App\Services\Agenda\TenantTimezoneResolver;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class AvailabilityController extends Controller
{
    public function index(TenantContext $context, TenantTimezoneResolver $timezones): Response
    {
        $this->authorizeAvailability($context);
        $tenant = $context->tenant();
        $barbers = $this->visibleBarbers($context);
        $branches = Branch::query()->where('is_active', true)->orderBy('name')->get(['public_id', 'name', 'timezone']);

        return Inertia::render('App/Availability/Index', [
            'branches' => $branches->map(fn ($b) => ['public_id' => $b->public_id, 'name' => $b->name])->values(),
            'branch_timezones' => $branches->mapWithKeys(fn (Branch $b) => [
                $b->public_id => $timezones->resolve($tenant, $b),
            ])->all(),
            'barbers' => $barbers->map(fn (Barber $b) => ['public_id' => $b->public_id, 'name' => $b->full_name])->values(),
            'services' => Service::query()->where('is_active', true)->orderBy('name')->get(['id', 'public_id', 'name', 'duration_minutes', 'buffer_before_minutes', 'buffer_after_minutes'])->map(fn ($s) => [
                'id' => $s->id,
                'public_id' => $s->public_id,
                'name' => $s->name,
                'duration_minutes' => $s->duration_minutes,
                'buffer_before_minutes' => $s->buffer_before_minutes,
                'buffer_after_minutes' => $s->buffer_after_minutes,
            ])->values(),
            'timezone' => $timezones->resolve($tenant),
            'limitsToOwnBarber' => $context->mustLimitToOwnBarber(),
        ]);
    }

    public function show(AvailabilityRequest $request, AppointmentAvailabilityService $availability, TenantContext $context): JsonResponse
    {
        $this->authorizeAvailability($context);
        $validated = $request->validated();
        $branch = Branch::query()->where('public_id', $validated['branch_public_id'])->firstOrFail();
        $barber = $this->resolveRequestedBarber($context, $validated['barber_public_id'] ?? null);

        $result = $availability->availabilityForBranch($branch, $validated['date'], $validated['service_ids'], $barber);

        return response()->json($result);
    }

    private function authorizeAvailability(TenantContext $context): void
    {
        abort_unless(
            $context->hasPermission('appointments.view')
            || $context->hasPermission('appointments.view_all_barbers')
            || $context->hasPermission('appointments.view_own'),
            403
        );
    }

    private function resolveRequestedBarber(TenantContext $context, ?string $barberPublicId): ?Barber
    {
        if ($context->mustLimitToOwnBarber()) {
            $own = $context->ownBarber();
            abort_if($own === null, 403, 'No tienes un barbero vinculado a tu membresía.');

            if ($barberPublicId !== null && $barberPublicId !== '' && $barberPublicId !== $own->public_id) {
                abort(403, 'No puedes consultar la disponibilidad de otro barbero.');
            }

            return $own;
        }

        if ($barberPublicId === null || $barberPublicId === '') {
            return null;
        }

        return Barber::query()->where('public_id', $barberPublicId)->firstOrFail();
    }

    /** @return Collection<int, Barber> */
    private function visibleBarbers(TenantContext $context)
    {
        $query = Barber::query()->where('is_active', true)->orderBy('first_name');

        if ($context->mustLimitToOwnBarber()) {
            $own = $context->ownBarber();
            abort_if($own === null, 403, 'No tienes un barbero vinculado a tu membresía.');
            $query->whereKey($own->id);
        }

        return $query->get(['id', 'public_id', 'first_name', 'last_name']);
    }
}
