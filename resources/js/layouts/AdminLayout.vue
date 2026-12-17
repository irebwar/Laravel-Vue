<script setup>
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import {
    Activity,
    ExternalLink,
    FileText,
    FolderKanban,
    LayoutDashboard,
    LogOut,
    Menu,
    ShieldCheck,
    Users,
    X,
} from 'lucide-vue-next';
import { useAuth } from '@/stores/auth';

const router = useRouter();
const { user, isAdmin, logout } = useAuth();
const mobileOpen = ref(false);

const navItems = computed(() => {
    const items = [
        { name: 'admin.dashboard', label: 'Dashboard', icon: LayoutDashboard },
        { name: 'admin.posts', label: 'Posts', icon: FileText },
    ];

    if (isAdmin.value) {
        items.push(
            { name: 'admin.categories', label: 'Categories', icon: FolderKanban },
            { name: 'admin.users', label: 'Users & Roles', icon: Users },
            { name: 'admin.audit-logs', label: 'Audit Logs', icon: Activity },
        );
    }

    return items;
});

async function handleLogout() {
    await logout();
    await router.push({ name: 'admin.login' });
}
</script>

<template>
    <div class="min-h-screen bg-slate-100 text-slate-900 lg:flex">
        <!-- Mobile backdrop -->
        <div
            v-if="mobileOpen"
            class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden"
            @click="mobileOpen = false"
        />

        <!-- Sidebar -->
        <aside
            :class="[
                'fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-slate-900 text-slate-100 transition-transform duration-200 lg:static lg:translate-x-0',
                mobileOpen ? 'translate-x-0' : '-translate-x-full',
            ]"
        >
            <div class="flex h-16 items-center justify-between border-b border-slate-800 px-5">
                <router-link :to="{ name: 'admin.dashboard' }" class="flex items-center gap-2.5 font-semibold text-white">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-500 text-white">
                        <ShieldCheck class="h-5 w-5" />
                    </span>
                    <span>LaraVue Admin</span>
                </router-link>
                <button class="rounded-lg p-1 text-slate-400 hover:text-white lg:hidden" @click="mobileOpen = false">
                    <X class="h-5 w-5" />
                </button>
            </div>

            <nav class="flex-1 space-y-1 px-3 py-4">
                <router-link
                    v-for="item in navItems"
                    :key="item.name"
                    :to="{ name: item.name }"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-300 transition hover:bg-slate-800 hover:text-white"
                    exact-active-class="bg-indigo-600 text-white shadow-sm hover:bg-indigo-600"
                    @click="mobileOpen = false"
                >
                    <component :is="item.icon" class="h-4 w-4 shrink-0" />
                    <span>{{ item.label }}</span>
                </router-link>

                <div class="pt-4">
                    <router-link
                        :to="{ name: 'public.home' }"
                        class="flex items-center gap-3 rounded-lg border border-slate-700/80 px-3 py-2.5 text-sm font-medium text-slate-300 transition hover:bg-slate-800 hover:text-white"
                    >
                        <ExternalLink class="h-4 w-4 shrink-0" />
                        <span>View Public Site</span>
                    </router-link>
                </div>
            </nav>

            <div class="border-t border-slate-800 p-4">
                <div class="mb-3 flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-indigo-500/20 text-sm font-semibold text-indigo-300">
                        {{ user?.name?.charAt(0)?.toUpperCase() || 'A' }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <p class="truncate text-sm font-medium text-white">{{ user?.name }}</p>
                            <span class="rounded bg-indigo-500/20 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-indigo-300">
                                {{ user?.role || 'admin' }}
                            </span>
                        </div>
                        <p class="truncate text-xs text-slate-400">{{ user?.email }}</p>
                    </div>
                </div>
                <button
                    type="button"
                    class="flex w-full items-center justify-center gap-2 rounded-lg bg-slate-800 px-3 py-2 text-sm font-medium text-slate-200 transition hover:bg-rose-600 hover:text-white"
                    @click="handleLogout"
                >
                    <LogOut class="h-4 w-4" />
                    <span>Sign Out</span>
                </button>
            </div>
        </aside>

        <!-- Main content -->
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-6 lg:hidden">
                <button class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" @click="mobileOpen = true">
                    <Menu class="h-5 w-5" />
                </button>
                <span class="font-semibold text-slate-900">Admin Dashboard</span>
                <router-link :to="{ name: 'public.home' }" class="text-sm font-medium text-indigo-600">
                    Public
                </router-link>
            </header>

            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                <div class="mx-auto max-w-6xl">
                    <router-view />
                </div>
            </main>
        </div>
    </div>
</template>
