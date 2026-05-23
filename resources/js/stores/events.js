import { defineStore } from 'pinia';
import { ref } from 'vue';
import axios from 'axios';

export const useEventsStore = defineStore('events', () => {
    const events = ref([]);
    const alerts = ref([]);
    const stats = ref({
        total_events: 0,
        active_alerts: 0,
        blocked_ips: 0,
        monitored_users: 0,
        critical_alerts: 0,
        events_last_hour: 0,
    });
    const loading = ref(false);
    const pagination = ref({ current_page: 1, last_page: 1, total: 0 });

    async function fetchStats() {
        try {
            const { data } = await axios.get('/api/stats');
            stats.value = data;
        } catch (e) {
            console.error('Failed to fetch stats', e);
        }
    }

    async function fetchEvents(params = {}) {
        loading.value = true;
        try {
            const { data } = await axios.get('/api/events', { params });
            events.value = data.data;
            pagination.value = {
                current_page: data.current_page,
                last_page: data.last_page,
                total: data.total,
            };
        } catch (e) {
            console.error('Failed to fetch events', e);
        } finally {
            loading.value = false;
        }
    }

    async function fetchAlerts(params = {}) {
        loading.value = true;
        try {
            const { data } = await axios.get('/api/alerts', { params });
            alerts.value = data.data;
            pagination.value = {
                current_page: data.current_page,
                last_page: data.last_page,
                total: data.total,
            };
        } catch (e) {
            console.error('Failed to fetch alerts', e);
        } finally {
            loading.value = false;
        }
    }

    async function resolveAlert(id) {
        await axios.patch(`/api/alerts/${id}/resolve`);
        alerts.value = alerts.value.map(a =>
            a.id === id ? { ...a, resolved: true, resolved_at: new Date().toISOString() } : a
        );
        stats.value.active_alerts = Math.max(0, stats.value.active_alerts - 1);
    }

    function addEvent(event) {
        events.value.unshift(event);
        if (events.value.length > 100) events.value.pop();
        stats.value.total_events++;
        stats.value.events_last_hour++;
    }

    function addAlert(alert) {
        alerts.value.unshift(alert);
        stats.value.active_alerts++;
        if (alert.severity === 'critical') stats.value.critical_alerts++;
    }

    return {
        events, alerts, stats, loading, pagination,
        fetchStats, fetchEvents, fetchAlerts, resolveAlert, addEvent, addAlert
    };
});
