<template>
    <div class="p-6 space-y-4">
        <!-- Filter Bar -->
        <div class="card p-4">
            <div class="flex flex-wrap items-center gap-3">
                <select v-model="filters.severity" class="input w-auto" @change="loadAlerts">
                    <option value="">All Severities</option>
                    <option value="critical">Critical</option>
                    <option value="high">High</option>
                    <option value="medium">Medium</option>
                    <option value="low">Low</option>
                </select>
                <select v-model="filters.resolved" class="input w-auto" @change="loadAlerts">
                    <option value="0">Active Alerts</option>
                    <option value="1">Resolved</option>
                    <option value="">All</option>
                </select>
                <button @click="loadAlerts" class="btn-secondary">Refresh</button>
                <div class="ml-auto flex gap-2">
                    <span class="badge-danger">{{ criticalCount }} Critical</span>
                    <span class="badge-warning">{{ highCount }} High</span>
                </div>
            </div>
        </div>

        <!-- Alerts List -->
        <div class="space-y-3">
            <div v-for="alert in eventsStore.alerts" :key="alert.id"
                :class="['card p-4 border-l-4', severityBorder(alert.severity), alert.resolved ? 'opacity-60' : '']">
                <div class="flex items-start gap-4">
                    <!-- Severity Icon -->
                    <div :class="severityIconBg(alert.severity)" class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                        <svg class="w-4 h-4" :class="severityIconColor(alert.severity)" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h4 class="font-semibold text-gray-900 text-sm">{{ alert.title }}</h4>
                            <span :class="severityBadge(alert.severity)" class="badge text-[10px] capitalize">{{ alert.severity }}</span>
                            <span v-if="alert.resolved" class="badge-success text-[10px]">Resolved</span>
                        </div>
                        <p class="text-sm text-gray-500 mt-1">{{ alert.description }}</p>
                        <div class="flex items-center gap-4 mt-2 text-xs text-gray-400 flex-wrap">
                            <span v-if="alert.ip_address" class="font-mono flex items-center gap-1">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3"/>
                                </svg>
                                {{ alert.ip_address }}
                            </span>
                            <span v-if="alert.username" class="flex items-center gap-1">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                {{ alert.username }}
                            </span>
                            <span>{{ formatDate(alert.created_at) }}</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 flex-shrink-0">
                        <button v-if="!alert.resolved" @click="resolve(alert.id)" class="btn-secondary py-1.5 px-3 text-xs">
                            ✓ Resolve
                        </button>
                        <button v-if="alert.ip_address && !alert.resolved" @click="blockIp(alert.ip_address)" class="btn-danger py-1.5 px-3 text-xs">
                            Block IP
                        </button>
                    </div>
                </div>
            </div>

            <div v-if="!eventsStore.alerts.length && !eventsStore.loading" class="card p-12 text-center">
                <div class="w-12 h-12 rounded-full bg-emerald-50 flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <p class="text-gray-700 font-semibold">No alerts</p>
                <p class="text-sm text-gray-400 mt-1">{{ filters.resolved === '0' ? 'No active alerts at this time.' : 'No alerts match your filter.' }}</p>
            </div>
        </div>

        <!-- Pagination -->
        <div v-if="eventsStore.pagination.last_page > 1" class="flex justify-center gap-2">
            <button @click="prevPage" :disabled="eventsStore.pagination.current_page <= 1" class="btn-secondary py-1 px-3 text-xs">← Prev</button>
            <button @click="nextPage" :disabled="eventsStore.pagination.current_page >= eventsStore.pagination.last_page" class="btn-secondary py-1 px-3 text-xs">Next →</button>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useEventsStore } from '@/stores/events';
import axios from 'axios';

const eventsStore = useEventsStore();
const filters = ref({ severity: '', resolved: '0', page: 1 });

const criticalCount = computed(() => eventsStore.alerts.filter(a => a.severity === 'critical' && !a.resolved).length);
const highCount = computed(() => eventsStore.alerts.filter(a => a.severity === 'high' && !a.resolved).length);

function formatDate(d) {
    return new Date(d).toLocaleString('en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
}

function severityBorder(s) {
    return { critical: 'border-red-500', high: 'border-orange-400', medium: 'border-amber-400', low: 'border-blue-300' }[s] || 'border-gray-200';
}
function severityIconBg(s) {
    return { critical: 'bg-red-50', high: 'bg-orange-50', medium: 'bg-amber-50', low: 'bg-blue-50' }[s] || 'bg-gray-50';
}
function severityIconColor(s) {
    return { critical: 'text-red-600', high: 'text-orange-500', medium: 'text-amber-500', low: 'text-blue-500' }[s] || 'text-gray-500';
}
function severityBadge(s) {
    return { critical: 'badge-danger', high: 'badge-danger', medium: 'badge-warning', low: 'badge-info' }[s] || 'badge-neutral';
}

async function resolve(id) {
    await eventsStore.resolveAlert(id);
}

async function blockIp(ip) {
    try {
        await axios.post('/api/ip-addresses/block', { ip_address: ip });
        alert(`IP ${ip} has been blocked.`);
    } catch (e) {
        alert('Failed to block IP.');
    }
}

async function loadAlerts() {
    filters.value.page = 1;
    await eventsStore.fetchAlerts({ ...filters.value });
}

async function nextPage() { filters.value.page++; await eventsStore.fetchAlerts({ ...filters.value }); }
async function prevPage() { filters.value.page--; await eventsStore.fetchAlerts({ ...filters.value }); }

onMounted(loadAlerts);
</script>
