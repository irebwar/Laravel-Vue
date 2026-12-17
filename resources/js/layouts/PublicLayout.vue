<script setup>
import { BookOpen, LayoutDashboard } from 'lucide-vue-next';
import { useAuth } from '@/stores/auth';

const { canAccessPanel } = useAuth();
</script>

<template>
    <div class="flex min-h-screen flex-col bg-slate-50 text-slate-900">
        <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/90 backdrop-blur">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
                <router-link :to="{ name: 'public.home' }" class="flex items-center gap-2.5 font-semibold tracking-tight text-slate-900">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm">
                        <BookOpen class="h-5 w-5" />
                    </span>
                    <span class="text-lg">LaraVue</span>
                </router-link>

                <nav class="flex items-center gap-3">
                    <router-link
                        :to="{ name: 'public.home' }"
                        class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
                    >
                        Public View
                    </router-link>
                    <router-link
                        :to="canAccessPanel ? { name: 'admin.dashboard' } : { name: 'admin.login' }"
                        class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-slate-800"
                    >
                        <LayoutDashboard class="h-4 w-4" />
                        <span>{{ canAccessPanel ? 'Dashboard' : 'Admin Login' }}</span>
                    </router-link>
                </nav>
            </div>
        </header>

        <main class="flex-1">
            <router-view />
        </main>

        <footer class="border-t border-slate-200 bg-white py-6">
            <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-2 px-4 text-sm text-slate-500 sm:flex-row sm:px-6">
                <p>Built with Laravel 13, Vue 3, Tailwind CSS &amp; MySQL</p>
                <p>Public Reader &amp; Admin Portal</p>
            </div>
        </footer>
    </div>
</template>
