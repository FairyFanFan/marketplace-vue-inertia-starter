import { vi, describe, it, expect } from 'vitest';
import { useCwv } from '../useCwv';

vi.mock('web-vitals', () => {
  const onLCP = (cb: (m: any) => void) => cb({ value: 123 });
  const onCLS = (cb: (m: any) => void) => cb({ value: 0.02 });
  const onINP = (cb: (m: any) => void) => cb({ value: 180 });
  return { onLCP, onCLS, onINP };
});

describe('useCwv', () => {
  it('reports metrics when web-vitals is available', async () => {
    const reported: Array<{ name: string; value: number }> = [];
    const report = (m: any) => reported.push(m);

    await useCwv(report);

    expect(reported).toEqual([
      { name: 'LCP', value: 123 },
      { name: 'CLS', value: 0.02 },
      { name: 'INP', value: 180 },
    ]);
  });
}); 