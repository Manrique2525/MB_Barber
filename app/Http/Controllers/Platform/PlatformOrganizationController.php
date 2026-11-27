<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\StorePlatformOrganizationRequest;
use App\Models\User;
use App\Services\Platform\PlatformOrganizationProvisioner;
use App\Support\Platform\PlatformOrganizationDetails;
use App\Support\Platform\PlatformOrganizationDirectory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

final class PlatformOrganizationController extends Controller
{
    public function __construct(
        private readonly PlatformOrganizationDirectory $directory,
        private readonly PlatformOrganizationProvisioner $provisioner,
        private readonly PlatformOrganizationDetails $details,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $this->directory->filters($request);

        return Inertia::render('Platform/Organizations/Index', [
            'organizations' => $this->directory->paginate($request, $filters),
            'filters' => $filters,
            'options' => $this->directory->options(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Platform/Organizations/Create');
    }

    public function show(string $tenant): Response
    {
        return Inertia::render('Platform/Organizations/Show', [
            'organization' => $this->details->find($tenant),
        ]);
    }

    public function store(StorePlatformOrganizationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $owner = User::query()
            ->where('email_normalized', $data['owner_email'])
            ->first();

        if ($owner === null) {
            throw ValidationException::withMessages([
                'owner_email' => 'No existe un usuario con ese correo electrónico.',
            ]);
        }

        try {
            $tenant = $this->provisioner->provision($data['name'], $data['slug'], $owner);
        } catch (ValidationException $exception) {
            return Redirect::back()->withInput()->withErrors($exception->errors());
        } catch (RuntimeException $exception) {
            return Redirect::back()->withInput()->with('error', $exception->getMessage());
        }

        return Redirect::route('platform.organizations.index')
            ->with('success', 'La organización '.$tenant->name.' fue creada correctamente.');
    }
}
