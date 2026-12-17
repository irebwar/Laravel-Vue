<script setup>
import { computed, onMounted, ref } from 'vue';
import {
    CheckCircle2,
    Clock,
    Eye,
    FileText,
    FolderKanban,
    Plus,
} from 'lucide-vue-next';
import api from '@/services/api';
import { useAuth } from '@/stores/auth';

const { isAdmin } = useAuth();

const stats = ref({
    total_posts: 0,
    published_posts: 0,
    draft_posts: 0,
    total_categories: 0,
    total_views: 0,
});
const recentPosts = ref([]);
const loading = ref(true);

const cards = computed(() => [
    { label: 'Total Posts', value: stats.value.total_posts, icon: FileText, color: 'text-indigo-600 bg-indigo-50' },
    { label: 'Published', value: stats.value.published_posts, icon: CheckCircle2, color: 'text-emerald-600 bg-emerald-50' },
    { label: 'Drafts', value: stats.value.draft_posts, icon: Clock, color: 'text-amber-600 bg-amber-50' },
    { label: 'Categories', value: stats.value.total_categories, icon: FolderKanban, color: 'text-sky-600 bg-sky-50' },
    { label: 'Total Views', value: stats.value.total_views, icon: Eye, color: 'text-violet-600 bg-violet-50' },
]);

function formatDate(dateString) {
    if (!dateString) return '—';
    return new Date(dateString).toLocaleDateString(undefined, {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
}

onMounted(async () => {
    loading.value = true;
    try {
        const { data } = await api.get('/admin/stats');
        stats.value = data.stats ?? stats.value;
        recentPosts.value = data.recent_posts ?? [];
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <div class="space-y-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Dashboard Overview</h1>
                <p class="mt-1 text-sm text-slate-500">Summary of your MySQL-backed content and traffic.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <router-link
                    :to="{ name: 'admin.posts', query: { new: '1' } }"
                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700"
                >
                    <Plus class="h-4 w-4" />
                    <span>New Post</span>
                </router-link>
                <router-link
                    v-if="isAdmin"
                    :to="{ name: 'admin.categories' }"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                >
                    <FolderKanban class="h-4 w-4" />
                    <span>Categories</span>
                </router-link>
            </div>
        </div>

        <!-- Stat cards -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div
                v-for="card in cards"
                :key="card.label"
                class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
            >
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500">{{ card.label }}</span>
                    <span :class="['flex h-9 w-9 items-center justify-center rounded-xl', card.color]">
                        <component :is="card.icon" class="h-4 w-4" />
                    </span>
                </div>
                <p class="mt-3 text-2xl font-bold text-slate-900">
                    {{ loading ? '—' : card.value.toLocaleString() }}
                </p>
            </div>
        </div>

        <!-- Recent posts -->
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 class="text-base font-semibold text-slate-900">Recent Posts</h2>
                <router-link :to="{ name: 'admin.posts' }" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">
                    Manage all →
                </router-link>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-6 py-3 font-medium">Title</th>
                            <th class="px-6 py-3 font-medium">Category</th>
                            <th class="px-6 py-3 font-medium">Status</th>
                            <th class="px-6 py-3 font-medium">Views</th>
                            <th class="px-6 py-3 font-medium">Updated</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-if="!loading && recentPosts.length === 0">
                            <td colspan="5" class="px-6 py-8 text-center text-slate-500">
                                No posts created yet.
                            </td>
                        </tr>
                        <tr v-for="post in recentPosts" :key="post.id" class="hover:bg-slate-50/70">
                            <td class="px-6 py-3.5 font-medium text-slate-900">
                                {{ post.title }}
                            </td>
                            <td class="px-6 py-3.5 text-slate-600">
                                {{ post.category?.name || 'Uncategorized' }}
                            </td>
                            <td class="px-6 py-3.5">
                                <span
                                    :class="[
                                        'inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium',
                                        post.status === 'published'
                                            ? 'bg-emerald-50 text-emerald-700'
                                            : 'bg-amber-50 text-amber-700',
                                    ]"
                                >
                                    {{ post.status }}
                                </span>
                            </td>
                            <td class="px-6 py-3.5 text-slate-600">{{ post.views }}</td>
                            <td class="px-6 py-3.5 text-slate-500">{{ formatDate(post.updated_at) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
