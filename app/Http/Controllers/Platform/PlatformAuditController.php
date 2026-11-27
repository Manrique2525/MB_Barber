<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Support\Platform\PlatformAuditDirectory;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformAuditController extends Controller
{
    public function __construct(private readonly PlatformAuditDirectory $directory) {}

    public function index(Request $request): Response
    {
        $filters = $this->directory->filters($request);

        return Inertia::render('Platform/Audit/Index', [
            'events' => $this->directory->paginate($request, $filters),
            'filters' => $filters,
            'options' => $this->directory->options(),
        ]);
    }
}
