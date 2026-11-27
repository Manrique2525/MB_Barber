<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\DiscontinuePlatformPlanRequest;
use App\Http\Requests\Platform\StorePlatformPlanRequest;
use App\Http\Requests\Platform\UpdatePlatformPlanRequest;
use App\Services\Platform\PlanCatalogService;
use App\Services\Platform\PlanDiscontinuationService;
use App\Support\Platform\PlatformPlanDetails;
use App\Support\Platform\PlatformPlanDirectory;
use App\Support\Platform\PlatformPlanLocator;
use App\Support\Platform\PlatformPlanVersionHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

final class PlatformPlanController extends Controller
{
    public function __construct(
        private readonly PlatformPlanDirectory $directory,
        private readonly PlatformPlanDetails $details,
        private readonly PlatformPlanVersionHistory $history,
        private readonly PlatformPlanLocator $locator,
        private readonly PlanCatalogService $catalog,
        private readonly PlanDiscontinuationService $discontinuation,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $this->directory->filters($request);

        return Inertia::render('Platform/Plans/Index', [
            'plans' => $this->directory->paginate($request, $filters),
            'filters' => $filters,
            'options' => $this->directory->options(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Platform/Plans/Create');
    }

    public function store(StorePlatformPlanRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $plan = $this->catalog->create($data['name'], $data['key'], $data['description'] ?? null);
        } catch (RuntimeException $exception) {
            return Redirect::back()->withInput()->with('error', $exception->getMessage());
        }

        return Redirect::route('platform.plans.show', $plan->public_id)
            ->with('success', 'El plan '.$plan->name.' fue creado correctamente.');
    }

    public function show(string $plan): Response
    {
        return Inertia::render('Platform/Plans/Show', [
            'plan' => $this->details->find($plan),
            'versions' => $this->history->forPlan($plan),
        ]);
    }

    public function edit(string $plan): Response
    {
        return Inertia::render('Platform/Plans/Edit', [
            'plan' => $this->details->find($plan),
        ]);
    }

    public function update(UpdatePlatformPlanRequest $request, string $plan): RedirectResponse
    {
        $data = $request->validated();
        $record = $this->locator->plan($plan);

        try {
            $this->catalog->update($record, $data['name'], $data['description'] ?? null);
        } catch (RuntimeException $exception) {
            return Redirect::back()->withInput()->with('error', $exception->getMessage());
        }

        return Redirect::route('platform.plans.show', $record->public_id)
            ->with('success', 'El plan fue actualizado correctamente.');
    }

    public function discontinueForm(string $plan): Response|RedirectResponse
    {
        $record = $this->locator->plan($plan);

        if ($record->status === 'discontinued') {
            return Redirect::route('platform.plans.show', $record->public_id)
                ->with('error', 'El plan ya está descontinuado.');
        }

        return Inertia::render('Platform/Plans/Discontinue', [
            'plan' => $this->details->find($plan, false),
        ]);
    }

    public function discontinue(DiscontinuePlatformPlanRequest $request, string $plan): RedirectResponse
    {
        $record = $this->locator->plan($plan);

        try {
            $this->discontinuation->discontinuePlan(
                $record,
                (string) $request->validated('reason'),
            );
        } catch (RuntimeException $exception) {
            return Redirect::back()->withInput()->with('error', $exception->getMessage());
        }

        return Redirect::route('platform.plans.show', $record->public_id)
            ->with('success', 'El plan fue descontinuado y su historial quedó conservado.');
    }
}
