<script setup>
import { onMounted, ref, watch } from 'vue';
import { ArrowRight, Calendar, Eye, Search, User } from 'lucide-vue-next';
import api from '@/services/api';

const posts = ref([]);
const categories = ref([]);
const meta = ref({ current_page: 1, last_page: 1, total: 0 });
const search = ref('');
const selectedCategory = ref('');
const loading = ref(true);
const error = ref('');

let searchTimer = null;

async function fetchCategories() {
    try {
        const { data } = await api.get('/public/categories');
        categories.value = data.data ?? [];
    } catch {
        // Non-fatal: posts can still be viewed without category counts
    }
}

async function fetchPosts(page = 1) {
    loading.value = true;
    error.value = '';
    try {
        const { data } = await api.get('/public/posts', {
            params: {
                page,
                search: search.value.trim() || undefined,
                category: selectedCategory.value || undefined,
            },
        });
        posts.value = data.data ?? [];
        meta.value = data.meta ?? { current_page: 1, last_page: 1, total: posts.value.length };
    } catch {
        error.value = 'Unable to load published articles right now.';
    } finally {
        loading.value = false;
    }
}

function selectCategory(slug) {
    selectedCategory.value = slug;
    fetchPosts(1);
}

function formatDate(dateString) {
    if (!dateString) return '';
    return new Date(dateString).toLocaleDateString(undefined, {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        fetchPosts(1);
    }, 300);
});

onMounted(async () => {
    await Promise.all([fetchCategories(), fetchPosts(1)]);
});
</script>

<template>
    <div>
        <!-- Hero -->
        <section class="border-b border-slate-200 bg-gradient-to-br from-indigo-50 via-white to-sky-50 py-14">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700">
                        Public Knowledge Hub
                    </span>
                    <h1 class="mt-4 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
                        Explore Articles &amp; Updates
                    </h1>
                    <p class="mt-3 text-base text-slate-600">
                        Read published guides, filter by topic, and manage everything seamlessly from the MySQL-backed Admin Dashboard.
                    </p>
                </div>

                <!-- Search & Categories -->
                <div class="mt-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="relative w-full sm:max-w-sm">
                        <Search class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="search"
                            type="search"
                            placeholder="Search articles..."
                            class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pr-4 pl-10 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                        />
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            :class="[
                                'rounded-full px-3.5 py-1.5 text-xs font-medium transition',
                                selectedCategory === ''
                                    ? 'bg-slate-900 text-white shadow-sm'
                                    : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-100',
                            ]"
                            @click="selectCategory('')"
                        >
                            All Topics
                        </button>
                        <button
                            v-for="cat in categories"
                            :key="cat.id"
                            type="button"
                            :class="[
                                'inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-medium transition',
                                selectedCategory === cat.slug
                                    ? 'bg-slate-900 text-white shadow-sm'
                                    : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-100',
                            ]"
                            @click="selectCategory(cat.slug)"
                        >
                            <span class="h-2 w-2 rounded-full" :style="{ backgroundColor: cat.color || '#4f46e5' }" />
                            <span>{{ cat.name }}</span>
                            <span class="opacity-65">({{ cat.published_posts_count ?? 0 }})</span>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- Posts grid -->
        <section class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
            <div v-if="error" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
                {{ error }}
            </div>

            <div v-else-if="loading" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <div v-for="n in 6" :key="n" class="animate-pulse rounded-2xl border border-slate-200 bg-white p-6">
                    <div class="h-5 w-24 rounded-full bg-slate-200" />
                    <div class="mt-4 h-6 w-3/4 rounded bg-slate-200" />
                    <div class="mt-3 space-y-2">
                        <div class="h-4 w-full rounded bg-slate-100" />
                        <div class="h-4 w-5/6 rounded bg-slate-100" />
                    </div>
                </div>
            </div>

            <div
                v-else-if="posts.length === 0"
                class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center"
            >
                <p class="text-base font-medium text-slate-700">No published articles match your filter.</p>
                <p class="mt-1 text-sm text-slate-500">Try clearing the search query or selecting another category.</p>
            </div>

            <div v-else class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <article
                    v-for="post in posts"
                    :key="post.id"
                    class="group flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md"
                >
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span
                                v-if="post.category"
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium"
                                :style="{
                                    backgroundColor: `${post.category.color}15`,
                                    color: post.category.color,
                                }"
                            >
                                <span class="h-1.5 w-1.5 rounded-full" :style="{ backgroundColor: post.category.color }" />
                                {{ post.category.name }}
                            </span>
                            <span v-else class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                General
                            </span>

                            <span class="inline-flex items-center gap-1 text-xs text-slate-400">
                                <Eye class="h-3.5 w-3.5" />
                                {{ post.views }}
                            </span>
                        </div>

                        <router-link :to="{ name: 'public.post', params: { slug: post.slug } }" class="mt-4 block">
                            <h2 class="text-lg font-semibold leading-snug text-slate-900 transition group-hover:text-indigo-600">
                                {{ post.title }}
                            </h2>
                        </router-link>

                        <p class="mt-2.5 line-clamp-3 text-sm leading-relaxed text-slate-600">
                            {{ post.excerpt }}
                        </p>
                    </div>

                    <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 text-xs text-slate-500">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex items-center gap-1">
                                <User class="h-3.5 w-3.5" />
                                {{ post.author?.name || 'Admin' }}
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <Calendar class="h-3.5 w-3.5" />
                                {{ formatDate(post.published_at) }}
                            </span>
                        </div>

                        <router-link
                            :to="{ name: 'public.post', params: { slug: post.slug } }"
                            class="inline-flex items-center gap-1 font-semibold text-indigo-600 hover:text-indigo-700"
                        >
                            <span>Read</span>
                            <ArrowRight class="h-3.5 w-3.5" />
                        </router-link>
                    </div>
                </article>
            </div>

            <!-- Pagination -->
            <div v-if="meta.last_page > 1" class="mt-10 flex items-center justify-center gap-2">
                <button
                    type="button"
                    :disabled="meta.current_page <= 1"
                    class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 disabled:opacity-40"
                    @click="fetchPosts(meta.current_page - 1)"
                >
                    Previous
                </button>
                <span class="px-3 text-sm text-slate-600">
                    Page {{ meta.current_page }} of {{ meta.last_page }}
                </span>
                <button
                    type="button"
                    :disabled="meta.current_page >= meta.last_page"
                    class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 disabled:opacity-40"
                    @click="fetchPosts(meta.current_page + 1)"
                >
                    Next
                </button>
            </div>
        </section>
    </div>
</template>
