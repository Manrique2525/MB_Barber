<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\DiscontinuePlatformPlanVersionRequest;
use App\Http\Requests\Platform\PublishPlatformPlanVersionRequest;
use App\Http\Requests\Platform\StorePlatformPlanVersionRequest;
use App\Services\Platform\PlanChangeScopeService;
use App\Services\Platform\PlanDiscontinuationService;
use App\Services\Platform\PlanVersioningService;
use App\Support\Platform\PlanVersionCommercial;
use App\Support\Platform\PlatformPlanCommercialSnapshot;
use App\Support\Platform\PlatformPlanDetails;
use App\Support\Platform\PlatformPlanLocator;
use App\Support\Platform\PlatformPlanVersionComparator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

final class PlatformPlanVersionController extends Controller
{
    public function __construct(
        private readonly PlatformPlanDetails $details,
        private readonly PlatformPlanLocator $locator,
        private readonly PlanVersioningService $versioning,
        private readonly PlanDiscontinuationService $discontinuation,
        private readonly PlatformPlanVersionComparator $comparator,
    ) {}

    public function create(string $plan): Response|RedirectResponse
    {
        $record = $this->locator->plan($plan);

        if (in_array($record->status, ['archived', 'discontinued'], true)) {
            return Redirect::route('platform.plans.show', $record->public_id)
                ->with('error', 'No pueden crearse versiones para un plan archivado o descontinuado.');
        }

        if (! PlatformPlanCommercialSnapshot::available()) {
            return Redirect::route('platform.plans.show', $record->public_id)
                ->with('error', 'La gestión comercial de versiones no está disponible hasta aplicar la migración correspondiente.');
        }

        return Inertia::render('Platform/Plans/Versions/Create', [
            'plan' => $this->details->find($plan, false),
            'commercial' => $this->commercialOptions(),
        ]);
    }

    public function store(StorePlatformPlanVersionRequest $request, string $plan): RedirectResponse
    {
        $data = $request->validated();
        $record = $this->locator->plan($plan);

        try {
            $version = $this->versioning->createDraft(
                $record,
                $data['summary'],
                $data['notes'] ?? null,
                $data,
            );
        } catch (RuntimeException $exception) {
            return Redirect::back()->withInput()->with('error', $exception->getMessage());
        }

        return Redirect::route('platform.plans.show', $record->public_id)
            ->with('success', 'La versión '.$version->version.' fue guardada como borrador con datos comerciales inmutables.');
    }

    public function compare(string $plan): Response|RedirectResponse
    {
        $record = $this->locator->plan($plan);
        $fromParam = request()->query('from', '');
        $toParam = request()->query('to', '');
        $fromPublicId = is_string($fromParam) ? trim($fromParam) : '';
        $toPublicId = is_string($toParam) ? trim($toParam) : '';

        if (
            $fromPublicId === ''
            || $toPublicId === ''
            || $fromPublicId === $toPublicId
            || strlen($fromPublicId) > 100
            || strlen($toPublicId) > 100
        ) {
            return Redirect::route('platform.plans.show', $record->public_id)
                ->with('error', 'Debes seleccionar dos versiones distintas del mismo plan para compararlas.');
        }

        try {
            $from = $this->locator->version($plan, $fromPublicId);
            $to = $this->locator->version($plan, $toPublicId);
        } catch (ModelNotFoundException) {
            return Redirect::route('platform.plans.show', $record->public_id)
                ->with('error', 'Una de las versiones seleccionadas no pertenece a este plan.');
        }

        return Inertia::render('Platform/Plans/Versions/Compare', [
            'plan' => $this->details->find($plan, false),
            'comparison' => $this->comparator->compare($from, $to),
        ]);
    }

    public function publishForm(string $plan, string $planVersion): Response|RedirectResponse
    {
        $record = $this->locator->plan($plan);
        $version = $this->locator->version($plan, $planVersion);

        if (in_array($record->status, ['archived', 'discontinued'], true) || $version->status !== 'draft') {
            return Redirect::route('platform.plans.show', $record->public_id)
                ->with('error', 'Sólo pueden publicarse versiones borrador de planes activos.');
        }

        if (PlatformPlanCommercialSnapshot::available()) {
            $version->loadMissing('limits');
        }

        return Inertia::render('Platform/Plans/Versions/Publish', [
            'plan' => $this->details->find($plan, false),
            'version' => [
                'public_id' => $version->public_id,
                'version' => $version->version,
                'label' => 'v'.$version->version,
                'summary' => $version->summary,
                'notes' => $version->notes,
                'status' => $version->status,
                'commercial' => PlatformPlanCommercialSnapshot::forVersion($version),
            ],
            'scopes' => PlanChangeScopeService::definitions(),
        ]);
    }

    public function publish(
        PublishPlatformPlanVersionRequest $request,
        string $plan,
        string $planVersion,
    ): RedirectResponse {
        $record = $this->locator->plan($plan);
        $version = $this->locator->version($plan, $planVersion);

        try {
            $this->versioning->publish(
                $version,
                (string) $request->validated('scope'),
                (string) $request->validated('notes'),
                $request->effectiveAt(),
            );
        } catch (RuntimeException $exception) {
            return Redirect::back()->withInput()->with('error', $exception->getMessage());
        }

        return Redirect::route('platform.plans.show', $record->public_id)
            ->with('success', 'La versión '.$version->version.' fue publicada y su alcance quedó registrado.');
    }

    public function discontinueForm(string $plan, string $planVersion): Response|RedirectResponse
    {
        $record = $this->locator->plan($plan);
        $version = $this->locator->version($plan, $planVersion);

        if ($version->status !== 'published') {
            return Redirect::route('platform.plans.show', $record->public_id)
                ->with('error', 'Sólo pueden descontinuarse versiones publicadas.');
        }

        if (PlatformPlanCommercialSnapshot::available()) {
            $version->loadMissing('limits');
        }

        return Inertia::render('Platform/Plans/Versions/Discontinue', [
            'plan' => $this->details->find($plan, false),
            'version' => [
                'public_id' => $version->public_id,
                'version' => $version->version,
                'label' => 'v'.$version->version,
                'summary' => $version->summary,
                'notes' => $version->notes,
                'status' => $version->status,
                'commercial' => PlatformPlanCommercialSnapshot::forVersion($version),
            ],
        ]);
    }

    public function discontinue(
        DiscontinuePlatformPlanVersionRequest $request,
        string $plan,
        string $planVersion,
    ): RedirectResponse {
        $record = $this->locator->plan($plan);
        $version = $this->locator->version($plan, $planVersion);

        try {
            $this->discontinuation->discontinueVersion(
                $version,
                (string) $request->validated('reason'),
            );
        } catch (RuntimeException $exception) {
            return Redirect::back()->withInput()->with('error', $exception->getMessage());
        }

        return Redirect::route('platform.plans.show', $record->public_id)
            ->with('success', 'La versión '.$version->version.' fue descontinuada y permanece en el historial.');
    }

    private function commercialOptions(): array
    {
        $limits = [];

        foreach (PlanVersionCommercial::limitDefinitions() as $featureKey => $definition) {
            $limits[] = [
                'value' => $featureKey,
                'label' => $definition['label'],
                'unit' => $definition['unit'],
                'enforcement' => $definition['enforcement'],
            ];
        }

        return [
            'currency_code' => PlanVersionCommercial::CURRENCY_MXN,
            'billing_periods' => PlanVersionCommercial::billingPeriods(),
            'limits' => $limits,
        ];
    }
}
