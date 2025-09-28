<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\TenantUser;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class TenantController extends Controller
{
    /**
     * Create a new tenant
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'subdomain' => 'required|string|min:3|max:50|regex:/^[a-z0-9-]+$/|unique:tenants,subdomain',
            'plan' => 'sometimes|in:basic,pro,enterprise',
        ]);

        DB::beginTransaction();
        
        try {
            // Create tenant
            $tenant = Tenant::create([
                'subdomain' => $validated['subdomain'],
                'name' => $validated['name'],
                'plan' => $validated['plan'] ?? 'basic',
                'status' => 'trial',
                'trial_ends_at' => now()->addDays(14),
                'settings' => $this->getDefaultTenantSettings(),
            ]);

            // Create tenant-user relationship
            TenantUser::create([
                'tenant_id' => $tenant->id,
                'user_id' => $user->id,
                'role' => 'owner',
                'permissions' => $this->getOwnerPermissions(),
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Tenant created successfully',
                'data' => $tenant
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Display the specified tenant
     */
    public function show(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        
        return response()->json(['data' => $tenant]);
    }

    /**
     * Update the specified tenant
     */
    public function update(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'custom_domain' => 'nullable|string|max:255',
            'settings' => 'sometimes|array',
            'plan' => 'sometimes|in:basic,pro,enterprise',
        ]);

        $tenant->update($validated);

        return response()->json([
            'message' => 'Tenant updated successfully',
            'data' => $tenant
        ]);
    }

    /**
     * Get tenant statistics
     */
    public function stats(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        
        $stats = [
            'total_products' => $tenant->products()->count(),
            'active_products' => $tenant->products()->active()->count(),
            'total_users' => $tenant->users()->count(),
            'plan' => $tenant->plan,
            'status' => $tenant->status,
            'trial_ends_at' => $tenant->trial_ends_at,
            'is_on_trial' => $tenant->isOnTrial(),
        ];

        return response()->json(['data' => $stats]);
    }

    /**
     * Get tenant settings
     */
    public function settings(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        
        return response()->json(['data' => $tenant->settings]);
    }

    /**
     * Update tenant settings
     */
    public function updateSettings(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        
        $validated = $request->validate([
            'theme' => 'sometimes|array',
            'payment_methods' => 'sometimes|array',
            'shipping_zones' => 'sometimes|array',
            'tax_settings' => 'sometimes|array',
            'features' => 'sometimes|array',
        ]);

        $currentSettings = $tenant->settings ?? [];
        $newSettings = array_merge($currentSettings, $validated);
        
        $tenant->update(['settings' => $newSettings]);

        return response()->json([
            'message' => 'Settings updated successfully',
            'data' => $tenant->settings
        ]);
    }

    /**
     * Get default tenant settings
     */
    private function getDefaultTenantSettings(): array
    {
        return [
            'theme' => [
                'primary_color' => '#3B82F6',
                'secondary_color' => '#6B7280',
                'logo' => null,
            ],
            'payment_methods' => [],
            'shipping_zones' => [],
            'tax_settings' => [
                'enabled' => false,
                'rate' => 0,
            ],
            'features' => [
                'analytics' => true,
                'inventory_tracking' => true,
                'customer_management' => true,
            ],
        ];
    }

    /**
     * Get owner permissions
     */
    private function getOwnerPermissions(): array
    {
        return [
            'tenant.manage',
            'billing.manage',
            'users.manage',
            'products.manage',
            'orders.manage',
            'analytics.view',
            'settings.manage',
        ];
    }
}
