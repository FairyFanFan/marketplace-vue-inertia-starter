# Phase 2: Core Features - Business Logic Documentation

## Overview

This document outlines the detailed business logic implementation for Phase 2 of the Shopify Clone project. Phase 2 focuses on authentication, tenant management, user management, and enhanced product management with image upload capabilities.

## Business Requirements

### 1. Authentication System

#### User Registration & Onboarding
- **User Registration**: Users can register with email/password
- **Tenant Creation**: Each registration creates a new tenant automatically
- **Trial Period**: 14-day trial period for new tenants
- **Owner Role**: First user becomes tenant owner with full permissions

#### Business Rules
```typescript
interface AuthBusinessRules {
  registration: {
    requiredFields: ['name', 'email', 'password', 'tenant_name', 'tenant_subdomain'];
    passwordMinLength: 8;
    subdomainValidation: {
      minLength: 3;
      maxLength: 50;
      pattern: '^[a-z0-9-]+$';
      reservedWords: ['www', 'api', 'admin', 'app'];
    };
  };
  
  trial: {
    duration: 14; // days
    features: ['basic_products', 'basic_orders', 'basic_analytics'];
    limitations: {
      maxProducts: 10;
      maxUsers: 2;
      maxOrders: 50;
    };
  };
}
```

### 2. User Management System

#### Role-Based Access Control (RBAC)
- **Owner**: Full access to tenant, billing, settings, user management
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
    'analytics.view',
    'settings.manage'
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

### 3. Enhanced Product Management

#### Product Image Management
- **Image Upload**: Support for multiple product images
- **Image Validation**: JPEG, PNG, JPG, GIF formats, max 2MB
- **Storage**: Organized by tenant ID in storage/app/public/products/
- **Image Ordering**: Primary image selection and reordering

#### Business Rules
```typescript
interface ProductImageRules {
  validation: {
    formats: ['jpeg', 'png', 'jpg', 'gif'];
    maxSize: 2048; // KB
    maxImages: 10; // per product
  };
  
  storage: {
    path: 'products/{tenant_id}/';
    publicAccess: true;
    cdn: false; // Future enhancement
  };
}
```

## Technical Implementation

### 1. Authentication Flow

#### Registration Process
```php
public function register(Request $request): JsonResponse
{
    // 1. Validate input data
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|string|email|max:255|unique:users',
        'password' => 'required|string|min:8|confirmed',
        'tenant_name' => 'required|string|max:255',
        'tenant_subdomain' => 'required|string|min:3|max:50|regex:/^[a-z0-9-]+$/|unique:tenants,subdomain',
    ]);

    DB::beginTransaction();
    
    try {
        // 2. Create user
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        // 3. Create tenant with trial period
        $tenant = Tenant::create([
            'subdomain' => $validated['tenant_subdomain'],
            'name' => $validated['tenant_name'],
            'plan' => 'basic',
            'status' => 'trial',
            'trial_ends_at' => now()->addDays(14),
            'settings' => $this->getDefaultTenantSettings(),
        ]);

        // 4. Create tenant-user relationship
        TenantUser::create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'role' => 'owner',
            'permissions' => $this->getOwnerPermissions(),
        ]);

        // 5. Generate authentication token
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
```

#### Login Process
```php
public function login(Request $request): JsonResponse
{
    // 1. Validate credentials
    $validated = $request->validate([
        'email' => 'required|email',
        'password' => 'required',
    ]);

    // 2. Authenticate user
    if (!Auth::attempt($validated)) {
        throw ValidationException::withMessages([
            'email' => ['The provided credentials are incorrect.'],
        ]);
    }

    // 3. Generate token
    $user = Auth::user();
    $token = $user->createToken('auth-token')->plainTextToken;

    // 4. Get user's tenants
    $tenants = $user->tenants()->with('tenant')->get();

    return response()->json([
        'message' => 'Login successful',
        'user' => $user,
        'tenants' => $tenants,
        'token' => $token,
    ]);
}
```

### 2. User Management System

#### User Invitation Process
```php
public function invite(Request $request): JsonResponse
{
    $tenant = $request->attributes->get('tenant');
    
    $validated = $request->validate([
        'email' => 'required|email',
        'role' => 'required|in:admin,staff,viewer',
    ]);

    // 1. Check if user already exists
    $user = User::where('email', $validated['email'])->first();
    
    if ($user) {
        // 2. Check if user is already in this tenant
        $existingTenantUser = TenantUser::where('tenant_id', $tenant->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existingTenantUser) {
            return response()->json(['error' => 'User is already in this tenant'], 409);
        }
    }

    // 3. Create invitation token
    $invitationToken = Str::random(32);
    
    // 4. Store invitation (implement invitation model later)
    // For now, we'll just return success
    
    return response()->json([
        'message' => 'Invitation sent successfully',
        'invitation_token' => $invitationToken,
    ]);
}
```

#### Role Management
```php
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
```

### 3. Product Image Management

#### Image Upload Process
```php
public function uploadImage(Request $request, Product $product): JsonResponse
{
    $tenant = $request->attributes->get('tenant');
    
    // Ensure product belongs to current tenant
    if ($product->tenant_id !== $tenant->id) {
        return response()->json(['error' => 'Product not found'], 404);
    }
    
    $validated = $request->validate([
        'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
    ]);
    
    // Store image in tenant-specific directory
    $imagePath = $request->file('image')->store('products/' . $tenant->id, 'public');
    
    // Update product images array
    $currentImages = $product->images ?? [];
    $currentImages[] = $imagePath;
    
    $product->update(['images' => $currentImages]);
    
    return response()->json([
        'message' => 'Image uploaded successfully',
        'image_path' => $imagePath,
        'images' => $product->images
    ]);
}
```

