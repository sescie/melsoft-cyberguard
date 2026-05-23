<template>
    <div class="p-6 space-y-4">
        <!-- Block IP Form -->
        <div class="card p-5">
            <h3 class="font-semibold text-gray-900 text-sm mb-3">Block IP Address</h3>
            <div class="flex gap-3">
                <input v-model="newIp" class="input flex-1" placeholder="Enter IP address (e.g. 192.168.1.100)" @keyup.enter="blockIp" />
                <input v-model="blockReason" class="input flex-1" placeholder="Reason (optional)" @keyup.enter="blockIp" />
                <button @click="blockIp" :disabled="!newIp || blocking" class="btn-danger flex-shrink-0">
                    {{ blocking ? 'Blocking...' : 'Block IP' }}
                </button>
            </div>
            <p v-if="blockMessage" :class="blockSuccess ? 'text-emerald-600' : 'text-red-600'" class="text-xs mt-2">{{ blockMessage }}</p>
        </div>

        <!-- Filters -->
        <div class="card p-4">
            <div class="flex flex-wrap gap-3 items-center">
                <input v-model="filters.search" class="input flex-1 min-w-48" placeholder="Search IPs..." @input="debouncedLoad" />
                <select v-model="filters.status" class="input w-auto" @change="loadIps">
                    <option value="">All IPs</option>
                    <option value="blocked">Blocked Only</option>
                    <option value="suspicious">Suspicious Only</option>
                </select>
            </div>
        </div>

        <!-- IP Table -->
        <div class="card">
            <div class="p-4 border-b border-gray-50 flex items-center justify-between">
                <h3 class="font-semibold text-gray-900 text-sm">IP Address Monitor</h3>
                <div class="flex gap-2 text-xs">
                    <span class="badge-danger">{{ blockedCount }} Blocked</span>
                    <span class="badge-warning">{{ suspiciousCount }} Suspicious</span>
                </div>
            </div>

            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>IP Address</th>
                            <th>Status</th>
                            <th>Event Count</th>
                            <th>Failed Logins</th>
                            <th>Last Seen</th>
                            <th>Blocked Reason</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="ip in ipList" :key="ip.id" :class="ip.is_blocked ? 'bg-red-50/30' : ''">
                            <td class="font-mono font-medium">{{ ip.ip_address }}</td>
                            <td>
                                <span v-if="ip.is_blocked" class="badge-danger text-[10px]">Blocked</span>
                                <span v-else-if="ip.is_suspicious" class="badge-warning text-[10px]">Suspicious</span>
                                <span v-else class="badge-success text-[10px]">Normal</span>
                            </td>
                            <td class="font-mono">{{ ip.event_count }}</td>
                            <td class="font-mono" :class="ip.failed_login_count > 5 ? 'text-red-600 font-semibold' : ''">{{ ip.failed_login_count }}</td>
                            <td class="text-xs text-gray-400">{{ formatDate(ip.last_seen_at) }}</td>
                            <td class="text-xs text-gray-500 max-w-xs truncate">{{ ip.blocked_reason || '—' }}</td>
                            <td>
                                <div class="flex gap-2">
                                    <button v-if="!ip.is_blocked" @click="blockExistingIp(ip)" class="btn-danger py-1 px-2 text-xs">Block</button>
                                    <button v-else @click="unblockIp(ip)" class="btn-secondary py-1 px-2 text-xs">Unblock</button>
                                    <button @click="viewEvents(ip.ip_address)" class="btn-ghost py-1 px-2 text-xs">Events</button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!ipList.length">
                            <td colspan="7" class="text-center py-10 text-gray-400 text-sm">No IP addresses recorded yet</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="flex items-center justify-between p-4 border-t border-gray-50">
                <p class="text-xs text-gray-400">Page {{ pagination.current_page }} of {{ pagination.last_page }}</p>
                <div class="flex gap-2">
                    <button @click="prevPage" :disabled="pagination.current_page <= 1" class="btn-secondary py-1 px-3 text-xs">← Prev</button>
                    <button @click="nextPage" :disabled="pagination.current_page >= pagination.last_page" class="btn-secondary py-1 px-3 text-xs">Next →</button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import axios from 'axios';

const router = useRouter();
const ipList = ref([]);
const pagination = ref({ current_page: 1, last_page: 1 });
const filters = ref({ search: '', status: '', page: 1 });
const newIp = ref('');
const blockReason = ref('');
const blocking = ref(false);
const blockMessage = ref('');
const blockSuccess = ref(false);
let searchTimer = null;

const blockedCount = computed(() => ipList.value.filter(i => i.is_blocked).length);
const suspiciousCount = computed(() => ipList.value.filter(i => i.is_suspicious && !i.is_blocked).length);

function formatDate(d) {
    if (!d) return '—';
    return new Date(d).toLocaleString('en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
}

function debouncedLoad() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadIps, 400);
}

async function loadIps() {
    try {
        const { data } = await axios.get('/api/ip-addresses', { params: { ...filters.value } });
        ipList.value = data.data;
        pagination.value = { current_page: data.current_page, last_page: data.last_page };
    } catch (e) {
        console.error(e);
    }
}

async function blockIp() {
    if (!newIp.value) return;
    blocking.value = true;
    blockMessage.value = '';
    try {
        await axios.post('/api/ip-addresses/block', {
            ip_address: newIp.value,
            reason: blockReason.value
        });
        blockMessage.value = `IP ${newIp.value} has been blocked successfully.`;
        blockSuccess.value = true;
        newIp.value = '';
        blockReason.value = '';
        await loadIps();
    } catch (e) {
        blockMessage.value = e.response?.data?.message || 'Failed to block IP.';
        blockSuccess.value = false;
    } finally {
        blocking.value = false;
    }
}

async function blockExistingIp(ip) {
    try {
        await axios.post('/api/ip-addresses/block', { ip_address: ip.ip_address, reason: 'Manually blocked' });
        await loadIps();
    } catch (e) { console.error(e); }
}

async function unblockIp(ip) {
    try {
        await axios.post('/api/ip-addresses/unblock', { ip_address: ip.ip_address });
        await loadIps();
    } catch (e) { console.error(e); }
}

function viewEvents(ip) {
    router.push({ name: 'events', query: { ip } });
}

async function nextPage() { filters.value.page++; await loadIps(); }
async function prevPage() { filters.value.page--; await loadIps(); }

onMounted(loadIps);
</script>
