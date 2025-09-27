# Phase 1: Foundation Architecture - Business Logic Documentation

## Overview

This document outlines the detailed business logic implementation for Phase 1 of the Shopify Clone project. Phase 1 focuses on establishing the foundation architecture with multi-tenant support, basic authentication, and core data models.

## Business Requirements

### 1. Multi-Tenant Architecture

#### Tenant Management
- **Tenant Creation**: Each merchant can create their own store with a unique subdomain
- **Subdomain Resolution**: System resolves tenant based on subdomain (e.g., mystore.platform.com)
- **Custom Domain Support**: Tenants can use their own domains (e.g., mystore.com)
- **Tenant Isolation**: Complete data isolation between tenants
- **Tenant Status Management**: Support for active, suspended, and trial statuses

#### Business Rules
```typescript
interface TenantBusinessRules {
  // Subdomain validation
  subdomain: {
    minLength: 3;
    maxLength: 50;
    allowedCharacters: 'a-z0-9-';
    reservedWords: ['www', 'api', 'admin', 'app'];
  };
  
  // Trial period
  trial: {
    duration: 14; // days
    features: ['basic_products', 'basic_orders'];
    limitations: {
      maxProducts: 10;
      maxOrders: 50;
    };
  };
  
  // Plan restrictions
  plans: {
    basic: {
      maxProducts: 100;
      maxOrders: 1000;
      features: ['basic_analytics', 'email_support'];
    };
    pro: {
      maxProducts: 1000;
      maxOrders: 10000;
      features: ['advanced_analytics', 'priority_support', 'custom_themes'];
    };
    enterprise: {
      maxProducts: -1; // unlimited
      maxOrders: -1; // unlimited
      features: ['all_features', 'dedicated_support', 'custom_integrations'];
    };
  };
}
```

### 2. User Authentication & Authorization

#### User Roles
- **Owner**: Full access to tenant, billing, settings
- **Admin**: Full access except billing and tenant deletion
- **Staff**: Product and order management
- **Viewer**: Read-only access

#### Permission System
```typescript
interface PermissionSystem {
  owner: [
    'tenant.manage',
    'billing.manage',
    'users.manage',
    'products.manage',
    'orders.manage',
    'analytics.view'
  ];
  admin: [
    'users.manage',
    'products.manage',
    'orders.manage',
    'analytics.view'
  ];
  staff: [
    'products.manage',
    'orders.manage'
  ];
  viewer: [
    'products.view',
    'orders.view',
    'analytics.view'
  ];
}
```

### 3. Product Management

#### Product Lifecycle
1. **Draft**: Initial creation state
2. **Active**: Available for purchase
3. **Inactive**: Temporarily unavailable

#### Product Business Rules
```typescript
interface ProductBusinessRules {
  // Required fields
  required: ['name', 'price'];
  
  // Validation rules
  validation: {
    name: {
      minLength: 1;
      maxLength: 255;
    };
    price: {
      min: 0.01;
      max: 999999.99;
      precision: 2;
    };
    inventory: {
      min: 0;
      max: 999999;
    };
    sku: {
      format: 'alphanumeric';
      maxLength: 50;
      unique: true; // within tenant
    };
  };
  
  // Status transitions
  statusTransitions: {
    draft: ['active', 'inactive'];
    active: ['inactive', 'draft'];
    inactive: ['active', 'draft'];
  };
}
```

## Technical Implementation

### 1. Database Schema Design

#### Tenants Table
```sql
CREATE TABLE tenants (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    subdomain VARCHAR(50) UNIQUE NOT NULL,
    custom_domain VARCHAR(255) NULL,
    name VARCHAR(255) NOT NULL,
    plan ENUM('basic', 'pro', 'enterprise') DEFAULT 'basic',
    settings JSON NULL,
    status ENUM('active', 'suspended', 'trial') DEFAULT 'trial',
    trial_ends_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_subdomain_status (subdomain, status),
    INDEX idx_custom_domain (custom_domain)
);
```

