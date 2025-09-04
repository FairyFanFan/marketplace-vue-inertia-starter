<template>
  <div>
    <h2 class="text-xl font-semibold">网站成本核算</h2>
    <p class="mt-2 text-gray-600 text-sm">按月平均估算固定成本与支付手续费（Stripe）。</p>

    <form class="mt-4 grid gap-4 sm:grid-cols-2">
      <div>
        <label class="block text-sm font-medium">域名（$/年）</label>
        <input v-model.number="domainYear" type="number" min="0" step="1" class="mt-1 w-full rounded border-gray-300" />
      </div>
      <div>
        <label class="block text-sm font-medium">托管/CDN（$/月）</label>
        <input v-model.number="hosting" type="number" min="0" step="1" class="mt-1 w-full rounded border-gray-300" />
      </div>
      <div>
        <label class="block text-sm font-medium">Cloudflare/Pro（$/月）</label>
        <input v-model.number="cloudflare" type="number" min="0" step="1" class="mt-1 w-full rounded border-gray-300" />
      </div>
      <div>
        <label class="block text-sm font-medium">邮件服务（$/月）</label>
        <input v-model.number="email" type="number" min="0" step="1" class="mt-1 w-full rounded border-gray-300" />
      </div>
      <div>
        <label class="block text-sm font-medium">监控/错误上报（$/月）</label>
        <input v-model.number="monitor" type="number" min="0" step="1" class="mt-1 w-full rounded border-gray-300" />
      </div>
      <div>
        <label class="block text-sm font-medium">月 GMV（$）</label>
        <input v-model.number="gmv" type="number" min="0" step="1" class="mt-1 w-full rounded border-gray-300" />
      </div>
      <div>
        <label class="block text-sm font-medium">客单价（$）</label>
        <input v-model.number="aov" type="number" min="1" step="1" class="mt-1 w-full rounded border-gray-300" />
      </div>
      <div>
        <label class="block text-sm font-medium">Stripe 费率（%）</label>
        <input v-model.number="stripePct" type="number" min="0" step="0.1" class="mt-1 w-full rounded border-gray-300" />
      </div>
      <div>
        <label class="block text-sm font-medium">Stripe 固定费（$/笔）</label>
        <input v-model.number="stripeFixed" type="number" min="0" step="0.01" class="mt-1 w-full rounded border-gray-300" />
      </div>
      <div>
        <label class="block text-sm font-medium">跨境/外卡加成（%）</label>
        <input v-model.number="crossBorderPct" type="number" min="0" step="0.1" class="mt-1 w-full rounded border-gray-300" />
      </div>
    </form>

    <div class="mt-6 grid gap-4 sm:grid-cols-2">
      <div class="rounded border bg-white p-4">
        <h3 class="font-semibold">固定成本合计（$/月）</h3>
        <p class="mt-1 text-2xl">{{ fixedMonthly.toFixed(2) }}</p>
        <p class="mt-1 text-xs text-gray-500">域名按年折算到月 + 各类月费</p>
      </div>
      <div class="rounded border bg-white p-4">
        <h3 class="font-semibold">支付手续费（$/月）</h3>
        <p class="mt-1 text-2xl">{{ stripeMonthly.toFixed(2) }}</p>
        <p class="mt-1 text-xs text-gray-500">估算：GMV×费率 + 订单数×固定费 + GMV×跨境加成</p>
      </div>
      <div class="rounded border bg-white p-4 sm:col-span-2">
        <h3 class="font-semibold">总成本（$/月）</h3>
        <p class="mt-1 text-3xl">{{ totalMonthly.toFixed(2) }}</p>
        <p class="mt-1 text-xs text-gray-500">= 固定成本 + 支付手续费</p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';

const domainYear = ref(12);
const hosting = ref(20);
const cloudflare = ref(0);
const email = ref(0);
const monitor = ref(0);

const gmv = ref(1000);
const aov = ref(40);

const stripePct = ref(2.9);
const stripeFixed = ref(0.3);
const crossBorderPct = ref(0);

const fixedMonthly = computed(() => (domainYear.value / 12) + hosting.value + cloudflare.value + email.value + monitor.value);
const orders = computed(() => Math.max(1, Math.floor(gmv.value / Math.max(1, aov.value))));
const stripeMonthly = computed(() => gmv.value * (stripePct.value / 100) + orders.value * stripeFixed.value + gmv.value * (crossBorderPct.value / 100));
const totalMonthly = computed(() => fixedMonthly.value + stripeMonthly.value);
</script>

<style scoped>
</style> 