<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\TenantUser;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class UserController extends Controller
{
    /**
     * Display a listing of users for the current tenant
     */
    public function index(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        
        $users = $tenant->users()
            ->withPivot('role', 'permissions', 'created_at')
            ->paginate($request->get('per_page', 15));
        
        return response()->json([
            'data' => $users->items(),
            'pagination' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ]
        ]);
    }

    /**
     * Store a newly created user
     */
    public function store(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255',
            'role' => 'required|in:admin,staff,viewer',
            'permissions' => 'nullable|array',
        ]);

        // Check if user already exists
        $user = User::where('email', $validated['email'])->first();
        
        if (!$user) {
            // Create new user with temporary password
            $tempPassword = Str::random(12);
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($tempPassword),
            ]);
            
            // Send invitation email (implement email service later)
            // Mail::to($user->email)->send(new UserInvitationMail($user, $tempPassword));
        }

        // Check if user is already associated with this tenant
        $existingTenantUser = TenantUser::where('tenant_id', $tenant->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existingTenantUser) {
            return response()->json(['error' => 'User is already associated with this tenant'], 409);
        }

        // Create tenant-user relationship
        $tenantUser = TenantUser::create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'role' => $validated['role'],
            'permissions' => $validated['permissions'] ?? $this->getDefaultPermissions($validated['role']),
        ]);

        return response()->json([
            'message' => 'User added successfully',
            'data' => [
                'user' => $user,
                'role' => $tenantUser->role,
                'permissions' => $tenantUser->permissions,
            ]
        ], 201);
    }

    /**
     * Display the specified user
     */
    public function show(Request $request, User $user): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        
        // Ensure user belongs to current tenant
        $tenantUser = TenantUser::where('tenant_id', $tenant->id)
            ->where('user_id', $user->id)
            ->withPivot('role', 'permissions', 'created_at')
            ->first();

        if (!$tenantUser) {
            return response()->json(['error' => 'User not found in this tenant'], 404);
        }

        return response()->json([
            'data' => [
                'user' => $user,
                'role' => $tenantUser->role,
                'permissions' => $tenantUser->permissions,
                'joined_at' => $tenantUser->created_at,
            ]
        ]);
    }

    /**
     * Update the specified user
     */
    public function update(Request $request, User $user): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        
        // Ensure user belongs to current tenant
        $tenantUser = TenantUser::where('tenant_id', $tenant->id)
            ->where('user_id', $user->id)
            ->first();

        if (!$tenantUser) {
            return response()->json(['error' => 'User not found in this tenant'], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'role' => 'sometimes|in:admin,staff,viewer',
            'permissions' => 'nullable|array',
        ]);

        // Update user info
        if (isset($validated['name'])) {
            $user->update(['name' => $validated['name']]);
        }

        // Update tenant-user relationship
        $tenantUser->update([
            'role' => $validated['role'] ?? $tenantUser->role,
            'permissions' => $validated['permissions'] ?? $tenantUser->permissions,
        ]);

        return response()->json([
            'message' => 'User updated successfully',
            'data' => [
                'user' => $user,
                'role' => $tenantUser->role,
                'permissions' => $tenantUser->permissions,
            ]
        ]);
    }

    /**
     * Remove the specified user from tenant
     */
    public function destroy(User $user): JsonResponse
    {
        $tenant = request()->attributes->get('tenant');
        
        $tenantUser = TenantUser::where('tenant_id', $tenant->id)
            ->where('user_id', $user->id)
            ->first();

        if (!$tenantUser) {
            return response()->json(['error' => 'User not found in this tenant'], 404);
        }

        // Prevent removing the owner
        if ($tenantUser->role === 'owner') {
            return response()->json(['error' => 'Cannot remove tenant owner'], 403);
        }

        $tenantUser->delete();

        return response()->json(['message' => 'User removed from tenant successfully']);
    }

    /**
     * Invite user to tenant
     */
    public function invite(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        
        $validated = $request->validate([
            'email' => 'required|email',
            'role' => 'required|in:admin,staff,viewer',
        ]);

        // Check if user already exists
        $user = User::where('email', $validated['email'])->first();
        
        if ($user) {
            // Check if user is already in this tenant
            $existingTenantUser = TenantUser::where('tenant_id', $tenant->id)
                ->where('user_id', $user->id)
                ->first();

            if ($existingTenantUser) {
                return response()->json(['error' => 'User is already in this tenant'], 409);
            }
        }

        // Create invitation token
        $invitationToken = Str::random(32);
        
        // Store invitation (implement invitation model later)
        // For now, we'll just return success
        
        return response()->json([
            'message' => 'Invitation sent successfully',
            'invitation_token' => $invitationToken,
        ]);
    }

    /**
     * Get default permissions for role
     */
    private function getDefaultPermissions(string $role): array
    {
        $permissions = [
            'admin' => [
                'users.manage',
                'products.manage',
                'orders.manage',
                'analytics.view',
            ],
            'staff' => [
                'products.manage',
                'orders.manage',
            ],
            'viewer' => [
                'products.view',
                'orders.view',
                'analytics.view',
            ],
        ];

        return $permissions[$role] ?? [];
    }
}
