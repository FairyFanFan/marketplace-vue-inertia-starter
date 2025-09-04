// This file demonstrates how to type Inertia's usePage props
// when used in a Laravel-first app with Vue 3.

// eslint-disable-next-line @typescript-eslint/ban-ts-comment
// @ts-ignore - allow import hint without dependency at runtime for demo
import { usePage } from '@inertiajs/vue3';
import type { InertiaPageProps } from './types';

export function usePageTyped<T extends Record<string, unknown> = Record<string, unknown>>() {
  // At runtime, if @inertiajs/vue3 is not installed, this file is for reference only.
  const page = usePage<{ props: InertiaPageProps<T> }>();
  return page;
} 