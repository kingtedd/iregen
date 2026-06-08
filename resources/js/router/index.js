import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const basePath = import.meta.env.VITE_ROUTER_BASE || '/'

const routes = [
    {
        path: '/login',
        name: 'login',
        component: () => import('@/views/auth/LoginView.vue'),
        meta: { guest: true },
    },
    {
        path: '/',
        component: () => import('@/components/layout/AppLayout.vue'),
        meta: { requiresAuth: true },
        children: [
            {
                path: '',
                redirect: '/dashboard',
            },
            {
                path: 'dashboard',
                name: 'dashboard',
                component: () => import('@/views/dashboard/DashboardView.vue'),
                meta: { title: 'Dashboard' },
            },
            {
                path: 'users',
                name: 'users',
                component: () => import('@/views/users/UsersView.vue'),
                meta: { title: 'Users' },
            },
            {
                path: 'roles',
                name: 'roles',
                component: () => import('@/views/roles/RolesView.vue'),
                meta: { title: 'Roles' },
            },
            {
                path: 'data-sources',
                name: 'data-sources',
                component: () => import('@/views/data-sources/DataSourcesView.vue'),
                meta: { title: 'Data Sources' },
            },
            {
                path: 'global-variables',
                name: 'global-variables',
                component: () => import('@/views/global-variables/GlobalVariablesView.vue'),
                meta: { title: 'Global Variables' },
            },
            {
                path: 'api-definitions',
                name: 'api-definitions',
                component: () => import('@/views/api-definitions/ApiDefinitionsView.vue'),
                meta: { title: 'API Definitions' },
            },
            {
                path: 'flows',
                name: 'flows',
                component: () => import('@/views/flows/FlowOrchestrationsView.vue'),
                meta: { title: 'Flow Orchestration' },
            },
            {
                path: 'flows/templates',
                name: 'flow-templates',
                component: () => import('@/views/flows/FlowTemplatesListView.vue'),
                meta: { title: 'Flow Templates' },
            },
            {
                path: 'data-manipulations',
                name: 'data-manipulations',
                component: () => import('@/views/data-manipulations/DataManipulationsView.vue'),
                meta: { title: 'Data Manipulations' },
            },
            {
                path: 'data-analyses',
                name: 'data-analyses',
                component: () => import('@/views/data-analyses/DataAnalysesView.vue'),
                meta: { title: 'Data Analyses' },
            },
            {
                path: 'table-views',
                name: 'table-views',
                component: () => import('@/views/table-views/TableViewsView.vue'),
                meta: { title: 'Table Views' },
            },
            {
                path: 'reports',
                name: 'reports',
                component: () => import('@/views/reports/ReportTemplatesView.vue'),
                meta: { title: 'Report Templates' },
            },
            {
                path: 'report-jobs',
                name: 'report-jobs',
                component: () => import('@/views/reports/ReportJobsView.vue'),
                meta: { title: 'Report Jobs' },
            },
            {
                path: 'notifications',
                name: 'notifications',
                component: () => import('@/views/notifications/NotificationsView.vue'),
                meta: { title: 'Notifications' },
            },
            {
                path: 'tenants',
                name: 'tenants',
                component: () => import('@/views/tenants/TenantsView.vue'),
                meta: { title: 'Tenants' },
            },
            {
                path: 'menus',
                name: 'menus',
                component: () => import('@/views/menus/MenusView.vue'),
                meta: { title: 'Menu Items' },
            },
            {
                path: 'modules',
                name: 'modules',
                component: () => import('@/views/modules/ModulesView.vue'),
                meta: { title: 'Modules' },
            },
            {
                path: 'settings',
                name: 'settings',
                component: () => import('@/views/settings/SettingsView.vue'),
                meta: { title: 'Settings' },
            },
            {
                path: 'opensheet',
                name: 'opensheet',
                component: () => import('@/views/opensheet/OpensheetView.vue'),
                meta: { title: 'OpenSheet Sync' },
            },
            {
                path: 'integrations',
                name: 'integrations',
                component: () => import('@/views/integrations/IntegrationsView.vue'),
                meta: { title: 'Legacy Integrations' },
            },
            {
                path: 'scheduled-jobs',
                name: 'scheduled-jobs',
                component: () => import('@/views/scheduled-jobs/ScheduledJobsView.vue'),
                meta: { title: 'Scheduled Jobs' },
            },
            {
                path: 'notification-templates',
                name: 'notification-templates',
                component: () => import('@/views/notification-templates/NotificationTemplatesView.vue'),
                meta: { title: 'Notification Templates' },
            },
        ],
    },
    {
        path: '/:pathMatch(.*)*',
        redirect: '/',
    },
]

const router = createRouter({
    history: createWebHistory(basePath),
    routes,
})

router.beforeEach(async (to) => {
    const auth = useAuthStore()

    if (to.meta.requiresAuth && !auth.isAuthenticated) {
        return { name: 'login' }
    }

    if (to.meta.guest && auth.isAuthenticated) {
        return { name: 'dashboard' }
    }
})

export default router
