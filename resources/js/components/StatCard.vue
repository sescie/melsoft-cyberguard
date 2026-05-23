<template>
    <div class="card p-5 card-hover">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">{{ label }}</p>
                <p class="stat-number text-3xl mt-2" :class="valueColor">{{ value }}</p>
            </div>
            <div :class="iconBg" class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0">
                <component :is="iconSvg" class="w-5 h-5" :class="iconColor" />
            </div>
        </div>
        <div v-if="trend" class="mt-3 flex items-center gap-1 text-xs" :class="trend > 0 ? 'text-red-500' : 'text-emerald-500'">
            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="trend > 0 ? 'M5 10l7-7m0 0l7 7m-7-7v18' : 'M19 14l-7 7m0 0l-7-7m7 7V3'" />
            </svg>
            <span>{{ Math.abs(trend) }}% from yesterday</span>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    label: String,
    value: [String, Number],
    icon: String,
    color: { type: String, default: 'blue' },
    trend: { type: Number, default: null },
});

const colorMap = {
    blue: { bg: 'bg-blue-50', icon: 'text-blue-600', value: 'text-gray-900' },
    red: { bg: 'bg-red-50', icon: 'text-red-600', value: 'text-red-600' },
    green: { bg: 'bg-emerald-50', icon: 'text-emerald-600', value: 'text-gray-900' },
    orange: { bg: 'bg-orange-50', icon: 'text-orange-600', value: 'text-gray-900' },
    purple: { bg: 'bg-purple-50', icon: 'text-purple-600', value: 'text-gray-900' },
};

const iconBg = computed(() => colorMap[props.color]?.bg || 'bg-gray-50');
const iconColor = computed(() => colorMap[props.color]?.icon || 'text-gray-600');
const valueColor = computed(() => colorMap[props.color]?.value || 'text-gray-900');

const iconSvg = computed(() => {
    const icons = {
        events: { template: `<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" v-bind="$attrs"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>` },
        alerts: { template: `<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" v-bind="$attrs"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>` },
        shield: { template: `<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" v-bind="$attrs"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>` },
        clock:   { template: `<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" v-bind="$attrs"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>` },
        systems: { template: `<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" v-bind="$attrs"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"/></svg>` },
    };
    return icons[props.icon] || icons.events;
});
</script>
