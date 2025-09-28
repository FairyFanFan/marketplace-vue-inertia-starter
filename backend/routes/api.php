<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Store\ProductController as StoreProductController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes (no authentication required)
Route::get('/health', function () {
    return response()->json(['status' => 'ok', 'timestamp' => now()]);
});

// Authentication routes
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
    Route::get('/me', [AuthController::class, 'me'])->middleware('auth:sanctum');
    Route::post('/switch-tenant', [AuthController::class, 'switchTenant'])->middleware('auth:sanctum');
});

// Tenant management routes (authenticated users)
Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('/tenants', [TenantController::class, 'store']);
    Route::get('/tenants/{tenant}', [TenantController::class, 'show']);
    Route::put('/tenants/{tenant}', [TenantController::class, 'update']);
    Route::get('/tenants/{tenant}/stats', [TenantController::class, 'stats']);
    Route::get('/tenants/{tenant}/settings', [TenantController::class, 'settings']);
    Route::put('/tenants/{tenant}/settings', [TenantController::class, 'updateSettings']);
});

// Store routes (public access, tenant resolution required)
Route::prefix('store')->middleware(['tenant'])->group(function () {
    Route::get('/products', [StoreProductController::class, 'index']);
    Route::get('/products/featured', [StoreProductController::class, 'featured']);
    Route::get('/products/search', [StoreProductController::class, 'search']);
    Route::get('/products/{product}', [StoreProductController::class, 'show']);
});

// Admin routes (authentication and tenant resolution required)
Route::prefix('admin')->middleware(['auth:sanctum', 'tenant'])->group(function () {
    // Dashboard
    Route::get('/dashboard', function (Request $request) {
        $tenant = $request->attributes->get('tenant');
        
        $stats = [
            'total_products' => $tenant->products()->count(),
            'active_products' => $tenant->products()->active()->count(),
            'total_users' => $tenant->users()->count(),
            'total_orders' => 0, // Will be implemented in Phase 3
            'revenue' => 0, // Will be implemented in Phase 3
        ];
        
        return response()->json(['data' => $stats]);
    });
    
    // Product management
    Route::apiResource('products', AdminProductController::class);
    Route::post('/products/{product}/activate', [AdminProductController::class, 'activate']);
    Route::post('/products/{product}/deactivate', [AdminProductController::class, 'deactivate']);
    Route::post('/products/{product}/upload-image', [AdminProductController::class, 'uploadImage']);
    
    // User management
    Route::apiResource('users', AdminUserController::class);
    Route::post('/users/invite', [AdminUserController::class, 'invite']);
    
    // Tenant settings
    Route::get('/tenant', function (Request $request) {
        $tenant = $request->attributes->get('tenant');
        return response()->json(['data' => $tenant]);
    });
    
    Route::put('/tenant', function (Request $request) {
        $tenant = $request->attributes->get('tenant');
        
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'settings' => 'sometimes|array',
        ]);
        
        $tenant->update($validated);
        
        return response()->json([
            'message' => 'Tenant updated successfully',
            'data' => $tenant
        ]);
    });
});

// E-commerce routes (Phase 3)
Route::prefix('store')->middleware(['tenant'])->group(function () {
    // Cart management
    Route::get('/cart', [Store\CartController::class, 'show']);
    Route::post('/cart/add', [Store\CartController::class, 'addItem']);
    Route::put('/cart/items/{item}', [Store\CartController::class, 'updateItem']);
    Route::delete('/cart/items/{item}', [Store\CartController::class, 'removeItem']);
    Route::delete('/cart/clear', [Store\CartController::class, 'clear']);
    
    // Checkout process
    Route::get('/checkout/summary', [Store\CheckoutController::class, 'summary']);
    Route::post('/checkout/process', [Store\CheckoutController::class, 'process']);
});

// Admin e-commerce routes (Phase 3)
Route::prefix('admin')->middleware(['auth:sanctum', 'tenant'])->group(function () {
    // Order management
    Route::apiResource('orders', Admin\OrderController::class);
    Route::post('/orders/{order}/status', [Admin\OrderController::class, 'updateStatus']);
    Route::post('/orders/{order}/payment-status', [Admin\OrderController::class, 'updatePaymentStatus']);
    
    // Customer management
    Route::apiResource('customers', Admin\CustomerController::class);
    Route::get('/customers/{customer}/orders', [Admin\CustomerController::class, 'orders']);
});