#### Tenant Users Table
```sql
CREATE TABLE tenant_users (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    tenant_id BIGINT NOT NULL,
    user_id BIGINT NOT NULL,
    role ENUM('owner', 'admin', 'staff', 'viewer') DEFAULT 'staff',
    permissions JSON NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    UNIQUE KEY unique_tenant_user (tenant_id, user_id),
    INDEX idx_tenant_role (tenant_id, role),
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

#### Products Table
```sql
CREATE TABLE products (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    tenant_id BIGINT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    price DECIMAL(10,2) NOT NULL,
    inventory INT DEFAULT 0,
    sku VARCHAR(50) NULL,
    images JSON NULL,
    attributes JSON NULL,
    status ENUM('active', 'inactive', 'draft') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_tenant_status (tenant_id, status),
    INDEX idx_tenant_sku (tenant_id, sku),
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
);
```

### 2. Middleware Implementation

#### Tenant Resolution Logic
```php
class TenantMiddleware {
    public function handle(Request $request, Closure $next): Response {
        // 1. Extract subdomain from host
        $subdomain = $this->extractSubdomain($request->getHost());
        
        // 2. Find tenant by subdomain or custom domain
        $tenant = $this->resolveTenant($request);
        
        // 3. Validate tenant status
        if (!$this->isTenantAccessible($tenant)) {
            return $this->handleTenantError($tenant);
        }
        
        // 4. Set tenant in request context
        $request->attributes->set('tenant', $tenant);
        app()->instance('tenant', $tenant);
        
        return $next($request);
    }
}
```

### 3. API Endpoints Design

#### Admin API Routes
```php
// Tenant Management
Route::prefix('admin')->middleware(['auth', 'tenant'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/tenant/settings', [TenantController::class, 'show']);
    Route::put('/tenant/settings', [TenantController::class, 'update']);
    
    // Product Management
    Route::apiResource('products', ProductController::class);
    Route::post('/products/{product}/activate', [ProductController::class, 'activate']);
    Route::post('/products/{product}/deactivate', [ProductController::class, 'deactivate']);
    
    // User Management
    Route::apiResource('users', UserController::class);
    Route::post('/users/{user}/invite', [UserController::class, 'invite']);
});
```

#### Store API Routes
```php
// Public Store API
Route::prefix('store')->middleware(['tenant'])->group(function () {
    Route::get('/products', [Store\ProductController::class, 'index']);
    Route::get('/products/{product}', [Store\ProductController::class, 'show']);
    Route::get('/categories', [Store\CategoryController::class, 'index']);
});
```

### 4. Business Logic Services

#### Tenant Service
```php
class TenantService {
    public function createTenant(array $data): Tenant {
        // 1. Validate subdomain availability
        $this->validateSubdomain($data['subdomain']);
        
        // 2. Create tenant with trial period
        $tenant = Tenant::create([
            'subdomain' => $data['subdomain'],
            'name' => $data['name'],
            'plan' => 'basic',
            'status' => 'trial',
            'trial_ends_at' => now()->addDays(14),
            'settings' => $this->getDefaultSettings()
        ]);
        
        // 3. Create owner relationship
        $tenant->users()->attach(auth()->id(), [
            'role' => 'owner',
            'permissions' => $this->getOwnerPermissions()
        ]);
        
        return $tenant;
    }
    
