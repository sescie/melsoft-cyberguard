import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const LoginPage      = () => import('@/pages/LoginPage.vue');
const DashboardLayout = () => import('@/pages/DashboardLayout.vue');
const DashboardHome  = () => import('@/pages/DashboardHome.vue');
const EventsPage     = () => import('@/pages/EventsPage.vue');
const AlertsPage     = () => import('@/pages/AlertsPage.vue');
const IPMonitorPage  = () => import('@/pages/IPMonitorPage.vue');
const UsersPage      = () => import('@/pages/UsersPage.vue');
const SystemsPage    = () => import('@/pages/SystemsPage.vue');
const SettingsPage   = () => import('@/pages/SettingsPage.vue');
const ApiDocsPage    = () => import('@/pages/ApiDocsPage.vue');

const routes = [
    { path: '/login', name: 'login', component: LoginPage, meta: { guest: true } },
    {
        path: '/',
        component: DashboardLayout,
        meta: { requiresAuth: true },
        children: [
            { path: '',         name: 'dashboard',  component: DashboardHome },
            { path: 'events',   name: 'events',     component: EventsPage },
            { path: 'alerts',   name: 'alerts',     component: AlertsPage },
            { path: 'ip-monitor', name: 'ip-monitor', component: IPMonitorPage },
            { path: 'users',    name: 'users',      component: UsersPage },
            { path: 'systems',  name: 'systems',    component: SystemsPage },
            { path: 'settings', name: 'settings',   component: SettingsPage },
            { path: 'api-docs', name: 'api-docs',   component: ApiDocsPage },
        ]
    },
    { path: '/:pathMatch(.*)*', redirect: '/' }
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior: () => ({ top: 0 }),
});

router.beforeEach(async (to, from, next) => {
    const auth = useAuthStore();
    if (to.meta.requiresAuth && !auth.isAuthenticated) next({ name: 'login' });
    else if (to.meta.guest && auth.isAuthenticated) next({ name: 'dashboard' });
    else next();
});

export default router;
