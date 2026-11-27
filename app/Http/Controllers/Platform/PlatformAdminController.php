<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Support\Platform\PlatformAdminDetails;
use App\Support\Platform\PlatformAdminDirectory;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformAdminController extends Controller
{
    public function __construct(
        private readonly PlatformAdminDirectory $directory,
        private readonly PlatformAdminDetails $details,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $this->directory->filters($request);

        return Inertia::render('Platform/Admins/Index', [
            'admins' => $this->directory->paginate($request, $filters),
            'filters' => $filters,
            'options' => $this->directory->options(),
        ]);
    }

    public function show(string $platformAdmin): Response
    {
        return Inertia::render('Platform/Admins/Show', [
            'admin' => $this->details->find($platformAdmin),
        ]);
    }
}
