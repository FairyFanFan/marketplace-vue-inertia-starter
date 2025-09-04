export type Locale = 'en' | 'zh-CN';

type Dict = Record<string, string>;

const dicts: Record<Locale, Dict> = {
  en: {
    nav_home: 'Home',
    nav_products: 'Products',
    nav_costs: 'Cost Calculator',

    app_title: 'Marketplace Vue + Inertia Starter',
    app_subtitle: 'Vue 3 + Tailwind + Testing + Performance/SEO practices',

    products_title: 'Products',
    products_search: 'Search products',

    costs_title: 'Cost Calculator',
    costs_desc: 'Estimate monthly fixed costs and Stripe processing fees.',

    domain_year: 'Domain ($/year)',
    hosting_month: 'Hosting/CDN ($/month)',
    cloudflare_month: 'Cloudflare/Pro ($/month)',
    email_month: 'Email ($/month)',
    monitor_month: 'Monitoring ($/month)',
    gmv_month: 'Monthly GMV ($)',
    aov: 'Average Order Value ($)',
    stripe_pct: 'Stripe rate (%)',
    stripe_fixed: 'Stripe fixed ($/order)',
    cross_border: 'Cross-border surcharge (%)',

    fixed_sum: 'Fixed cost (per month)',
    stripe_sum: 'Processing fees (per month)',
    total_sum: 'Total (per month)',
  },
  'zh-CN': {
    nav_home: '首页',
    nav_products: '产品',
    nav_costs: '网站成本核算',

    app_title: 'Marketplace Vue + Inertia Starter',
    app_subtitle: 'Vue 3 + Tailwind + Testing + Performance/SEO practices',

    products_title: '产品',
    products_search: 'Search products',

    costs_title: '网站成本核算',
    costs_desc: '按月平均估算固定成本与 Stripe 支付手续费。',

    domain_year: '域名（$/年）',
    hosting_month: '托管/CDN（$/月）',
    cloudflare_month: 'Cloudflare/Pro（$/月）',
    email_month: '邮件服务（$/月）',
    monitor_month: '监控/错误上报（$/月）',
    gmv_month: '月 GMV（$）',
    aov: '客单价（$）',
    stripe_pct: 'Stripe 费率（%）',
    stripe_fixed: 'Stripe 固定费（$/笔）',
    cross_border: '跨境/外卡加成（%）',

    fixed_sum: '固定成本合计（$/月）',
    stripe_sum: '支付手续费（$/月）',
    total_sum: '总成本（$/月）',
  },
};

const storageKey = 'locale';
let current: Locale = (localStorage.getItem(storageKey) as Locale) || 'en';

export function setLocale(next: Locale) {
  current = next;
  localStorage.setItem(storageKey, current);
}

export function getLocale(): Locale {
  return current;
}

export function t(key: string): string {
  return dicts[current][key] ?? dicts.en[key] ?? key;
} 