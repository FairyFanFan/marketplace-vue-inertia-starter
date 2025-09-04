<template>
  <div class="min-h-screen bg-gray-50 text-gray-900 flex flex-col">
    <!-- Header -->
    <header class="h-12 flex items-center justify-between px-4 border-b bg-white sticky top-0 z-10">
      <slot name="header-left">
        <a href="#/" aria-label="Home" class="text-sm font-semibold">Home</a>
      </slot>
      <slot name="header-title">
        <h1 class="text-base font-bold">Marketplace</h1>
      </slot>
      <slot name="header-right">
        <a href="#/products" aria-label="Products" class="text-sm text-blue-600">Products</a>
      </slot>
    </header>

    <!-- Content -->
    <main id="main" class="flex-1 px-3 pb-16">
      <slot />
    </main>
  </div>
</template>

<script setup lang="ts">
interface Props {
  current?: 'home' | 'products';
}
withDefaults(defineProps<Props>(), { current: 'home' });
</script>

<style scoped>
</style> 