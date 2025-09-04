<template>
  <article class="rounded-lg border border-gray-200 bg-white shadow-sm overflow-hidden" :aria-label="title">
    <img :src="image" :alt="title" class="w-full h-40 object-cover" />
    <div class="p-4">
      <h3 class="text-base font-semibold text-gray-900">{{ title }}</h3>
      <p class="mt-1 text-sm text-gray-600 line-clamp-2">{{ description }}</p>
      <div class="mt-3 flex items-center justify-between">
        <span class="text-blue-600 font-semibold">{{ price }}</span>
        <BaseButton variant="primary" @click="$emit('buy')">Buy</BaseButton>
      </div>
    </div>
  </article>
</template>

<script setup lang="ts">
import BaseButton from './BaseButton.vue';

interface Props {
  title: string;
  description: string;
  price: string;
  image: string;
}

defineProps<Props>();
</script>

<style scoped>
</style> 