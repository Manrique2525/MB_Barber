<?php

namespace App\Http\Middleware\Customer;

use App\Models\Customer;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        app(TenantContext::class)->clear();

        $user = Auth::guard('customer')->user();

        if ($user === null) {
            return redirect()->route('customer.login');
        }

        $hasProfile = Customer::query()
            ->withoutGlobalScope('tenant')
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->exists();

        if (! $hasProfile) {
            Auth::guard('customer')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('customer.login')
                ->with('error', 'Tu cuenta no tiene un perfil de cliente activo.');
        }

        return $next($request);
    }
}
