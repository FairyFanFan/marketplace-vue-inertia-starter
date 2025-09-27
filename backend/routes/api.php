<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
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

// Store routes (public access, tenant resolution required)
Route::prefix('store')->middleware(['tenant'])->group(function () {
    Route::get('/products', [StoreProductController::class, 'index']);
    Route::get('/products/featured', [StoreProductController::class, 'featured']);
    Route::get('/products/search', [StoreProductController::class, 'search']);
    Route::get('/products/{product}', [StoreProductController::class, 'show']);
});

// Admin routes (authentication and tenant resolution required)
Route::prefix('admin')->middleware(['auth:sanctum', 'tenant'])->group(function () {
    // Product management
    Route::apiResource('products', AdminProductController::class);
    Route::post('/products/{product}/activate', [AdminProductController::class, 'activate']);
    Route::post('/products/{product}/deactivate', [AdminProductController::class, 'deactivate']);
    
    // Dashboard
    Route::get('/dashboard', function (Request $request) {
        $tenant = $request->attributes->get('tenant');
        
        $stats = [
            'total_products' => $tenant->products()->count(),
            'active_products' => $tenant->products()->active()->count(),
            'total_orders' => 0, // Will be implemented in Phase 2
            'revenue' => 0, // Will be implemented in Phase 2
        ];
        
        return response()->json(['data' => $stats]);
    });
    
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

// Authentication routes
Route::post('/auth/register', function (Request $request) {
    // Will be implemented with proper authentication
    return response()->json(['message' => 'Registration endpoint - to be implemented']);
});

Route::post('/auth/login', function (Request $request) {
    // Will be implemented with proper authentication
    return response()->json(['message' => 'Login endpoint - to be implemented']);
});
