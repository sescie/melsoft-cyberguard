<template>
    <div class="p-6 space-y-4">
        <!-- Filters Bar -->
        <div class="card p-4">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex-1 min-w-48">
                    <input v-model="filters.search" class="input" placeholder="Search by username, IP, or system..." @input="debouncedSearch" />
                </div>
                <select v-model="filters.event_type" class="input w-auto" @change="loadEvents">
                    <option value="">All Event Types</option>
                    <option v-for="t in eventTypeOptions" :key="t.value" :value="t.value">{{ t.label }}</option>
                </select>
                <select v-model="filters.per_page" class="input w-auto" @change="loadEvents">
                    <option value="25">25 per page</option>
                    <option value="50">50 per page</option>
                    <option value="100">100 per page</option>
                </select>
                <button @click="loadEvents" class="btn-secondary">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Refresh
                </button>
            </div>
        </div>

        <!-- Table -->
        <div class="card">
            <div class="flex items-center justify-between p-4 border-b border-gray-50">
                <h3 class="font-semibold text-gray-900 text-sm">Security Events
                    <span class="ml-2 text-gray-400 font-normal">{{ pagination.total.toLocaleString() }} total</span>
                </h3>
                <div v-if="eventsStore.loading" class="flex items-center gap-2 text-xs text-gray-400">
                    <svg class="w-3 h-3 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                    </svg>
                    Loading...
                </div>
            </div>

            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>Event Type</th>
                            <th>Username</th>
                            <th>IP Address</th>
                            <th>Source System</th>
                            <th>Location</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="event in eventsStore.events" :key="event.id" class="fade-in">
                            <td class="font-mono text-xs whitespace-nowrap">{{ formatDate(event.created_at) }}</td>
                            <td>
                                <span :class="eventBadgeClass(event.event_type)" class="badge text-[10px] capitalize">
                                    {{ formatEventType(event.event_type) }}
                                </span>
                            </td>
                            <td class="font-mono text-xs">{{ event.username || '—' }}</td>
                            <td class="font-mono text-xs">{{ event.ip_address }}</td>
                            <td class="text-xs">{{ event.source_system }}</td>
                            <td class="text-xs text-gray-400">{{ event.location || '—' }}</td>
                            <td>
                                <span :class="event.is_suspicious ? 'badge-danger' : 'badge-success'" class="badge text-[10px]">
                                    {{ event.is_suspicious ? 'Suspicious' : 'Normal' }}
                                </span>
                            </td>
                        </tr>
                        <tr v-if="!eventsStore.events.length && !eventsStore.loading">
                            <td colspan="7" class="text-center py-12 text-gray-400 text-sm">No events found</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="flex items-center justify-between p-4 border-t border-gray-50">
                <p class="text-xs text-gray-400">
                    Page {{ pagination.current_page }} of {{ pagination.last_page }}
                </p>
                <div class="flex items-center gap-2">
                    <button @click="prevPage" :disabled="pagination.current_page <= 1" class="btn-secondary py-1 px-3 text-xs disabled:opacity-40">← Prev</button>
                    <button @click="nextPage" :disabled="pagination.current_page >= pagination.last_page" class="btn-secondary py-1 px-3 text-xs disabled:opacity-40">Next →</button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useEventsStore } from '@/stores/events';

const eventsStore = useEventsStore();

const filters = ref({ search: '', event_type: '', per_page: 25, page: 1 });
const pagination = computed(() => eventsStore.pagination);
let searchTimer = null;

const eventTypeOptions = [
    { value: 'failed_login', label: 'Failed Login' },
    { value: 'successful_login', label: 'Successful Login' },
    { value: 'unauthorized_access', label: 'Unauthorized Access' },
    { value: 'password_reset', label: 'Password Reset' },
    { value: 'account_lockout', label: 'Account Lockout' },
    { value: 'suspicious_activity', label: 'Suspicious Activity' },
];

function debouncedSearch() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadEvents, 400);
}

function formatDate(dateStr) {
    return new Date(dateStr).toLocaleString('en-US', {
        month: 'short', day: 'numeric',
        hour: '2-digit', minute: '2-digit', second: '2-digit'
    });
}

function formatEventType(type) {
    const map = {
        failed_login: 'Failed Login',
        successful_login: 'Login',
        unauthorized_access: 'Unauthorized',
        password_reset: 'Pwd Reset',
        account_lockout: 'Lockout',
        suspicious_activity: 'Suspicious',
    };
    return map[type] || type;
}

function eventBadgeClass(type) {
    const danger = ['failed_login', 'unauthorized_access', 'account_lockout', 'suspicious_activity'];
    return danger.includes(type) ? 'badge-danger' : 'badge-success';
}

async function loadEvents() {
    filters.value.page = 1;
    await eventsStore.fetchEvents({ ...filters.value });
}

async function nextPage() {
    filters.value.page++;
    await eventsStore.fetchEvents({ ...filters.value });
}

async function prevPage() {
    filters.value.page--;
    await eventsStore.fetchEvents({ ...filters.value });
}

onMounted(loadEvents);
</script>