#### Image Management
```php
public function removeImage(Request $request, Product $product): JsonResponse
{
    $tenant = $request->attributes->get('tenant');
    
    // Ensure product belongs to current tenant
    if ($product->tenant_id !== $tenant->id) {
        return response()->json(['error' => 'Product not found'], 404);
    }
    
    $validated = $request->validate([
        'image_path' => 'required|string',
    ]);
    
    // Remove image from array
    $currentImages = $product->images ?? [];
    $updatedImages = array_filter($currentImages, function($path) use ($validated) {
        return $path !== $validated['image_path'];
    });
    
    $product->update(['images' => array_values($updatedImages)]);
    
    return response()->json([
        'message' => 'Image removed successfully',
        'images' => $product->images
    ]);
}
```

## API Endpoints

### Authentication Endpoints
```
POST /api/auth/register
POST /api/auth/login
POST /api/auth/logout
GET  /api/auth/me
POST /api/auth/switch-tenant
```

### Tenant Management Endpoints
```
POST /api/tenants
GET  /api/tenants/{tenant}
PUT  /api/tenants/{tenant}
GET  /api/tenants/{tenant}/stats
GET  /api/tenants/{tenant}/settings
PUT  /api/tenants/{tenant}/settings
```

### User Management Endpoints
```
GET    /api/admin/users
POST   /api/admin/users
GET    /api/admin/users/{user}
PUT    /api/admin/users/{user}
DELETE /api/admin/users/{user}
POST   /api/admin/users/invite
```

### Product Management Endpoints
```
GET    /api/admin/products
POST   /api/admin/products
GET    /api/admin/products/{product}
PUT    /api/admin/products/{product}
DELETE /api/admin/products/{product}
POST   /api/admin/products/{product}/activate
POST   /api/admin/products/{product}/deactivate
POST   /api/admin/products/{product}/upload-image
POST   /api/admin/products/{product}/remove-image
```

### Store Endpoints
```
GET /api/store/products
GET /api/store/products/featured
GET /api/store/products/search
GET /api/store/products/{product}
```

## Security Considerations

### 1. Authentication Security
- **Token-based Authentication**: Laravel Sanctum for API authentication
- **Password Hashing**: Bcrypt hashing for passwords
- **Token Expiration**: Configurable token expiration
- **Rate Limiting**: API rate limiting for authentication endpoints

### 2. Authorization Security
- **Role-based Access**: Strict role-based access control
- **Permission Checking**: Permission validation for all actions
- **Tenant Isolation**: Complete data isolation between tenants
- **Resource Ownership**: Users can only access their tenant's resources

### 3. Data Security
- **Input Validation**: Comprehensive input validation
- **SQL Injection Prevention**: Eloquent ORM protection
- **XSS Prevention**: Output escaping and validation
- **File Upload Security**: Image validation and secure storage

## Performance Considerations

### 1. Database Optimization
- **Proper Indexing**: Indexes on tenant_id, user_id, and foreign keys
- **Query Optimization**: Efficient queries with proper relationships
- **Connection Pooling**: Database connection optimization

### 2. File Storage
- **Organized Storage**: Tenant-specific file organization
- **Image Optimization**: Future image compression and resizing
- **CDN Integration**: Future CDN integration for static assets

### 3. Caching Strategy
- **User Permissions**: Cache user permissions per session
- **Tenant Settings**: Cache tenant settings
- **Product Images**: Cache image URLs and metadata

## Testing Strategy

### 1. Unit Tests
- **Authentication Tests**: Login, registration, token validation
- **Authorization Tests**: Role and permission validation
- **Product Tests**: CRUD operations, image management
- **User Management Tests**: User invitation, role changes

### 2. Integration Tests
- **API Endpoint Tests**: All API endpoints with proper authentication
- **Database Tests**: Multi-tenant data isolation
- **File Upload Tests**: Image upload and management

### 3. End-to-End Tests
- **User Workflows**: Complete user registration and onboarding
- **Admin Workflows**: Product management, user management
- **Store Workflows**: Public product browsing

## Deployment Considerations

### 1. Environment Setup
- **Database Configuration**: Multi-tenant database setup
- **File Storage**: Public storage configuration
- **Authentication**: Sanctum configuration
- **Middleware**: Tenant and authentication middleware

### 2. Security Configuration
- **CORS Settings**: Proper CORS configuration
- **Rate Limiting**: API rate limiting setup
- **File Permissions**: Secure file storage permissions
- **SSL Configuration**: HTTPS enforcement

### 3. Monitoring
- **Authentication Monitoring**: Login attempts, failed authentications
- **Performance Monitoring**: API response times, database queries
- **Error Tracking**: Comprehensive error logging and tracking

## Success Metrics

### 1. Technical Metrics
- **Authentication Success Rate**: >99% successful logins
- **API Response Time**: <200ms average response time
- **File Upload Success**: >99% successful image uploads
- **Database Performance**: <100ms average query time

### 2. Business Metrics
- **User Registration**: Successful user onboarding rate
- **Tenant Creation**: Successful tenant setup rate
- **User Adoption**: Active user engagement
- **Feature Usage**: Product management feature adoption

## Risk Mitigation

### 1. Security Risks
- **Authentication Bypass**: Comprehensive authentication testing
- **Authorization Bypass**: Role and permission validation
- **Data Leakage**: Tenant isolation verification
- **File Upload Attacks**: Image validation and scanning

### 2. Performance Risks
- **Database Bottlenecks**: Query optimization and indexing
- **File Storage Issues**: Storage monitoring and optimization
- **API Rate Limits**: Proper rate limiting implementation
- **Memory Usage**: Efficient data handling and caching

---

**Document Version**: 1.0  
**Last Updated**: January 2025  
**Phase**: Core Features (Phase 2)
