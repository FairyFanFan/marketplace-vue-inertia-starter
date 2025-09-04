import { ref, onMounted, onBeforeUnmount } from 'vue';

export type RouteName = 'home' | 'products' | 'costs';

export function useHashRouter() {
  const route = ref<RouteName>(getRoute());

  function getRoute(): RouteName {
    const h = (location.hash || '#/products').replace('#', '');
    if (h.startsWith('/products')) return 'products';
    if (h.startsWith('/costs')) return 'costs';
    if (h === '/' || h === '') return 'products';
    return 'home';
  }

  function onHashChange() {
    route.value = getRoute();
  }

  onMounted(() => window.addEventListener('hashchange', onHashChange));
  onBeforeUnmount(() => window.removeEventListener('hashchange', onHashChange));

  function navigate(to: RouteName) {
    location.hash = to === 'home' ? '/' : `/${to}`;
  }

  return { route, navigate } as const;
} 