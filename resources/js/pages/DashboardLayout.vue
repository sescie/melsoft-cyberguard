<template>
    <div class="flex h-screen bg-gray-50 overflow-hidden">
        <!-- Sidebar -->
        <aside :class="['flex flex-col bg-white border-r border-gray-100 transition-all duration-300 z-20', sidebarOpen ? 'w-64' : 'w-16']">
            <!-- Logo -->
            <div class="h-16 flex items-center gap-3 px-4 border-b border-gray-100 flex-shrink-0">
                <div class="w-8 h-8 rounded-lg bg-[#1a2b5e] flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
                <transition name="fade-slide">
                    <div v-if="sidebarOpen" class="overflow-hidden">
                        <div class="text-[10px] text-gray-400 tracking-widest uppercase font-medium leading-none">MELSOFT</div>
                        <div class="font-display text-base font-bold text-gray-900 leading-tight">CyberGuard</div>
                    </div>
                </transition>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 px-2 py-4 space-y-0.5 overflow-y-auto">
                <NavItem v-for="item in navItems" :key="item.name"
                    :item="item"
                    :collapsed="!sidebarOpen"
                    :badge="item.badge"
                />
            </nav>

            <!-- User + Collapse -->
            <div class="border-t border-gray-100 p-2 space-y-1">
                <button @click="sidebarOpen = !sidebarOpen"
                    class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-gray-500 hover:bg-gray-50 hover:text-gray-700 transition-colors text-sm">
                    <svg class="w-4 h-4 flex-shrink-0 transition-transform" :class="sidebarOpen ? '' : 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/>
                    </svg>
                    <span v-if="sidebarOpen" class="text-xs font-medium">Collapse</span>
                </button>

                <div v-if="sidebarOpen" class="flex items-center gap-3 px-3 py-2 rounded-lg bg-gray-50">
                    <div class="w-7 h-7 rounded-full bg-[#1a2b5e] flex items-center justify-center text-white text-xs font-bold flex-shrink-0">
                        {{ userInitials }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="text-xs font-semibold text-gray-900 truncate">{{ auth.user?.name || 'Admin' }}</div>
                        <div class="text-[10px] text-gray-400 truncate">{{ auth.user?.email }}</div>
                    </div>
                    <button @click="handleLogout" class="text-gray-400 hover:text-red-500 transition-colors" title="Logout">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                    </button>
                </div>

                <div v-else class="flex justify-center py-1">
                    <div class="w-7 h-7 rounded-full bg-[#1a2b5e] flex items-center justify-center text-white text-xs font-bold">
                        {{ userInitials }}
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <!-- Top Bar -->
            <header class="h-16 bg-white border-b border-gray-100 flex items-center justify-between px-6 flex-shrink-0">
                <div>
                    <h1 class="font-display text-lg font-bold text-gray-900">{{ currentPageTitle }}</h1>
                    <p class="text-xs text-gray-400">{{ currentDateTime }}</p>
                </div>

                <div class="flex items-center gap-3">
                    <!-- Live indicator -->
                    <div class="flex items-center gap-2 px-3 py-1.5 bg-emerald-50 rounded-full border border-emerald-100">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                        <span class="text-xs font-medium text-emerald-700">Live Monitoring</span>
                    </div>

                    <!-- Alerts bell -->
                    <button @click="$router.push('/alerts')" class="relative p-2 rounded-lg hover:bg-gray-50 text-gray-500 hover:text-gray-700 transition-colors">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                        <span v-if="eventsStore.stats.active_alerts > 0"
                            class="absolute -top-0.5 -right-0.5 h-4 w-4 rounded-full bg-red-500 text-white text-[9px] font-bold flex items-center justify-center">
                            {{ Math.min(eventsStore.stats.active_alerts, 99) }}
                        </span>
                    </button>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 overflow-y-auto">
                <router-view />
            </main>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useEventsStore } from '@/stores/events';
import NavItem from '@/components/NavItem.vue';

const auth = useAuthStore();
const eventsStore = useEventsStore();
const router = useRouter();
const route = useRoute();

const sidebarOpen = ref(true);

const navItems = computed(() => [
    { name: 'Dashboard', path: '/', icon: 'home', exact: true },
    { name: 'Security Events', path: '/events', icon: 'events' },
    { name: 'Alerts', path: '/alerts', icon: 'alerts', badge: eventsStore.stats.active_alerts || null },
    { name: 'IP Monitor', path: '/ip-monitor', icon: 'ip' },
    { name: 'Users', path: '/users', icon: 'users' },
    { name: 'Systems', path: '/systems', icon: 'systems' },
    { name: 'API Docs', path: '/api-docs', icon: 'docs' },
    { name: 'Settings', path: '/settings', icon: 'settings' },
]);

const currentPageTitle = computed(() => {
    const item = navItems.value.find(i => i.path === route.path);
    return item?.name || 'Dashboard';
});

const userInitials = computed(() => {
    const name = auth.user?.name || 'A';
    return name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2);
});

const currentDateTime = ref('');
let timer;

function updateTime() {
    currentDateTime.value = new Date().toLocaleString('en-US', {
        weekday: 'long', year: 'numeric', month: 'long', day: 'numeric',
        hour: '2-digit', minute: '2-digit'
    });
}

async function handleLogout() {
    await auth.logout();
    router.push({ name: 'login' });
}

onMounted(() => {
    updateTime();
    timer = setInterval(updateTime, 1000);
    eventsStore.fetchStats();
});

onUnmounted(() => clearInterval(timer));
</script>

<style scoped>
.fade-slide-enter-active, .fade-slide-leave-active {
    transition: opacity 0.2s, transform 0.2s;
}
.fade-slide-enter-from, .fade-slide-leave-to {
    opacity: 0;
    transform: translateX(-4px);
}
</style>
