# Marketplace Vue + Inertia Starter

A showcase project optimized for a modern Vue 3 stack: Composition API, Tailwind CSS, performance & SEO focus, maintainability, and Inertia/Laravel integration patterns. This repository demonstrates code quality, UI/UX craft, testing rigor, and Core Web Vitals improvements.

## Why this project
- Modern UI with **Vue 3 + Tailwind**
- **Maintainable architecture**: composables, reusable components, typed helpers
- **Performance & SEO**: meta management, lazy routes, CWV guidance
- **Testing**: Vitest + @vue/test-utils component tests
- **Inertia/Laravel** integration patterns and DX

## Quick start
```bash
pnpm i # or npm i / yarn
pnpm dev
```

## Scripts
- `dev`: start Vite dev server
- `build`: production build
- `preview`: preview build
- `test`: run unit tests (Vitest)
- `coverage`: run unit tests with coverage

## Inertia + Laravel integration (snippets)

### Laravel routes/web.php
```php
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Inertia::render('Home', [
        'shared' => [
            'auth' => auth()->user(),
            'flash' => session('flash'),
        ],
    ]);
})->name('home');
```

### Example Controller returning Inertia page
```php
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

### Ziggy route helper in Vue (type-safe routes)
```ts
import route from 'ziggy-js';
const url = route('products.index', { page: 2 });
```

### Vue page meta from Laravel data
```ts
import { useMeta } from '@/composables/useMeta';
useMeta({ title: `Products – ${props.filters.q ?? 'All'}`, description: 'Find game items fast' });
```

## Performance & SEO practices
- Route/code splitting and async components
- Tailwind JIT + content-aware purge
- Preload critical fonts, responsive images, modern formats
- Stable layout (avoid CLS): reserve media/ad slots; font-display swap
- JSON-LD structured data for key pages
- Monitor LCP/CLS/INP in field using web-vitals

## Folder structure
```
src/
  components/
  composables/
  inertia/
  layouts/
  pages/
  router/
  styles/
docs/
```

## How this maps to common Frontend requirements
- Vue 3 + Tailwind; strong eye for UX; can design components from scratch
- Codebase hygiene: composables, conventions, tests, CI-ready scripts
- Performance & SEO focus with Core Web Vitals guidance
- Laravel-first friendly with Inertia and Ziggy examples

---
Author: Fairy (linkedin.com/in/fairyslap) 

## Run and test
```bash
pnpm i
pnpm dev
pnpm test
```

## Lighthouse / CWV checklist
- Set proper title/description per route (see `useMeta`)
- Ensure layout stability (CLS) with reserved media dimensions
- Lazy-load non-critical components and images
- Preload critical CSS/fonts; avoid render-blocking
- Add JSON-LD via `useJsonLd` for product/listing pages
- Verify LCP/CLS/INP improvements via field data or Lighthouse

## Screenshots
- Include Home and Products mock pages, devtools highlights for layout shift avoidance, and Lighthouse report in the repository’s README or `docs/` folder. 