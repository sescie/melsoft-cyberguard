<template>
    <div class="p-6 space-y-6">
        <!-- Stats Grid -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <StatCard
                v-for="stat in statsConfig"
                :key="stat.label"
                :label="stat.label"
                :value="stat.value"
                :icon="stat.icon"
                :color="stat.color"
                :trend="stat.trend"
            />
        </div>

        <!-- Charts Row -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <!-- Event Timeline -->
            <div class="lg:col-span-2 card p-5">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="font-semibold text-gray-900 text-sm">Security Events Timeline</h3>
                        <p class="text-xs text-gray-400 mt-0.5">Last 24 hours</p>
                    </div>
                    <div class="flex items-center gap-3 text-xs">
                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-[#1a2b5e]"></span>All Events</span>
                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-red-400"></span>Alerts</span>
                    </div>
                </div>
                <div class="h-48">
                    <canvas ref="timelineChart"></canvas>
                </div>
            </div>

            <!-- Event Types Doughnut -->
            <div class="card p-5">
                <div class="mb-4">
                    <h3 class="font-semibold text-gray-900 text-sm">Event Types</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Distribution today</p>
                </div>
                <div class="h-40 flex items-center justify-center">
                    <canvas ref="doughnutChart"></canvas>
                </div>
                <div class="mt-4 space-y-2">
                    <div v-for="item in eventTypes" :key="item.label" class="flex items-center justify-between text-xs">
                        <span class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full" :style="{ background: item.color }"></span>
                            <span class="text-gray-600">{{ item.label }}</span>
                        </span>
                        <span class="font-medium text-gray-900">{{ item.value }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Events + Top IPs -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <!-- Recent Events -->
            <div class="lg:col-span-2 card">
                <div class="flex items-center justify-between p-5 border-b border-gray-50">
                    <h3 class="font-semibold text-gray-900 text-sm">Recent Security Events</h3>
                    <router-link to="/events" class="text-xs text-[#1a2b5e] font-medium hover:underline">View all →</router-link>
                </div>
                <div class="divide-y divide-gray-50">
                    <div v-for="event in recentEvents" :key="event.id"
                        class="flex items-start gap-3 px-5 py-3 hover:bg-gray-50/50 transition-colors">
                        <div class="mt-0.5 flex-shrink-0">
                            <span :class="severityDot(event.event_type)" class="w-2 h-2 rounded-full inline-block mt-1"></span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-sm font-medium text-gray-900">{{ formatEventType(event.event_type) }}</span>
                                <span :class="eventTypeBadge(event.event_type)" class="badge text-[10px]">{{ event.event_type }}</span>
                            </div>
                            <div class="text-xs text-gray-400 mt-0.5 flex items-center gap-2 flex-wrap">
                                <span class="font-mono">{{ event.ip_address }}</span>
                                <span>·</span>
                                <span>{{ event.username || 'unknown' }}</span>
                                <span>·</span>
                                <span>{{ event.source_system }}</span>
                            </div>
                        </div>
                        <div class="text-xs text-gray-400 flex-shrink-0">{{ timeAgo(event.created_at) }}</div>
                    </div>
                    <div v-if="!recentEvents.length" class="px-5 py-8 text-center text-sm text-gray-400">
                        No events yet. Connect your enterprise systems to start monitoring.
                    </div>
                </div>
            </div>

            <!-- Top IPs -->
            <div class="card">
                <div class="flex items-center justify-between p-5 border-b border-gray-50">
                    <h3 class="font-semibold text-gray-900 text-sm">Top Source IPs</h3>
                    <router-link to="/ip-monitor" class="text-xs text-[#1a2b5e] font-medium hover:underline">View all →</router-link>
                </div>
                <div class="divide-y divide-gray-50">
                    <div v-for="(ip, i) in topIps" :key="ip.ip_address" class="flex items-center gap-3 px-5 py-3">
                        <span class="text-xs font-mono text-gray-400 w-4">{{ i+1 }}</span>
                        <div class="flex-1 min-w-0">
                            <div class="text-sm font-mono font-medium text-gray-900">{{ ip.ip_address }}</div>
                            <div class="text-xs text-gray-400">{{ ip.event_count }} events</div>
                        </div>
                        <span v-if="ip.is_blocked" class="badge-danger text-[10px]">Blocked</span>
                        <span v-else-if="ip.is_suspicious" class="badge-warning text-[10px]">Suspicious</span>
                        <span v-else class="badge-neutral text-[10px]">Normal</span>
                    </div>
                    <div v-if="!topIps.length" class="px-5 py-8 text-center text-sm text-gray-400">
                        No IP data available yet.
                    </div>
                </div>
            </div>
        </div>

        <!-- Active Alerts Summary -->
        <div class="card">
            <div class="flex items-center justify-between p-5 border-b border-gray-50">
                <div class="flex items-center gap-2">
                    <h3 class="font-semibold text-gray-900 text-sm">Active Alerts</h3>
                    <span v-if="activeAlerts.length" class="badge-danger">{{ activeAlerts.length }}</span>
                </div>
                <router-link to="/alerts" class="text-xs text-[#1a2b5e] font-medium hover:underline">Manage alerts →</router-link>
            </div>
            <div v-if="activeAlerts.length" class="divide-y divide-gray-50">
                <div v-for="alert in activeAlerts.slice(0, 5)" :key="alert.id"
                    class="flex items-center gap-4 px-5 py-3 hover:bg-gray-50/50 transition-colors">
                    <div :class="alertSeverityClass(alert.severity)" class="badge text-[10px] flex-shrink-0 capitalize">
                        {{ alert.severity }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-medium text-gray-900 truncate">{{ alert.title }}</div>
                        <div class="text-xs text-gray-400">{{ alert.description }}</div>
                    </div>
                    <div class="text-xs text-gray-400 flex-shrink-0">{{ timeAgo(alert.created_at) }}</div>
                    <button @click="resolveAlert(alert.id)"
                        class="btn-secondary text-xs py-1 px-2 flex-shrink-0">
                        Resolve
                    </button>
                </div>
            </div>
            <div v-else class="px-5 py-8 text-center">
                <div class="w-10 h-10 rounded-full bg-emerald-50 flex items-center justify-center mx-auto mb-2">
                    <svg class="w-5 h-5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <p class="text-sm text-gray-500 font-medium">All clear</p>
                <p class="text-xs text-gray-400 mt-0.5">No active alerts at this time</p>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { useEventsStore } from '@/stores/events';
import StatCard from '@/components/StatCard.vue';
import axios from 'axios';
import Chart from 'chart.js/auto';
const eventsStore = useEventsStore();
const timelineChart = ref(null);
const doughnutChart = ref(null);
let timelineInstance = null;
let doughnutInstance = null;
let refreshTimer = null;

const recentEvents = ref([]);
const topIps = ref([]);
const activeAlerts = ref([]);
const chartData = ref(null);

const eventTypes = [
    { label: 'Failed Login', value: 0, color: '#ef4444' },
    { label: 'Successful Login', value: 0, color: '#10b981' },
    { label: 'Unauthorized Access', value: 0, color: '#f59e0b' },
    { label: 'Password Reset', value: 0, color: '#3b82f6' },
    { label: 'Other', value: 0, color: '#94a3b8' },
];

const statsConfig = computed(() => [
    {
        label: 'Total Events',
        value: eventsStore.stats.total_events?.toLocaleString() || '0',
        icon: 'events',
        color: 'blue',
    },
    {
        label: 'Active Alerts',
        value: eventsStore.stats.active_alerts || '0',
        icon: 'alerts',
        color: eventsStore.stats.active_alerts > 0 ? 'red' : 'green',
    },
    {
        label: 'Blocked IPs',
        value: eventsStore.stats.blocked_ips || '0',
        icon: 'shield',
        color: 'orange',
    },
    {
        label: 'Active Systems',
        value: `${eventsStore.stats.active_systems || 0} / ${eventsStore.stats.total_systems || 0}`,
        icon: 'systems',
        color: 'purple',
    },
]);

function timeAgo(dateStr) {
    const date = new Date(dateStr);
    const seconds = Math.floor((new Date() - date) / 1000);
    if (seconds < 60) return `${seconds}s ago`;
    if (seconds < 3600) return `${Math.floor(seconds / 60)}m ago`;
    if (seconds < 86400) return `${Math.floor(seconds / 3600)}h ago`;
    return `${Math.floor(seconds / 86400)}d ago`;
}

function formatEventType(type) {
    const map = {
        'failed_login': 'Failed Login Attempt',
        'successful_login': 'Successful Login',
        'unauthorized_access': 'Unauthorized Access',
        'password_reset': 'Password Reset',
        'account_lockout': 'Account Lockout',
        'suspicious_activity': 'Suspicious Activity',
    };
    return map[type] || type.replace(/_/g, ' ');
}

function severityDot(type) {
    const map = {
        'failed_login': 'bg-red-400',
        'unauthorized_access': 'bg-red-600',
        'account_lockout': 'bg-orange-400',
        'suspicious_activity': 'bg-yellow-400',
        'successful_login': 'bg-emerald-400',
        'password_reset': 'bg-blue-400',
    };
    return map[type] || 'bg-gray-400';
}

function eventTypeBadge(type) {
    const danger = ['failed_login', 'unauthorized_access', 'account_lockout'];
    const warning = ['suspicious_activity', 'password_reset'];
    if (danger.includes(type)) return 'badge-danger';
    if (warning.includes(type)) return 'badge-warning';
    return 'badge-success';
}

function alertSeverityClass(severity) {
    const map = {
        critical: 'badge-danger',
        high: 'badge-danger',
        medium: 'badge-warning',
        low: 'badge-info',
    };
    return map[severity] || 'badge-neutral';
}

async function resolveAlert(id) {
    await eventsStore.resolveAlert(id);
    activeAlerts.value = activeAlerts.value.filter(a => a.id !== id);
}

async function loadDashboardData() {
    try {
        const [eventsRes, alertsRes, ipsRes] = await Promise.all([
            axios.get('/api/events', { params: { per_page: 8 } }),
            axios.get('/api/alerts', { params: { resolved: 0, per_page: 10 } }),
            axios.get('/api/ip-addresses', { params: { per_page: 10, sort: 'event_count' } }),
        ]);

        recentEvents.value = eventsRes.data.data || [];
        activeAlerts.value = alertsRes.data.data || [];
        topIps.value = ipsRes.data.data || [];

        await eventsStore.fetchStats();
    } catch (e) {
        console.error('Dashboard load error', e);
    }
}

function initCharts() {
    // Timeline chart
    const hours = Array.from({ length: 24 }, (_, i) => {
        const h = new Date();
        h.setHours(h.getHours() - (23 - i), 0, 0, 0);
        return h.getHours() + ':00';
    });

    const ctx1 = timelineChart.value?.getContext('2d');
    if (ctx1) {
        timelineInstance = new Chart(ctx1, {
            type: 'bar',
            data: {
                labels: hours,
                datasets: [
                    {
                        label: 'Events',
                        data: Array.from({ length: 24 }, () => Math.floor(Math.random() * 50)),
                        backgroundColor: 'rgba(26,43,94,0.15)',
                        borderColor: '#1a2b5e',
                        borderWidth: 1,
                        borderRadius: 3,
                    },
                    {
                        label: 'Alerts',
                        data: Array.from({ length: 24 }, () => Math.floor(Math.random() * 10)),
                        backgroundColor: 'rgba(224,45,34,0.15)',
                        borderColor: '#e02d22',
                        borderWidth: 1,
                        borderRadius: 3,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: { font: { size: 10 }, maxTicksLimit: 8 } },
                    y: { grid: { color: '#f1f5f9' }, ticks: { font: { size: 10 } }, beginAtZero: true }
                }
            }
        });
    }

    // Doughnut chart
    const ctx2 = doughnutChart.value?.getContext('2d');
    if (ctx2) {
        doughnutInstance = new Chart(ctx2, {
            type: 'doughnut',
            data: {
                labels: ['Failed Login', 'Successful', 'Unauthorized', 'Password Reset', 'Other'],
                datasets: [{
                    data: [35, 40, 10, 8, 7],
                    backgroundColor: ['#ef4444', '#10b981', '#f59e0b', '#3b82f6', '#94a3b8'],
                    borderWidth: 0,
                    hoverOffset: 4,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: { legend: { display: false } }
            }
        });
    }
}

onMounted(async () => {
    await loadDashboardData();
    initCharts();
    refreshTimer = setInterval(loadDashboardData, 30000);
});

onUnmounted(() => {
    clearInterval(refreshTimer);
    timelineInstance?.destroy();
    doughnutInstance?.destroy();
});
</script>
