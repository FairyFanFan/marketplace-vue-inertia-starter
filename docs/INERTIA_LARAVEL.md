# Inertia + Laravel Integration Guide

This guide shows how to wire a Laravel-first backend with a Vue 3 frontend via Inertia.js, focusing on structure, DX, validation mapping, and SEO.

## 1) Routing and Responses
```php
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Home'))
  ->name('home');

Route::get('/products', [ProductController::class, 'index'])->name('products.index');
```

```php
// app/Http/Controllers/ProductController.php
use Inertia\Inertia;

class ProductController
{
    public function index(Request $request)
    {
        $filters = $request->only(['q', 'page']);
        $products = ProductQuery::make($filters)->paginate(20);

        return Inertia::render('Products/Index', [
            'filters' => $filters,
            'products' => $products,
        ]);
    }
}
```

## 2) Shared Props
```php
// app/Http/Middleware/HandleInertiaRequests.php
public function share(Request $request): array
{
    return array_merge(parent::share($request), [
        'auth' => fn () => $request->user()
            ? $request->user()->only('id','name','email')
            : null,
        'flash' => [
            'success' => fn () => $request->session()->get('success'),
            'error' => fn () => $request->session()->get('error'),
        ],
        'featureFlags' => [
            'newCheckout' => (bool) config('app.new_checkout'),
        ],
    ]);
}
```

## 3) Type-safe routes (Ziggy)
```blade
{{-- resources/views/app.blade.php --}}
@routes
```

```ts
// in Vue
import route from 'ziggy-js';
const url = route('products.index', { page: 2 });
```

## 4) Forms & Validation Mapping
```php
$request->validate([
  'name' => ['required', 'string'],
  'price' => ['required', 'numeric', 'min:0'],
]);
```

```vue
<script setup lang="ts">
import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';

const form = reactive({ name: '', price: 0 });
const errors = reactive<Record<string,string>>({});

function submit() {
  router.post(route('products.store'), form, {
    onError: (e) => Object.assign(errors, e),
    onSuccess: () => {/* reset, flash */},
  });
}
</script>
```

## 5) SEO & Metadata
- Set title/description from Laravel or page props.
- Ensure canonical, OG/Twitter tags; add JSON-LD for key pages.

```php
// middleware attaches meta data
Inertia::share('meta', [
  'title' => 'Marketplace – Products',
  'description' => 'Find items faster',
]);
```

```ts
// Vue
import { useMeta } from '@/composables/useMeta';
const page = usePage();
useMeta({ title: page.props.meta?.title, description: page.props.meta?.description });
```

## 6) Performance
- Split routes; defer non-critical JS.
- Tailwind JIT + purge.
- Responsive images; preload critical fonts; HTTP cache on assets.

## 7) Testing
- Laravel feature tests for endpoints/policies.
- Cypress E2E on critical flows.
- Component tests (Vitest) for UI states. 