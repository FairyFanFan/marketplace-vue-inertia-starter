import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import apiClient from '@/api/client';

interface User {
  id: number;
  name: string;
  email: string;
  created_at: string;
  updated_at: string;
}

interface Tenant {
  id: number;
  subdomain: string;
  custom_domain?: string;
  name: string;
  plan: 'basic' | 'pro' | 'enterprise';
  status: 'active' | 'suspended' | 'trial';
  trial_ends_at?: string;
  settings: any;
}

interface TenantUser {
  id: number;
  tenant_id: number;
  user_id: number;
  role: 'owner' | 'admin' | 'staff' | 'viewer';
  permissions: string[];
  tenant: Tenant;
}

export const useAuthStore = defineStore('auth', () => {
  const user = ref<User | null>(null);
  const token = ref<string | null>(null);
  const tenants = ref<TenantUser[]>([]);
  const currentTenant = ref<Tenant | null>(null);
  const loading = ref(false);

  const isAuthenticated = computed(() => !!token.value && !!user.value);
  const isOwner = computed(() => {
    if (!currentTenant.value) return false;
    const tenantUser = tenants.value.find(t => t.tenant_id === currentTenant.value?.id);
    return tenantUser?.role === 'owner';
  });

  const hasPermission = (permission: string) => {
    if (!currentTenant.value) return false;
    const tenantUser = tenants.value.find(t => t.tenant_id === currentTenant.value?.id);
    return tenantUser?.permissions?.includes(permission) || false;
  };

  const login = async (email: string, password: string) => {
    loading.value = true;
    try {
      const response = await apiClient.post('/auth/login', {
        email,
        password,
      });

      const { user: userData, token: authToken, tenants: userTenants } = response.data;
      
      user.value = userData;
      token.value = authToken;
      tenants.value = userTenants;

      // Store in localStorage
      localStorage.setItem('auth_token', authToken);
      localStorage.setItem('user', JSON.stringify(userData));
      localStorage.setItem('tenants', JSON.stringify(userTenants));

      return response.data;
    } catch (error) {
      throw error;
    } finally {
      loading.value = false;
    }
  };

  const register = async (userData: {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
    tenant_name: string;
    tenant_subdomain: string;
  }) => {
    loading.value = true;
    try {
      const response = await apiClient.post('/auth/register', userData);

      const { user: newUser, token: authToken, tenant } = response.data;
      
      user.value = newUser;
      token.value = authToken;
      tenants.value = [{
        id: 0,
        tenant_id: tenant.id,
        user_id: newUser.id,
        role: 'owner',
        permissions: ['tenant.manage', 'billing.manage', 'users.manage', 'products.manage', 'orders.manage', 'analytics.view', 'settings.manage'],
        tenant: tenant
      }];
      currentTenant.value = tenant;

      // Store in localStorage
      localStorage.setItem('auth_token', authToken);
      localStorage.setItem('user', JSON.stringify(newUser));
      localStorage.setItem('tenants', JSON.stringify(tenants.value));
      localStorage.setItem('current_tenant', JSON.stringify(tenant));

      return response.data;
    } catch (error) {
      throw error;
    } finally {
      loading.value = false;
    }
  };

  const logout = async () => {
    try {
      if (token.value) {
        await apiClient.post('/auth/logout');
      }
    } catch (error) {
      console.error('Logout error:', error);
    } finally {
      // Clear all data
      user.value = null;
      token.value = null;
      tenants.value = [];
      currentTenant.value = null;

      // Clear localStorage
      localStorage.removeItem('auth_token');
      localStorage.removeItem('user');
      localStorage.removeItem('tenants');
      localStorage.removeItem('current_tenant');
    }
  };

  const switchTenant = async (tenantId: number) => {
    try {
      const response = await apiClient.post('/auth/switch-tenant', {
        tenant_id: tenantId,
      });

      const { tenant } = response.data;
      currentTenant.value = tenant;

      localStorage.setItem('current_tenant', JSON.stringify(tenant));

      return tenant;
    } catch (error) {
      throw error;
    }
  };

  const initializeAuth = () => {
    const storedToken = localStorage.getItem('auth_token');
    const storedUser = localStorage.getItem('user');
    const storedTenants = localStorage.getItem('tenants');
    const storedCurrentTenant = localStorage.getItem('current_tenant');

    if (storedToken && storedUser) {
      token.value = storedToken;
      user.value = JSON.parse(storedUser);
      
      if (storedTenants) {
        tenants.value = JSON.parse(storedTenants);
      }
      
      if (storedCurrentTenant) {
        currentTenant.value = JSON.parse(storedCurrentTenant);
      }
    }
  };

  return {
    user,
    token,
    tenants,
    currentTenant,
    loading,
    isAuthenticated,
    isOwner,
    hasPermission,
    login,
    register,
    logout,
    switchTenant,
    initializeAuth,
  };
});
