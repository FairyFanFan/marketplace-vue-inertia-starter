<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    /**
     * Process checkout
     */
    public function process(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        $sessionId = $request->get('session_id');
        
        $validated = $request->validate([
            'customer' => 'required|array',
            'customer.email' => 'required|email',
            'customer.first_name' => 'required|string|max:255',
            'customer.last_name' => 'required|string|max:255',
            'customer.phone' => 'nullable|string|max:20',
            'billing_address' => 'required|array',
            'shipping_address' => 'required|array',
            'payment_method' => 'required|string',
        ]);

        // Get cart
        $cart = Cart::where('tenant_id', $tenant->id)
            ->where('session_id', $sessionId)
            ->with('items.product')
            ->first();

        if (!$cart || $cart->items->isEmpty()) {
            return response()->json(['error' => 'Cart is empty'], 400);
        }

        DB::beginTransaction();
        
        try {
            // Create or get customer
            $customer = $this->getOrCreateCustomer($tenant, $validated['customer']);
            
            // Calculate totals
            $subtotal = $cart->total;
            $taxAmount = $this->calculateTax($subtotal, $tenant);
            $shippingAmount = $this->calculateShipping($cart, $tenant);
            $discountAmount = 0; // TODO: Implement discount logic
            $total = $subtotal + $taxAmount + $shippingAmount - $discountAmount;

            // Create order
            $order = Order::create([
                'tenant_id' => $tenant->id,
                'customer_id' => $customer->id,
                'order_number' => Order::generateOrderNumber(),
                'status' => 'pending',
                'payment_status' => 'pending',
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'shipping_amount' => $shippingAmount,
                'discount_amount' => $discountAmount,
                'total' => $total,
                'currency' => 'USD',
                'billing_address' => $validated['billing_address'],
                'shipping_address' => $validated['shipping_address'],
                'metadata' => [
                    'session_id' => $sessionId,
                    'payment_method' => $validated['payment_method'],
                ],
            ]);

            // Create order items
            foreach ($cart->items as $cartItem) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $cartItem->product_id,
                    'product_name' => $cartItem->product->name,
                    'product_sku' => $cartItem->product->sku,
                    'quantity' => $cartItem->quantity,
                    'price' => $cartItem->price,
                    'total' => $cartItem->quantity * $cartItem->price,
                    'attributes' => $cartItem->attributes,
                ]);

                // Update product inventory
                $cartItem->product->decrement('inventory', $cartItem->quantity);
            }

            // Clear cart
            $cart->items()->delete();

            // Update customer last order date
            $customer->update(['last_order_at' => now()]);

            DB::commit();

            return response()->json([
                'message' => 'Order created successfully',
                'data' => [
                    'order' => $order->load('items.product'),
                    'order_number' => $order->order_number,
                    'total' => $total,
                ]
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get checkout summary
     */
    public function summary(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        $sessionId = $request->get('session_id');
        
        $cart = Cart::where('tenant_id', $tenant->id)
            ->where('session_id', $sessionId)
            ->with('items.product')
            ->first();

        if (!$cart || $cart->items->isEmpty()) {
            return response()->json(['error' => 'Cart is empty'], 400);
        }

        $subtotal = $cart->total;
        $taxAmount = $this->calculateTax($subtotal, $tenant);
        $shippingAmount = $this->calculateShipping($cart, $tenant);
        $discountAmount = 0; // TODO: Implement discount logic
        $total = $subtotal + $taxAmount + $shippingAmount - $discountAmount;

        return response()->json([
            'data' => [
                'items' => $cart->items,
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'shipping_amount' => $shippingAmount,
                'discount_amount' => $discountAmount,
                'total' => $total,
                'currency' => 'USD',
            ]
        ]);
    }

    /**
     * Get or create customer
     */
    private function getOrCreateCustomer($tenant, $customerData): Customer
    {
        $customer = Customer::where('tenant_id', $tenant->id)
            ->where('email', $customerData['email'])
            ->first();

        if (!$customer) {
            $customer = Customer::create([
                'tenant_id' => $tenant->id,
                'email' => $customerData['email'],
                'phone' => $customerData['phone'] ?? null,
                'first_name' => $customerData['first_name'],
                'last_name' => $customerData['last_name'],
                'is_guest' => true,
            ]);
        }

        return $customer;
    }

    /**
     * Calculate tax amount
     */
    private function calculateTax($subtotal, $tenant): float
    {
        $taxSettings = $tenant->settings['tax_settings'] ?? [];
        
        if (!($taxSettings['enabled'] ?? false)) {
            return 0;
        }

        $taxRate = $taxSettings['rate'] ?? 0;
        return $subtotal * ($taxRate / 100);
    }

    /**
     * Calculate shipping amount
     */
    private function calculateShipping($cart, $tenant): float
    {
        // TODO: Implement shipping calculation logic
        // For now, return 0
        return 0;
    }
}
