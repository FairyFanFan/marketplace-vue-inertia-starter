<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Tenant;
use App\Models\TenantUser;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    /**
     * Register a new user
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'tenant_name' => 'required|string|max:255',
            'tenant_subdomain' => 'required|string|min:3|max:50|regex:/^[a-z0-9-]+$/|unique:tenants,subdomain',
        ]);

        DB::beginTransaction();
        
        try {
            // Create user
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);

            // Create tenant
            $tenant = Tenant::create([
                'subdomain' => $validated['tenant_subdomain'],
                'name' => $validated['tenant_name'],
                'plan' => 'basic',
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

            // Generate token
            $token = $user->createToken('auth-token')->plainTextToken;

            DB::commit();

            return response()->json([
                'message' => 'Registration successful',
                'user' => $user,
                'tenant' => $tenant,
                'token' => $token,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Login user
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (!Auth::attempt($validated)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $user = Auth::user();
        $token = $user->createToken('auth-token')->plainTextToken;

        // Get user's tenants
        $tenants = $user->tenants()->with('tenant')->get();

        return response()->json([
            'message' => 'Login successful',
            'user' => $user,
            'tenants' => $tenants,
            'token' => $token,
        ]);
    }

    /**
     * Logout user
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout successful'
        ]);
    }

    /**
     * Get current user info
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $tenants = $user->tenants()->with('tenant')->get();

        return response()->json([
            'user' => $user,
            'tenants' => $tenants,
        ]);
    }

    /**
     * Switch tenant context
     */
    public function switchTenant(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tenant_id' => 'required|exists:tenants,id',
        ]);

        $user = $request->user();
        $tenantUser = TenantUser::where('user_id', $user->id)
            ->where('tenant_id', $validated['tenant_id'])
            ->with('tenant')
            ->first();

        if (!$tenantUser) {
            return response()->json(['error' => 'Access denied to this tenant'], 403);
        }

        return response()->json([
            'message' => 'Tenant switched successfully',
            'tenant' => $tenantUser->tenant,
            'role' => $tenantUser->role,
            'permissions' => $tenantUser->permissions,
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
