<template>
    <div class="p-6 space-y-4">
        <!-- Search -->
        <div class="card p-4">
            <input v-model="search" class="input max-w-sm" placeholder="Search by username..." @input="debouncedLoad" />
        </div>

        <!-- Table -->
        <div class="card">
            <div class="p-4 border-b border-gray-50">
                <h3 class="font-semibold text-gray-900 text-sm">Monitored User Activity</h3>
            </div>
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Total Events</th>
                            <th>Failed Logins</th>
                            <th>Successful Logins</th>
                            <th>Last Active</th>
                            <th>Risk Level</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="user in users" :key="user.username">
                            <td class="font-mono font-medium">{{ user.username }}</td>
                            <td class="font-mono">{{ user.total_events }}</td>
                            <td class="font-mono" :class="user.failed_logins > 5 ? 'text-red-600 font-semibold' : ''">{{ user.failed_logins }}</td>
                            <td class="font-mono text-emerald-600">{{ user.successful_logins }}</td>
                            <td class="text-xs text-gray-400">{{ formatDate(user.last_seen) }}</td>
                            <td>
                                <span :class="riskBadge(user.failed_logins)" class="badge text-[10px]">
                                    {{ riskLabel(user.failed_logins) }}
                                </span>
                            </td>
                        </tr>
                        <tr v-if="!users.length">
                            <td colspan="6" class="text-center py-10 text-gray-400 text-sm">No user activity recorded yet</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';

const users = ref([]);
const search = ref('');
let searchTimer = null;

function formatDate(d) {
    if (!d) return '—';
    return new Date(d).toLocaleString('en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
}

function riskBadge(failed) {
    if (failed >= 10) return 'badge-danger';
    if (failed >= 5) return 'badge-warning';
    return 'badge-success';
}

function riskLabel(failed) {
    if (failed >= 10) return 'High Risk';
    if (failed >= 5) return 'Medium Risk';
    return 'Low Risk';
}

function debouncedLoad() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadUsers, 400);
}

async function loadUsers() {
    try {
        const { data } = await axios.get('/api/users/activity', { params: { search: search.value } });
        users.value = data;
    } catch (e) {
        console.error(e);
    }
}

onMounted(loadUsers);
</script>
