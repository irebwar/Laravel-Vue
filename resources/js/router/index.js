import { createRouter, createWebHistory } from 'vue-router';
import { useAuth } from '@/stores/auth';
import PublicLayout from '@/layouts/PublicLayout.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import HomeView from '@/views/public/HomeView.vue';
import PostDetailView from '@/views/public/PostDetailView.vue';
import AdminLoginView from '@/views/admin/AdminLoginView.vue';
import DashboardView from '@/views/admin/DashboardView.vue';
import PostsManagerView from '@/views/admin/PostsManagerView.vue';
import CategoriesManagerView from '@/views/admin/CategoriesManagerView.vue';
import UsersManagerView from '@/views/admin/UsersManagerView.vue';
import AuditLogsView from '@/views/admin/AuditLogsView.vue';

const routes = [
    {
        path: '/',
        component: PublicLayout,
        children: [
            {
                path: '',
                name: 'public.home',
                component: HomeView,
                meta: { title: 'Articles' },
            },
            {
                path: 'posts/:slug',
                name: 'public.post',
                component: PostDetailView,
                meta: { title: 'Article' },
            },
        ],
    },
    {
        path: '/admin/login',
        name: 'admin.login',
        component: AdminLoginView,
        meta: { title: 'Panel Login', guestOnly: true },
    },
    {
        path: '/admin',
        component: AdminLayout,
        meta: { requiresPanel: true },
        children: [
            {
                path: '',
                name: 'admin.dashboard',
                component: DashboardView,
                meta: { title: 'Dashboard' },
            },
            {
                path: 'posts',
                name: 'admin.posts',
                component: PostsManagerView,
                meta: { title: 'Manage Posts' },
            },
            {
                path: 'categories',
                name: 'admin.categories',
                component: CategoriesManagerView,
                meta: { title: 'Manage Categories', requiresAdminOnly: true },
            },
            {
                path: 'users',
                name: 'admin.users',
                component: UsersManagerView,
                meta: { title: 'Users & Roles', requiresAdminOnly: true },
            },
            {
                path: 'audit-logs',
                name: 'admin.audit-logs',
                component: AuditLogsView,
                meta: { title: 'Audit Logs', requiresAdminOnly: true },
            },
        ],
    },
    {
        path: '/:pathMatch(.*)*',
        redirect: '/',
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior() {
        return { top: 0 };
    },
});

router.beforeEach(async (to) => {
    const auth = useAuth();
    await auth.fetchUser();

    if (to.meta.requiresPanel && !auth.canAccessPanel.value) {
        return {
            name: 'admin.login',
            query: { redirect: to.fullPath },
        };
    }

    if (to.meta.requiresAdminOnly && !auth.isAdmin.value) {
        return { name: 'admin.dashboard' };
    }

    if (to.meta.guestOnly && auth.canAccessPanel.value) {
        return { name: 'admin.dashboard' };
    }

    document.title = to.meta.title ? `${to.meta.title} — LaraVue` : 'LaraVue';
    return true;
});

export default router;
