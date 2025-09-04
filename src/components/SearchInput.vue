<template>
  <div class="w-full">
    <label :for="id" class="block text-sm font-medium text-gray-700">{{ label }}</label>
    <div class="mt-1 relative">
      <input
        :id="id"
        type="search"
        :value="modelValue"
        :placeholder="placeholder"
        @input="onInput"
        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
        :aria-label="label"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { useDebounce } from '@/composables/useDebounce';

interface Props {
  id?: string;
  label?: string;
  modelValue?: string;
  placeholder?: string;
  delay?: number;
}

const props = withDefaults(defineProps<Props>(), {
  id: 'search',
  label: 'Search',
  modelValue: '',
  placeholder: 'Search products...',
  delay: 300,
});

const emit = defineEmits<{ (e: 'update:modelValue', v: string): void; (e: 'debounced', v: string): void }>();

function handle(val: string) {
  emit('debounced', val);
}

const { debounced } = useDebounce(handle, props.delay);
function onInput(e: Event) {
  const val = (e.target as HTMLInputElement).value;
  emit('update:modelValue', val);
  debounced(val);
}
</script>

<style scoped>
</style> 