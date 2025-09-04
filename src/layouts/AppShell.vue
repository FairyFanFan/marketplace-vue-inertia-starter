<template>
  <div class="min-h-screen bg-gray-50 text-gray-900">
    <header class="sticky top-0 z-20 border-b bg-white/90 backdrop-blur supports-[backdrop-filter]:bg-white/70">
      <nav class="mx-auto max-w-5xl p-4 flex items-center gap-4">
        <a href="#/" class="text-gray-700 hover:text-blue-700">{{ t('nav_home') }}</a>
        <a href="#/products" class="text-gray-700 hover:text-blue-700">{{ t('nav_products') }}</a>
        <a href="#/costs" class="text-gray-700 hover:text-blue-700">{{ t('nav_costs') }}</a>
        <div class="ml-auto">
          <LanguageSwitcher />
        </div>
      </nav>
    </header>
    <main id="main" class="mx-auto max-w-5xl p-6">
      <slot />
    </main>
  </div>
</template>

<script setup lang="ts">
import { t } from '@/i18n';
import LanguageSwitcher from '@/components/LanguageSwitcher.vue';
</script>

<style scoped>
</style> 