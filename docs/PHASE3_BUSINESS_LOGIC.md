# Phase 3: E-commerce Functionality - Business Logic Documentation

## Overview

This document outlines the detailed business logic implementation for Phase 3 of the Shopify Clone project. Phase 3 focuses on e-commerce functionality including shopping cart, order management, payment integration, and customer management.

## Business Requirements

### 1. Shopping Cart System

#### Cart Management
- **Session-based Carts**: Support for guest users with session-based carts
- **Customer Carts**: Persistent carts for registered customers
- **Cart Expiration**: Automatic cart cleanup after 7 days
- **Inventory Validation**: Real-time inventory checking

#### Business Rules
```typescript
interface CartBusinessRules {
  expiration: {
    duration: 7; // days
    cleanupInterval: 24; // hours
  };
  
  inventory: {
    realTimeCheck: true;
    reserveOnAdd: false; // Future enhancement
    maxQuantity: 999;
  };
  
  limits: {
    maxItems: 50;
    maxValue: 10000; // USD
  };
}
```

### 2. Order Management System

#### Order Lifecycle
1. **Pending**: Order created, awaiting payment
2. **Processing**: Payment confirmed, preparing for shipment
3. **Shipped**: Order dispatched to customer
4. **Delivered**: Order received by customer
5. **Cancelled**: Order cancelled before shipment
6. **Refunded**: Order refunded after delivery

#### Business Rules
```typescript
interface OrderBusinessRules {
  statusTransitions: {
    pending: ['processing', 'cancelled'];
    processing: ['shipped', 'cancelled'];
    shipped: ['delivered'];
    delivered: ['refunded'];
    cancelled: [];
    refunded: [];
  };
  
  paymentStatus: {
    pending: ['paid', 'failed'];
    paid: ['refunded'];
    failed: ['pending'];
    refunded: [];
  };
  
  cancellation: {
    allowedStatuses: ['pending', 'processing'];
    timeLimit: 24; // hours from creation
  };
}
```

### 3. Customer Management

#### Customer Types
- **Guest Customers**: One-time purchasers without accounts
- **Registered Customers**: Users with accounts and order history
- **VIP Customers**: High-value customers with special benefits

#### Business Rules
```typescript
interface CustomerBusinessRules {
  guestCustomers: {
    emailRequired: true;
    phoneOptional: true;
    orderHistory: true;
  };
  
  registeredCustomers: {
    accountRequired: true;
    orderHistory: true;
    preferences: true;
  };
  
  dataRetention: {
    guestData: 365; // days
    registeredData: -1; // permanent
  };
}
```

## Technical Implementation

### 1. Shopping Cart Implementation

#### Cart Creation and Management
```php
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
            'expires_at' => now()->addDays(7),
        ]);
    }

    return $cart;
}
```

#### Add Item to Cart
```php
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
```

### 2. Order Processing

#### Checkout Process
```php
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
```

### 3. Customer Management

#### Customer Creation and Management
```php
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
```

## API Endpoints

### Shopping Cart Endpoints
```
GET    /api/store/cart
POST   /api/store/cart/add
PUT    /api/store/cart/items/{item}
DELETE /api/store/cart/items/{item}
DELETE /api/store/cart/clear
```

### Checkout Endpoints
```
GET  /api/store/checkout/summary
POST /api/store/checkout/process
```

### Order Management Endpoints
```
GET    /api/admin/orders
POST   /api/admin/orders
GET    /api/admin/orders/{order}
PUT    /api/admin/orders/{order}
DELETE /api/admin/orders/{order}
POST   /api/admin/orders/{order}/status
POST   /api/admin/orders/{order}/payment-status
```

### Customer Management Endpoints
```
GET    /api/admin/customers
POST   /api/admin/customers
GET    /api/admin/customers/{customer}
PUT    /api/admin/customers/{customer}
DELETE /api/admin/customers/{customer}
GET    /api/admin/customers/{customer}/orders
```

## Database Schema

### Customers Table
```sql
CREATE TABLE customers (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    tenant_id BIGINT NOT NULL,
    email VARCHAR(255) NULL,
    phone VARCHAR(20) NULL,
    first_name VARCHAR(255) NOT NULL,
    last_name VARCHAR(255) NOT NULL,
    addresses JSON NULL,
    metadata JSON NULL,
    is_guest BOOLEAN DEFAULT FALSE,
    last_order_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_tenant_email (tenant_id, email),
    INDEX idx_tenant_phone (tenant_id, phone),
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
);
```

### Carts Table
```sql
CREATE TABLE carts (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    tenant_id BIGINT NOT NULL,
    customer_id BIGINT NULL,
    session_id VARCHAR(255) NULL,
    metadata JSON NULL,
    expires_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_tenant_customer (tenant_id, customer_id),
    INDEX idx_tenant_session (tenant_id, session_id),
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);
```

