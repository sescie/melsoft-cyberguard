<template>
    <router-link
        :to="item.path"
        :exact="item.exact"
        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-all duration-150 group relative"
        :class="isActive
            ? 'bg-[#1a2b5e] text-white'
            : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'"
        :title="collapsed ? item.name : ''"
    >
        <!-- Icon -->
        <component :is="iconComponent" class="w-4 h-4 flex-shrink-0" :class="isActive ? 'text-white' : 'text-gray-400 group-hover:text-gray-600'" />

        <!-- Label -->
        <span v-if="!collapsed" class="flex-1 truncate">{{ item.name }}</span>

        <!-- Badge -->
        <span v-if="!collapsed && badge"
            class="ml-auto flex-shrink-0 h-5 min-w-5 px-1 rounded-full text-[10px] font-bold flex items-center justify-center"
            :class="isActive ? 'bg-white/20 text-white' : 'bg-red-100 text-red-700'">
            {{ badge > 99 ? '99+' : badge }}
        </span>

        <!-- Tooltip for collapsed -->
        <div v-if="collapsed" class="absolute left-full ml-2 hidden group-hover:flex items-center">
            <div class="bg-gray-900 text-white text-xs px-2 py-1 rounded whitespace-nowrap z-50 shadow-lg">
                {{ item.name }}
                <span v-if="badge" class="ml-1 text-red-400">({{ badge }})</span>
            </div>
        </div>
    </router-link>
</template>

<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';

const props = defineProps({
    item: Object,
    collapsed: Boolean,
    badge: [Number, null],
});

const route = useRoute();

const isActive = computed(() => {
    if (props.item.exact) return route.path === props.item.path;
    return route.path.startsWith(props.item.path) && props.item.path !== '/';
});

const iconComponent = computed(() => {
    const icons = {
        home: HomeIcon,
        events: EventsIcon,
        alerts: AlertsIcon,
        ip: IpIcon,
        users: UsersIcon,
        systems: SystemsIcon,
        docs: DocsIcon,
        settings: SettingsIcon,
    };
    return icons[props.item.icon] || HomeIcon;
});
</script>

<script>
// Inline icon components
const HomeIcon = {
    template: `<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" v-bind="$attrs">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
    </svg>`
};
const EventsIcon = {
    template: `<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" v-bind="$attrs">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
    </svg>`
};
const AlertsIcon = {
    template: `<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" v-bind="$attrs">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
    </svg>`
};
const IpIcon = {
    template: `<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" v-bind="$attrs">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9"/>
    </svg>`
};
const UsersIcon = {
    template: `<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" v-bind="$attrs">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
    </svg>`
};
const DocsIcon = {
    template: `<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" v-bind="$attrs">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/>
    </svg>`
};
const SystemsIcon = {
    template: `<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" v-bind="$attrs">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"/>
    </svg>`
};
const SettingsIcon = {
    template: `<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" v-bind="$attrs">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
    </svg>`
};
</script>
