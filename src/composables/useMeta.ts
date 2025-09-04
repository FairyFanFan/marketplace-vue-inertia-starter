import { onMounted, onBeforeUnmount } from 'vue';

export interface MetaOptions {
  title?: string;
  description?: string;
}

export function useMeta(options: MetaOptions) {
  const prevTitle = document.title;
  let prevDesc: string | null = null;

  onMounted(() => {
    if (options.title) document.title = options.title;

    if (options.description) {
      const el = ensureMeta('description');
      prevDesc = el.getAttribute('content');
      el.setAttribute('content', options.description);
    }
  });

  onBeforeUnmount(() => {
    document.title = prevTitle;
    if (prevDesc !== null) {
      const el = ensureMeta('description');
      if (prevDesc) el.setAttribute('content', prevDesc);
    }
  });
}

function ensureMeta(name: string) {
  let el = document.querySelector<HTMLMetaElement>(`meta[name="${name}"]`);
  if (!el) {
    el = document.createElement('meta');
    el.setAttribute('name', name);
    document.head.appendChild(el);
  }
  return el;
} 