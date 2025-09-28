<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the tenants associated with this user
     */
    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'tenant_users')
                    ->withPivot('role', 'permissions')
                    ->withTimestamps();
    }

    /**
     * Check if user has access to tenant
     */
    public function hasAccessToTenant(Tenant $tenant): bool
    {
        return $this->tenants()->where('tenant_id', $tenant->id)->exists();
    }

    /**
     * Get user's role in tenant
     */
    public function getRoleInTenant(Tenant $tenant): ?string
    {
        $tenantUser = $this->tenants()->where('tenant_id', $tenant->id)->first();
        return $tenantUser ? $tenantUser->pivot->role : null;
    }

    /**
     * Get user's permissions in tenant
     */
    public function getPermissionsInTenant(Tenant $tenant): array
    {
        $tenantUser = $this->tenants()->where('tenant_id', $tenant->id)->first();
        return $tenantUser ? $tenantUser->pivot->permissions : [];
    }

    /**
     * Check if user has permission in tenant
     */
    public function hasPermissionInTenant(Tenant $tenant, string $permission): bool
    {
        $permissions = $this->getPermissionsInTenant($tenant);
        return in_array($permission, $permissions);
    }
}