    public function validateSubdomain(string $subdomain): bool {
        // Check format
        if (!preg_match('/^[a-z0-9-]{3,50}$/', $subdomain)) {
            throw new ValidationException('Invalid subdomain format');
        }
        
        // Check reserved words
        $reserved = ['www', 'api', 'admin', 'app'];
        if (in_array($subdomain, $reserved)) {
            throw new ValidationException('Subdomain is reserved');
        }
        
        // Check availability
        if (Tenant::where('subdomain', $subdomain)->exists()) {
            throw new ValidationException('Subdomain already taken');
        }
        
        return true;
    }
}
```

#### Product Service
```php
class ProductService {
    public function createProduct(array $data): Product {
        $tenant = app('tenant');
        
        // 1. Validate plan limits
        $this->validatePlanLimits($tenant, 'products');
        
        // 2. Generate SKU if not provided
        if (empty($data['sku'])) {
            $data['sku'] = $this->generateSku($tenant);
        }
        
        // 3. Create product
        $product = $tenant->products()->create([
            'name' => $data['name'],
            'description' => $data['description'],
            'price' => $data['price'],
            'inventory' => $data['inventory'] ?? 0,
            'sku' => $data['sku'],
            'images' => $data['images'] ?? [],
            'attributes' => $data['attributes'] ?? [],
            'status' => 'draft'
        ]);
        
        return $product;
    }
    
    public function validatePlanLimits(Tenant $tenant, string $resource): void {
        $planLimits = $this->getPlanLimits($tenant->plan);
        
        if ($planLimits[$resource] === -1) {
            return; // Unlimited
        }
        
        $currentCount = $this->getCurrentCount($tenant, $resource);
        
        if ($currentCount >= $planLimits[$resource]) {
            throw new PlanLimitException("Plan limit exceeded for {$resource}");
        }
    }
}
```

## Data Flow Diagrams

### 1. Tenant Resolution Flow
```
Request → TenantMiddleware → Extract Subdomain → Find Tenant → Validate Status → Set Context → Continue
```

### 2. Product Creation Flow
```
Admin Request → Auth Check → Tenant Check → Plan Validation → Product Creation → Response
```

### 3. Store Access Flow
```
Public Request → Tenant Resolution → Product Query → Format Response → Return
```

## Error Handling

### 1. Tenant Errors
- **Tenant Not Found**: 404 with message "Store not found"
- **Tenant Suspended**: 403 with message "Store is currently unavailable"
- **Trial Expired**: 403 with message "Trial period has expired"

### 2. Authorization Errors
- **Insufficient Permissions**: 403 with specific permission required
- **Plan Limits Exceeded**: 402 with upgrade suggestion
- **Resource Not Found**: 404 with resource type

### 3. Validation Errors
- **Invalid Data**: 422 with field-specific errors
- **Duplicate Resource**: 409 with conflict details
- **Business Rule Violation**: 400 with rule explanation

## Security Considerations

### 1. Data Isolation
- All queries must include tenant_id filter
- Middleware ensures tenant context is set
- Models use tenant scoping

### 2. Input Validation
- All inputs validated against business rules
- SQL injection prevention through Eloquent ORM
- XSS prevention through output escaping

### 3. Authentication
- JWT tokens for API authentication
- Role-based access control
- Session management for web interface

## Performance Considerations

### 1. Database Optimization
- Proper indexing on tenant_id columns
- Query optimization for tenant-scoped data
- Connection pooling for multi-tenant queries

### 2. Caching Strategy
- Tenant settings cached in Redis
- Product listings cached with TTL
- User permissions cached per session

### 3. Scalability
- Horizontal scaling with tenant-aware load balancing
- Database sharding by tenant_id
- CDN for static assets

## Testing Strategy

### 1. Unit Tests
- Model business logic
- Service layer methods
- Middleware functionality

### 2. Integration Tests
- API endpoint responses
- Database interactions
- Authentication flows

### 3. End-to-End Tests
- Complete user workflows
- Multi-tenant scenarios
- Error handling paths

## Deployment Considerations

### 1. Environment Setup
- Database migrations for schema changes
- Environment-specific configurations
- SSL certificates for custom domains

### 2. Monitoring
- Tenant-specific metrics
- Performance monitoring
- Error tracking and alerting

### 3. Backup Strategy
- Tenant-aware backup procedures
- Data recovery processes
- Disaster recovery planning

---

**Document Version**: 1.0  
**Last Updated**: January 2025  
**Phase**: Foundation Architecture (Phase 1)
