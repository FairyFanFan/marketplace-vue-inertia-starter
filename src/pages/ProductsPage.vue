<template>
  <MobileShell current="products">
    <template #header-title>
      <h1 class="text-base font-bold">Products</h1>
    </template>

    <div class="pt-3 sticky top-12 z-10 bg-gray-50/90 backdrop-blur supports-[backdrop-filter]:bg-gray-50/60">
      <SearchInput v-model="query" label="Search products" @debounced="onSearch" />
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <SkeletonCard v-if="loading" v-for="n in 6" :key="n" />
      <ProductCard
        v-else
        v-for="p in filtered"
        :key="p.id"
        :title="p.title"
        :description="p.description"
        :price="p.price"
        :image="p.image"
        @buy="onBuy(p)"
      />
    </div>
  </MobileShell>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useMeta } from '@/composables/useMeta';
import { useJsonLd } from '@/composables/useJsonLd';
import MobileShell from '@/layouts/MobileShell.vue';
import SearchInput from '@/components/SearchInput.vue';
import ProductCard from '@/components/ProductCard.vue';
import SkeletonCard from '@/components/SkeletonCard.vue';

useMeta({ title: 'Products – Marketplace Starter', description: 'Browse game items quickly' });

const query = ref('');
const loading = ref(true);
const products = ref(
  Array.from({ length: 9 }).map((_, i) => ({
    id: i + 1,
    title: `Item #${i + 1}`,
    description: 'High-demand in-game item with great value for gamers',
    price: `$${(Math.random() * 100).toFixed(2)}`,
    image: `https://picsum.photos/seed/${i + 1}/400/240`,
  }))
);

const filtered = computed(() => {
  const q = query.value.trim().toLowerCase();
  if (!q) return products.value;
  return products.value.filter((p) => p.title.toLowerCase().includes(q));
});

function onSearch(val: string) {
  loading.value = true;
  setTimeout(() => {
    loading.value = false;
  }, 500);
}

function onBuy(p: { id: number; title: string }) {
  alert(`Buying ${p.title}`);
}

onMounted(() => {
  setTimeout(() => (loading.value = false), 400);
  useJsonLd({
    '@context': 'https://schema.org',
    '@type': 'ItemList',
    itemListElement: products.value.map((p, idx) => ({
      '@type': 'ListItem',
      position: idx + 1,
      url: `https://example.com/products/${p.id}`,
      name: p.title,
    })),
  });
});
</script>

<style scoped>
</style> 