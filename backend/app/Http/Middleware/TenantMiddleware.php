<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Tenant;
use Symfony\Component\HttpFoundation\Response;

class TenantMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Get tenant from subdomain or custom domain
        $tenant = $this->resolveTenant($request);
        
        if (!$tenant) {
            return response()->json(['error' => 'Tenant not found'], 404);
        }

        // Check if tenant is active or on trial
        if (!$tenant->isActive() && !$tenant->isOnTrial()) {
            return response()->json(['error' => 'Tenant is suspended'], 403);
        }

        // Set tenant in request for use in controllers
        $request->attributes->set('tenant', $tenant);
        
        // Set tenant in app container for global access
        app()->instance('tenant', $tenant);

        return $next($request);
    }

    /**
     * Resolve tenant from request
     */
    private function resolveTenant(Request $request): ?Tenant
    {
        $host = $request->getHost();
        
        // Check for custom domain first
        $tenant = Tenant::where('custom_domain', $host)->first();
        
        if ($tenant) {
            return $tenant;
        }

        // Check for subdomain
        $subdomain = $this->extractSubdomain($host);
        
        if ($subdomain) {
            return Tenant::findBySubdomain($subdomain);
        }

        return null;
    }

    /**
     * Extract subdomain from host
     */
    private function extractSubdomain(string $host): ?string
    {
        $parts = explode('.', $host);
        
        // If we have more than 2 parts, the first part is likely the subdomain
        if (count($parts) > 2) {
            return $parts[0];
        }

        return null;
    }
}
