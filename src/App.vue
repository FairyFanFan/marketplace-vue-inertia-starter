<template>
  <AppShell>
    <h1 class="text-2xl font-bold">{{ t('app_title') }}</h1>
    <p class="mt-2 text-gray-600">{{ t('app_subtitle') }}</p>

    <div class="mt-6">
      <component :is="route === 'products' ? ProductsPage : route === 'costs' ? CostsPage : HomeBlock" />
    </div>
  </AppShell>
</template>

<script setup lang="ts">
import { defineComponent } from 'vue';
import BaseButton from './components/BaseButton.vue';
import ProductsPage from './pages/ProductsPage.vue';
import CostsPage from './pages/CostsPage.vue';
import { useMeta } from './composables/useMeta';
import { useHashRouter } from './router/hashRouter';
import AppShell from './layouts/AppShell.vue';
import { t } from './i18n';

useMeta({ title: 'Marketplace Starter – Demo', description: 'Vue 3 + Tailwind + Inertia patterns' });

const { route } = useHashRouter();

const HomeBlock = defineComponent({
  components: { BaseButton },
  template: `
    <div>
      <div class="space-x-2 pt-3">
        <BaseButton variant="primary">Primary</BaseButton>
        <BaseButton variant="secondary">Secondary</BaseButton>
        <BaseButton variant="ghost">Ghost</BaseButton>
      </div>
    </div>
  `,
});
</script>

<style scoped>
</style> 