### Orders Table
```sql
CREATE TABLE orders (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    tenant_id BIGINT NOT NULL,
    customer_id BIGINT NULL,
    order_number VARCHAR(255) UNIQUE NOT NULL,
    status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled', 'refunded') DEFAULT 'pending',
    payment_status ENUM('pending', 'paid', 'failed', 'refunded') DEFAULT 'pending',
    subtotal DECIMAL(10,2) NOT NULL,
    tax_amount DECIMAL(10,2) DEFAULT 0,
    shipping_amount DECIMAL(10,2) DEFAULT 0,
    discount_amount DECIMAL(10,2) DEFAULT 0,
    total DECIMAL(10,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'USD',
    billing_address JSON NOT NULL,
    shipping_address JSON NOT NULL,
    metadata JSON NULL,
    shipped_at TIMESTAMP NULL,
    delivered_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_tenant_status (tenant_id, status),
    INDEX idx_tenant_customer (tenant_id, customer_id),
    INDEX idx_tenant_created (tenant_id, created_at),
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
);
```

## Security Considerations

### 1. Cart Security
- **Session Validation**: Secure session handling
- **Inventory Protection**: Real-time inventory validation
- **Rate Limiting**: Prevent cart abuse
- **Data Isolation**: Tenant-specific cart data

### 2. Order Security
- **Payment Validation**: Secure payment processing
- **Order Integrity**: Prevent order tampering
- **Customer Data**: Secure customer information handling
- **Audit Trail**: Complete order history tracking

### 3. Customer Security
- **Data Privacy**: GDPR compliance for customer data
- **Access Control**: Secure customer data access
- **Data Retention**: Proper data lifecycle management
- **Encryption**: Sensitive data encryption

## Performance Considerations

### 1. Cart Performance
- **Session Storage**: Efficient session management
- **Database Optimization**: Proper indexing for cart queries
- **Caching**: Cart data caching strategies
- **Cleanup**: Automated cart cleanup processes

### 2. Order Performance
- **Batch Processing**: Efficient order processing
- **Database Optimization**: Optimized order queries
- **Inventory Management**: Real-time inventory updates
- **Notification System**: Efficient order notifications

### 3. Customer Performance
- **Search Optimization**: Fast customer search
- **Data Aggregation**: Efficient customer analytics
- **History Management**: Optimized order history queries
- **Reporting**: Fast customer reporting

## Testing Strategy

### 1. Unit Tests
- **Cart Operations**: Add, update, remove items
- **Order Processing**: Order creation and management
- **Customer Management**: Customer CRUD operations
- **Inventory Updates**: Stock management

### 2. Integration Tests
- **Checkout Flow**: Complete checkout process
- **Order Lifecycle**: Order status transitions
- **Payment Integration**: Payment processing
- **Email Notifications**: Order notifications

### 3. End-to-End Tests
- **Customer Journey**: Complete purchase flow
- **Admin Operations**: Order and customer management
- **Multi-tenant**: Tenant isolation verification
- **Performance**: Load testing for e-commerce operations

## Deployment Considerations

### 1. Database Setup
- **Migration Strategy**: Safe database migrations
- **Index Optimization**: Proper database indexing
- **Backup Strategy**: Regular database backups
- **Monitoring**: Database performance monitoring

### 2. Application Setup
- **Session Management**: Secure session configuration
- **Queue Processing**: Background job processing
- **Caching**: Redis caching setup
- **Monitoring**: Application performance monitoring

### 3. Security Setup
- **SSL Configuration**: HTTPS enforcement
- **Data Encryption**: Sensitive data encryption
- **Access Control**: Proper authentication setup
- **Audit Logging**: Comprehensive audit trails

## Success Metrics

### 1. Technical Metrics
- **Cart Performance**: <100ms cart operations
- **Order Processing**: <2s order creation
- **Database Performance**: <50ms average query time
- **API Response**: <200ms average response time

### 2. Business Metrics
- **Cart Abandonment**: <70% cart abandonment rate
- **Order Completion**: >95% successful checkouts
- **Customer Satisfaction**: >4.5/5 customer rating
- **Revenue Growth**: >20% monthly revenue growth

## Risk Mitigation

### 1. Technical Risks
- **Inventory Overselling**: Real-time inventory validation
- **Order Duplication**: Unique order number generation
- **Data Loss**: Regular backups and recovery procedures
- **Performance Issues**: Load testing and optimization

### 2. Business Risks
- **Payment Failures**: Robust payment retry mechanisms
- **Customer Dissatisfaction**: Comprehensive order tracking
- **Inventory Issues**: Real-time inventory management
- **Security Breaches**: Comprehensive security measures

---

**Document Version**: 1.0  
**Last Updated**: January 2025  
**Phase**: E-commerce Functionality (Phase 3)
