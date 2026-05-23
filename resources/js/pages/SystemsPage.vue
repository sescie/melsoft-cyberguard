<template>
    <div class="p-6 space-y-5">

        <!-- Header Actions -->
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <input v-model="search" class="input w-72" placeholder="Search systems..." @input="debouncedLoad" />
                <select v-model="statusFilter" class="input w-auto" @change="loadSystems">
                    <option value="">All Statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                    <option value="suspended">Suspended</option>
                </select>
            </div>
            <button @click="showAddModal = true" class="btn-primary">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Register System
            </button>
        </div>

        <!-- Stats Row -->
        <div class="grid grid-cols-4 gap-4">
            <div class="card p-4 text-center">
                <div class="stat-number text-2xl text-gray-900">{{ summary.total }}</div>
                <div class="text-xs text-gray-500 mt-1">Total Systems</div>
            </div>
            <div class="card p-4 text-center">
                <div class="stat-number text-2xl text-emerald-600">{{ summary.active }}</div>
                <div class="text-xs text-gray-500 mt-1">Active</div>
            </div>
            <div class="card p-4 text-center">
                <div class="stat-number text-2xl text-gray-400">{{ summary.inactive }}</div>
                <div class="text-xs text-gray-500 mt-1">Inactive</div>
            </div>
            <div class="card p-4 text-center">
                <div class="stat-number text-2xl text-red-600">{{ summary.suspended }}</div>
                <div class="text-xs text-gray-500 mt-1">Suspended</div>
            </div>
        </div>

        <!-- Systems Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-4">
            <div v-for="sys in systems" :key="sys.id"
                class="card card-hover p-5 flex flex-col gap-4 relative overflow-hidden">

                <!-- Status stripe -->
                <div class="absolute top-0 left-0 right-0 h-1 rounded-t-xl"
                    :class="statusStripe(sys.status)"></div>

                <!-- Header -->
                <div class="flex items-start justify-between pt-1">
                    <div class="flex items-center gap-3">
                        <div :class="envIconBg(sys.environment)"
                            class="w-10 h-10 rounded-xl flex items-center justify-center font-display font-bold text-sm flex-shrink-0">
                            {{ sys.name.slice(0,2).toUpperCase() }}
                        </div>
                        <div>
                            <h3 class="font-semibold text-gray-900 text-sm leading-tight">{{ sys.name }}</h3>
                            <p class="text-xs text-gray-400 font-mono">{{ sys.slug }}</p>
                        </div>
                    </div>
                    <span :class="statusBadge(sys.status)" class="badge text-[10px] capitalize flex-shrink-0">
                        {{ sys.status }}
                    </span>
                </div>

                <!-- Description -->
                <p class="text-xs text-gray-500 leading-relaxed -mt-1">{{ sys.description || 'No description provided.' }}</p>

                <!-- Stats Row -->
                <div class="grid grid-cols-3 gap-2 text-center">
                    <div class="bg-gray-50 rounded-lg py-2">
                        <div class="font-display font-bold text-gray-900 text-base">{{ (sys.event_count || 0).toLocaleString() }}</div>
                        <div class="text-[10px] text-gray-400 mt-0.5">Events</div>
                    </div>
                    <div class="bg-gray-50 rounded-lg py-2">
                        <div class="font-display font-bold text-base" :class="sys.alert_count > 0 ? 'text-red-600' : 'text-gray-900'">
                            {{ sys.alert_count || 0 }}
                        </div>
                        <div class="text-[10px] text-gray-400 mt-0.5">Alerts</div>
                    </div>
                    <div class="bg-gray-50 rounded-lg py-2">
                        <div class="text-[10px] font-medium text-gray-600 mt-1 capitalize">{{ sys.environment }}</div>
                        <div class="text-[10px] text-gray-400">Env</div>
                    </div>
                </div>

                <!-- Meta -->
                <div class="space-y-1.5 text-xs text-gray-400">
                    <div v-if="sys.contact_email" class="flex items-center gap-2">
                        <svg class="w-3 h-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                        <span>{{ sys.contact_email }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <svg class="w-3 h-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Last ping: {{ sys.last_ping_at ? timeAgo(sys.last_ping_at) : 'Never' }}</span>
                        <span v-if="sys.last_ping_at && isRecent(sys.last_ping_at)" class="relative flex h-1.5 w-1.5 ml-auto">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-emerald-500"></span>
                        </span>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex items-center gap-2 pt-1 border-t border-gray-50">
                    <button @click="openDetail(sys)" class="btn-secondary py-1.5 px-3 text-xs flex-1 justify-center">
                        View Details
                    </button>
                    <button @click="openEdit(sys)" class="btn-ghost py-1.5 px-2 text-xs" title="Edit">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                    </button>
                    <button @click="openRotateKey(sys)" class="btn-ghost py-1.5 px-2 text-xs" title="Rotate Key">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                        </svg>
                    </button>
                    <button v-if="sys.status === 'active'" @click="suspendSystem(sys)" class="btn-ghost py-1.5 px-2 text-xs text-orange-500" title="Suspend">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                        </svg>
                    </button>
                    <button v-else @click="activateSystem(sys)" class="btn-ghost py-1.5 px-2 text-xs text-emerald-500" title="Activate">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Empty state -->
            <div v-if="!systems.length && !loading" class="col-span-3 card p-16 text-center">
                <div class="w-14 h-14 rounded-2xl bg-[#1a2b5e]/5 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7 text-[#1a2b5e]/40" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M12 5l7 7-7 7"/>
                    </svg>
                </div>
                <p class="font-semibold text-gray-700">No systems registered yet</p>
                <p class="text-sm text-gray-400 mt-1">Click "Register System" to connect your first enterprise system.</p>
            </div>
        </div>

        <!-- ── Register / Edit Modal ──────────────────────────────── -->
        <Teleport to="body">
            <div v-if="showAddModal || showEditModal"
                class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 flex items-center justify-center p-4"
                @click.self="closeModals">
                <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between p-6 border-b border-gray-100">
                        <h2 class="font-display text-lg font-bold text-gray-900">
                            {{ showEditModal ? 'Edit System' : 'Register Enterprise System' }}
                        </h2>
                        <button @click="closeModals" class="btn-ghost p-1.5 rounded-lg">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    <div class="p-6 space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">System Name *</label>
                            <input v-model="form.name" class="input" placeholder="e.g. HR Portal, ERP System" />
                            <p v-if="errors.name" class="text-red-500 text-xs mt-1">{{ errors.name[0] }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Description</label>
                            <textarea v-model="form.description" class="input resize-none" rows="2" placeholder="Brief description of this system"></textarea>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Contact Email</label>
                                <input v-model="form.contact_email" type="email" class="input" placeholder="admin@company.com" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Environment</label>
                                <select v-model="form.environment" class="input">
                                    <option value="production">Production</option>
                                    <option value="staging">Staging</option>
                                    <option value="development">Development</option>
                                </select>
                            </div>
                        </div>
                        <div v-if="showEditModal">
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Status</label>
                            <select v-model="form.status" class="input">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="suspended">Suspended</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                IP Allowlist
                                <span class="font-normal text-gray-400">(optional — one per line, blank = any IP)</span>
                            </label>
                            <textarea v-model="ipAllowlistText" class="input font-mono text-xs resize-none" rows="3"
                                placeholder="203.0.113.0&#10;198.51.100.0"></textarea>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 px-6 pb-6">
                        <button @click="closeModals" class="btn-secondary">Cancel</button>
                        <button @click="submitForm" :disabled="submitting" class="btn-primary">
                            <svg v-if="submitting" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                            </svg>
                            {{ showEditModal ? 'Save Changes' : 'Register System' }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- ── New Key Reveal Modal ── -->
            <div v-if="newKeyData" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
                <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md">
                    <div class="p-6 text-center">
                        <div class="w-14 h-14 rounded-2xl bg-emerald-50 flex items-center justify-center mx-auto mb-4">
                            <svg class="w-7 h-7 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                            </svg>
                        </div>
                        <h3 class="font-display text-lg font-bold text-gray-900 mb-1">{{ newKeyData.isRotation ? 'Key Rotated' : 'System Registered' }}</h3>
                        <p class="text-sm text-gray-500 mb-5">{{ newKeyData.message }}</p>

                        <div class="bg-gray-900 rounded-xl p-4 mb-4 text-left">
                            <p class="text-[10px] text-gray-400 mb-2 uppercase tracking-wider">Secret Key — copy now, never shown again</p>
                            <p class="font-mono text-emerald-400 text-sm break-all">{{ newKeyData.secret_key }}</p>
                        </div>

                        <button @click="copyKey(newKeyData.secret_key)" class="btn-primary w-full justify-center mb-3">
                            {{ keyCopied ? '✓ Copied to Clipboard' : 'Copy Secret Key' }}
                        </button>
                        <button @click="newKeyData = null; keyCopied = false" class="btn-secondary w-full justify-center text-sm">
                            I've saved the key — close
                        </button>
                    </div>
                </div>
            </div>

            <!-- ── System Detail Modal ── -->
            <div v-if="detailSystem" class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 flex items-center justify-center p-4" @click.self="detailSystem = null">
                <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between p-6 border-b border-gray-100">
                        <div>
                            <h2 class="font-display text-lg font-bold text-gray-900">{{ detailSystem.name }}</h2>
                            <p class="text-xs text-gray-400 font-mono">{{ detailSystem.slug }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span :class="statusBadge(detailSystem.status)" class="badge capitalize">{{ detailSystem.status }}</span>
                            <button @click="detailSystem = null" class="btn-ghost p-1.5">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="p-6 space-y-5">
                        <!-- Info Grid -->
                        <div class="grid grid-cols-2 gap-4">
                            <div class="bg-gray-50 rounded-xl p-4">
                                <p class="text-xs text-gray-500 mb-1">Contact</p>
                                <p class="text-sm font-medium text-gray-900">{{ detailSystem.contact_email || '—' }}</p>
                            </div>
                            <div class="bg-gray-50 rounded-xl p-4">
                                <p class="text-xs text-gray-500 mb-1">Environment</p>
                                <p class="text-sm font-medium text-gray-900 capitalize">{{ detailSystem.environment }}</p>
                            </div>
                            <div class="bg-gray-50 rounded-xl p-4">
                                <p class="text-xs text-gray-500 mb-1">Total Events</p>
                                <p class="stat-number text-xl text-gray-900">{{ (detailSystem.event_count || 0).toLocaleString() }}</p>
                            </div>
                            <div class="bg-gray-50 rounded-xl p-4">
                                <p class="text-xs text-gray-500 mb-1">Total Alerts</p>
                                <p class="stat-number text-xl" :class="detailSystem.alert_count > 0 ? 'text-red-600' : 'text-gray-900'">
                                    {{ detailSystem.alert_count || 0 }}
                                </p>
                            </div>
                        </div>

                        <!-- IP Allowlist -->
                        <div>
                            <p class="text-xs font-semibold text-gray-700 mb-2">IP Allowlist</p>
                            <div v-if="detailSystem.allowed_ips && detailSystem.allowed_ips.length" class="flex flex-wrap gap-2">
                                <span v-for="ip in detailSystem.allowed_ips" :key="ip" class="badge-neutral font-mono text-xs">{{ ip }}</span>
                            </div>
                            <p v-else class="text-xs text-gray-400">No IP restrictions — accepts from any address.</p>
                        </div>

                        <!-- Integration Snippet -->
                        <div>
                            <p class="text-xs font-semibold text-gray-700 mb-2">Integration Example</p>
                            <pre class="bg-gray-900 text-green-400 rounded-xl p-4 text-xs font-mono overflow-x-auto">{{ integrationSnippet(detailSystem) }}</pre>
                        </div>

                        <!-- Recent Alerts -->
                        <div v-if="detailSystem.security_alerts && detailSystem.security_alerts.length">
                            <p class="text-xs font-semibold text-gray-700 mb-2">Active Alerts</p>
                            <div class="space-y-2">
                                <div v-for="alert in detailSystem.security_alerts" :key="alert.id"
                                    class="flex items-center gap-3 p-3 rounded-lg bg-red-50 border border-red-100">
                                    <span :class="severityBadge(alert.severity)" class="badge text-[10px] capitalize flex-shrink-0">{{ alert.severity }}</span>
                                    <span class="text-xs text-gray-700 flex-1">{{ alert.title }}</span>
                                    <span class="text-xs text-gray-400">{{ timeAgo(alert.created_at) }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex gap-2 pt-2 border-t border-gray-100">
                            <button @click="openRotateKey(detailSystem); detailSystem = null" class="btn-secondary text-xs py-2">
                                Rotate Secret Key
                            </button>
                            <button @click="openEdit(detailSystem); detailSystem = null" class="btn-primary text-xs py-2">
                                Edit System
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';

const systems      = ref([]);
const loading      = ref(false);
const search       = ref('');
const statusFilter = ref('');
const showAddModal  = ref(false);
const showEditModal = ref(false);
const detailSystem  = ref(null);
const editingId     = ref(null);
const newKeyData    = ref(null);
const keyCopied     = ref(false);
const submitting    = ref(false);
const errors        = ref({});
const ipAllowlistText = ref('');
let searchTimer     = null;

const form = ref({
    name: '', description: '', contact_email: '',
    environment: 'production', status: 'active',
});

const summary = computed(() => ({
    total:     systems.value.length,
    active:    systems.value.filter(s => s.status === 'active').length,
    inactive:  systems.value.filter(s => s.status === 'inactive').length,
    suspended: systems.value.filter(s => s.status === 'suspended').length,
}));

function debouncedLoad() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadSystems, 350);
}

async function loadSystems() {
    loading.value = true;
    try {
        const { data } = await axios.get('/api/systems', {
            params: { search: search.value, status: statusFilter.value, per_page: 50 }
        });
        systems.value = data.data;
    } finally {
        loading.value = false;
    }
}

async function openDetail(sys) {
    const { data } = await axios.get(`/api/systems/${sys.id}`);
    detailSystem.value = data;
}

function openEdit(sys) {
    form.value = {
        name: sys.name, description: sys.description || '',
        contact_email: sys.contact_email || '',
        environment: sys.environment, status: sys.status,
    };
    ipAllowlistText.value = (sys.allowed_ips || []).join('\n');
    editingId.value = sys.id;
    showEditModal.value = true;
    errors.value = {};
}

function openRotateKey(sys) {
    if (!confirm(`Rotate the secret key for "${sys.name}"? The old key will stop working immediately.`)) return;
    rotateKey(sys);
}

async function rotateKey(sys) {
    const { data } = await axios.post(`/api/systems/${sys.id}/rotate-key`);
    newKeyData.value = { ...data, isRotation: true };
    await loadSystems();
}

async function suspendSystem(sys) {
    if (!confirm(`Suspend "${sys.name}"? It will stop accepting events.`)) return;
    await axios.post(`/api/systems/${sys.id}/suspend`);
    await loadSystems();
}

async function activateSystem(sys) {
    await axios.post(`/api/systems/${sys.id}/activate`);
    await loadSystems();
}

async function submitForm() {
    submitting.value = true;
    errors.value = {};
    const payload = {
        ...form.value,
        allowed_ips: ipAllowlistText.value
            ? ipAllowlistText.value.split('\n').map(s => s.trim()).filter(Boolean)
            : [],
    };
    try {
        if (showEditModal.value) {
            await axios.put(`/api/systems/${editingId.value}`, payload);
            closeModals();
            await loadSystems();
        } else {
            const { data } = await axios.post('/api/systems', payload);
            closeModals();
            newKeyData.value = { ...data, isRotation: false };
            await loadSystems();
        }
    } catch (e) {
        errors.value = e.response?.data?.errors || {};
    } finally {
        submitting.value = false;
    }
}

function closeModals() {
    showAddModal.value  = false;
    showEditModal.value = false;
    editingId.value     = null;
    form.value = { name: '', description: '', contact_email: '', environment: 'production', status: 'active' };
    ipAllowlistText.value = '';
    errors.value = {};
}

async function copyKey(key) {
    await navigator.clipboard.writeText(key);
    keyCopied.value = true;
}

function timeAgo(d) {
    const s = Math.floor((new Date() - new Date(d)) / 1000);
    if (s < 60) return `${s}s ago`;
    if (s < 3600) return `${Math.floor(s/60)}m ago`;
    if (s < 86400) return `${Math.floor(s/3600)}h ago`;
    return `${Math.floor(s/86400)}d ago`;
}

function isRecent(d) {
    return (new Date() - new Date(d)) < 5 * 60 * 1000; // within 5 min
}

function statusStripe(s) {
    return { active: 'bg-emerald-500', inactive: 'bg-gray-300', suspended: 'bg-red-500' }[s] || 'bg-gray-200';
}

function statusBadge(s) {
    return { active: 'badge-success', inactive: 'badge-neutral', suspended: 'badge-danger' }[s] || 'badge-neutral';
}

function envIconBg(e) {
    return { production: 'bg-[#1a2b5e] text-white', staging: 'bg-amber-100 text-amber-700', development: 'bg-purple-100 text-purple-700' }[e] || 'bg-gray-100 text-gray-600';
}

function severityBadge(s) {
    return { critical: 'badge-danger', high: 'badge-danger', medium: 'badge-warning', low: 'badge-info' }[s] || 'badge-neutral';
}

function integrationSnippet(sys) {
    return `curl -X POST ${window.location.origin}/api/ingest/event \\
  -H "Authorization: Bearer <YOUR_SECRET_KEY>" \\
  -H "Content-Type: application/json" \\
  -d '{
    "event_type": "failed_login",
    "ip_address": "203.0.113.45",
    "username": "john.doe"
  }'

# System: ${sys.name}
# Environment: ${sys.environment}
# Registered: ${new Date(sys.created_at).toLocaleDateString()}`;
}

onMounted(loadSystems);
</script>
