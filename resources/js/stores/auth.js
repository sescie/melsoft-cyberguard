import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import axios from 'axios';

export const useAuthStore = defineStore('auth', () => {
    const user = ref(null);
    const loading = ref(false);
    const error = ref(null);

    const isAuthenticated = computed(() => !!user.value);

    async function checkAuth() {
        try {
            const response = await axios.get('/api/user');
            user.value = response.data;
        } catch {
            user.value = null;
        }
    }

    async function login(email, password) {
        loading.value = true;
        error.value = null;
        try {
            // Get CSRF cookie first
            await axios.get('/sanctum/csrf-cookie');
            // Login and get user directly from the response
            const response = await axios.post('/login', { email, password });
            user.value = response.data.user;
            return true;
        } catch (err) {
            error.value = err.response?.data?.message || 'Invalid credentials';
            return false;
        } finally {
            loading.value = false;
        }
    }

    async function logout() {
        try {
            await axios.post('/logout');
        } finally {
            user.value = null;
        }
    }

    return { user, loading, error, isAuthenticated, checkAuth, login, logout };
});
