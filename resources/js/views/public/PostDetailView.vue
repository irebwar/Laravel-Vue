<script setup>
import { onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { ArrowLeft, Calendar, Eye, User } from 'lucide-vue-next';
import api from '@/services/api';

const route = useRoute();
const post = ref(null);
const loading = ref(true);
const notFound = ref(false);

function formatDate(dateString) {
    if (!dateString) return '';
    return new Date(dateString).toLocaleDateString(undefined, {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    });
}

onMounted(async () => {
    loading.value = true;
    notFound.value = false;
    try {
        const { data } = await api.get(`/public/posts/${route.params.slug}`);
        post.value = data.data;
        if (post.value?.title) {
            document.title = `${post.value.title} — LaraVue`;
        }
    } catch {
        notFound.value = true;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <router-link
            :to="{ name: 'public.home' }"
            class="inline-flex items-center gap-2 text-sm font-medium text-slate-600 transition hover:text-indigo-600"
        >
            <ArrowLeft class="h-4 w-4" />
            <span>Back to Articles</span>
        </router-link>

        <div v-if="loading" class="mt-8 animate-pulse rounded-2xl border border-slate-200 bg-white p-8">
            <div class="h-5 w-28 rounded-full bg-slate-200" />
            <div class="mt-4 h-8 w-3/4 rounded bg-slate-200" />
            <div class="mt-6 space-y-3">
                <div class="h-4 w-full rounded bg-slate-100" />
                <div class="h-4 w-full rounded bg-slate-100" />
                <div class="h-4 w-2/3 rounded bg-slate-100" />
            </div>
        </div>

        <div v-else-if="notFound || !post" class="mt-8 rounded-2xl border border-slate-200 bg-white p-10 text-center">
            <h1 class="text-xl font-semibold text-slate-900">Article not found</h1>
            <p class="mt-2 text-sm text-slate-500">This article may have been moved to draft or deleted.</p>
        </div>

        <article v-else class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10">
            <span
                v-if="post.category"
                class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold"
                :style="{
                    backgroundColor: `${post.category.color}15`,
                    color: post.category.color,
                }"
            >
                <span class="h-1.5 w-1.5 rounded-full" :style="{ backgroundColor: post.category.color }" />
                {{ post.category.name }}
            </span>

            <h1 class="mt-4 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
                {{ post.title }}
            </h1>

            <div class="mt-5 flex flex-wrap items-center gap-4 border-b border-slate-100 pb-6 text-sm text-slate-500">
                <span class="inline-flex items-center gap-1.5">
                    <User class="h-4 w-4 text-slate-400" />
                    {{ post.author?.name || 'Admin' }}
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <Calendar class="h-4 w-4 text-slate-400" />
                    {{ formatDate(post.published_at) }}
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <Eye class="h-4 w-4 text-slate-400" />
                    {{ post.views }} views
                </span>
            </div>

            <p v-if="post.excerpt" class="mt-6 rounded-xl bg-slate-50 p-4 text-base font-medium leading-relaxed text-slate-700">
                {{ post.excerpt }}
            </p>

            <div class="mt-6 space-y-4 whitespace-pre-line text-base leading-8 text-slate-700">
                {{ post.content }}
            </div>
        </article>
    </div>
</template>
