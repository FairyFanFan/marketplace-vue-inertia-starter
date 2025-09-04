<template>
  <div class="inline-flex items-center gap-2 text-sm">
    <button :class="btn('en')" @click="change('en')">EN</button>
    <span class="text-gray-300">|</span>
    <button :class="btn('zh-CN')" @click="change('zh-CN')">中文</button>
  </div>
</template>

<script setup lang="ts">
import { getLocale, setLocale, type Locale } from '@/i18n';
import { ref } from 'vue';

const current = ref<Locale>(getLocale());

function change(next: Locale) {
  setLocale(next);
  current.value = next;
  location.reload();
}

function btn(loc: Locale) {
  return loc === current.value
    ? 'px-2 py-1 rounded bg-blue-600 text-white'
    : 'px-2 py-1 rounded hover:bg-gray-100';
}
</script>

<style scoped>
</style> 