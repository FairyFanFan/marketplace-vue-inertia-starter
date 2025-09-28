<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CartController extends Controller
{
    /**
     * Get or create cart
     */
    public function show(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        $sessionId = $request->get('session_id');
        
        $cart = $this->getOrCreateCart($tenant, $sessionId);
        
        return response()->json([
            'data' => [
                'cart' => $cart,
                'items' => $cart->items()->with('product')->get(),
                'total' => $cart->total,
                'item_count' => $cart->item_count,
            ]
        ]);
    }

    /**
     * Add item to cart
     */
    public function addItem(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        $sessionId = $request->get('session_id');
        
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1|max:999',
            'attributes' => 'nullable|array',
        ]);

        // Ensure product belongs to tenant and is active
        $product = Product::where('tenant_id', $tenant->id)
            ->where('id', $validated['product_id'])
            ->where('status', 'active')
            ->first();

        if (!$product) {
            return response()->json(['error' => 'Product not found or not available'], 404);
        }

        // Check inventory
        if ($product->inventory < $validated['quantity']) {
            return response()->json(['error' => 'Insufficient inventory'], 400);
        }

        DB::beginTransaction();
        
        try {
            $cart = $this->getOrCreateCart($tenant, $sessionId);
            
            // Check if item already exists in cart
            $existingItem = $cart->items()->where('product_id', $validated['product_id'])->first();
            
            if ($existingItem) {
                $newQuantity = $existingItem->quantity + $validated['quantity'];
                
                if ($product->inventory < $newQuantity) {
                    return response()->json(['error' => 'Insufficient inventory'], 400);
                }
                
                $existingItem->update([
                    'quantity' => $newQuantity,
                    'price' => $product->price,
                ]);
            } else {
                CartItem::create([
                    'cart_id' => $cart->id,
                    'product_id' => $validated['product_id'],
                    'quantity' => $validated['quantity'],
                    'price' => $product->price,
                    'attributes' => $validated['attributes'] ?? [],
                ]);
            }

            DB::commit();

            return response()->json([
                'message' => 'Item added to cart successfully',
                'data' => [
                    'cart' => $cart->fresh(),
                    'items' => $cart->items()->with('product')->get(),
                    'total' => $cart->fresh()->total,
                    'item_count' => $cart->fresh()->item_count,
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update cart item quantity
     */
    public function updateItem(Request $request, CartItem $item): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        
        // Ensure item belongs to tenant's cart
        if ($item->cart->tenant_id !== $tenant->id) {
            return response()->json(['error' => 'Item not found'], 404);
        }

        $validated = $request->validate([
            'quantity' => 'required|integer|min:0|max:999',
        ]);

        if ($validated['quantity'] === 0) {
            $item->delete();
        } else {
            // Check inventory
            if ($item->product->inventory < $validated['quantity']) {
                return response()->json(['error' => 'Insufficient inventory'], 400);
            }
            
            $item->update(['quantity' => $validated['quantity']]);
        }

        return response()->json([
            'message' => 'Cart item updated successfully',
            'data' => [
                'cart' => $item->cart->fresh(),
                'items' => $item->cart->items()->with('product')->get(),
                'total' => $item->cart->fresh()->total,
                'item_count' => $item->cart->fresh()->item_count,
            ]
        ]);
    }

    /**
     * Remove item from cart
     */
    public function removeItem(CartItem $item): JsonResponse
    {
        $tenant = request()->attributes->get('tenant');
        
        // Ensure item belongs to tenant's cart
        if ($item->cart->tenant_id !== $tenant->id) {
            return response()->json(['error' => 'Item not found'], 404);
        }

        $item->delete();

        return response()->json([
            'message' => 'Item removed from cart successfully',
            'data' => [
                'cart' => $item->cart->fresh(),
                'items' => $item->cart->items()->with('product')->get(),
                'total' => $item->cart->fresh()->total,
                'item_count' => $item->cart->fresh()->item_count,
            ]
        ]);
    }

    /**
     * Clear cart
     */
    public function clear(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        $sessionId = $request->get('session_id');
        
        $cart = Cart::where('tenant_id', $tenant->id)
            ->where('session_id', $sessionId)
            ->first();

        if ($cart) {
            $cart->items()->delete();
        }

        return response()->json([
            'message' => 'Cart cleared successfully',
            'data' => [
                'cart' => $cart,
                'items' => [],
                'total' => 0,
                'item_count' => 0,
            ]
        ]);
    }

    /**
     * Get or create cart for session
     */
    private function getOrCreateCart($tenant, $sessionId = null): Cart
    {
        if (!$sessionId) {
            $sessionId = Str::uuid();
        }

        $cart = Cart::where('tenant_id', $tenant->id)
            ->where('session_id', $sessionId)
            ->first();

        if (!$cart) {
            $cart = Cart::create([
                'tenant_id' => $tenant->id,
                'session_id' => $sessionId,
                'expires_at' => now()->addDays(7), // Cart expires in 7 days
            ]);
        }

        return $cart;
    }
}
