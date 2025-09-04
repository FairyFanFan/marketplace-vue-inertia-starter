export interface SharedProps {
  auth: { id: number; name: string; email: string } | null;
  flash?: { success?: string; error?: string } | null;
  featureFlags?: Record<string, boolean>;
}

export interface InertiaPageProps<T = Record<string, unknown>> extends SharedProps {
  // route-specific props merged with shared props
  [key: string]: unknown;
} 