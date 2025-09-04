export type VitalsCallback = (metric: { name: string; value: number }) => void;

export async function useCwv(report: VitalsCallback) {
  try {
    const webVitals = await import(/* @vite-ignore */ 'web-vitals');
    const { onLCP, onCLS, onINP } = webVitals as any;
    onLCP((m: any) => report({ name: 'LCP', value: m.value }));
    onCLS((m: any) => report({ name: 'CLS', value: m.value }));
    onINP((m: any) => report({ name: 'INP', value: m.value }));
  } catch {
    // optional dependency; ignore if not installed
  }
} 