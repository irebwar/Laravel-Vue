<script setup>
import { onMounted, reactive, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { ExternalLink, Pencil, Plus, Search, Trash2, X } from 'lucide-vue-next';
import api from '@/services/api';
import { useAuth } from '@/stores/auth';

const route = useRoute();
const { user, isAdmin } = useAuth();

function canModify(post) {
    return isAdmin.value || post.user_id === user.value?.id;
}

const posts = ref([]);
const categories = ref([]);
const meta = ref({ current_page: 1, last_page: 1 });
const filters = reactive({
    search: '',
    status: '',
    category: '',
});

const loading = ref(true);
const modalOpen = ref(false);
const saving = ref(false);
const editingId = ref(null);
const formErrors = ref({});
const generalError = ref('');

const form = reactive({
    title: '',
    category_id: '',
    status: 'published',
    excerpt: '',
    content: '',
});

let searchTimer = null;

async function fetchCategories() {
    const { data } = await api.get('/admin/categories');
    categories.value = data.data ?? [];
}

async function fetchPosts(page = 1) {
    loading.value = true;
    try {
        const { data } = await api.get('/admin/posts', {
            params: {
                page,
                search: filters.search.trim() || undefined,
                status: filters.status || undefined,
                category: filters.category || undefined,
            },
        });
        posts.value = data.data ?? [];
        meta.value = data.meta ?? { current_page: 1, last_page: 1 };
    } finally {
        loading.value = false;
    }
}

function openCreate() {
    editingId.value = null;
    form.title = '';
    form.category_id = categories.value[0]?.id ?? '';
    form.status = 'published';
    form.excerpt = '';
    form.content = '';
    formErrors.value = {};
    generalError.value = '';
    modalOpen.value = true;
}

function openEdit(post) {
    editingId.value = post.id;
    form.title = post.title;
    form.category_id = post.category_id ?? '';
    form.status = post.status;
    form.excerpt = post.excerpt ?? '';
    form.content = post.content ?? '';
    formErrors.value = {};
    generalError.value = '';
    modalOpen.value = true;
}

async function savePost() {
    saving.value = true;
    formErrors.value = {};
    generalError.value = '';

    const payload = {
        title: form.title,
        category_id: form.category_id ? Number(form.category_id) : null,
        status: form.status,
        excerpt: form.excerpt || null,
        content: form.content,
    };

    try {
        if (editingId.value) {
            await api.put(`/admin/posts/${editingId.value}`, payload);
        } else {
            await api.post('/admin/posts', payload);
        }
        modalOpen.value = false;
        await fetchPosts(meta.value.current_page);
    } catch (err) {
        if (err?.response?.status === 422) {
            formErrors.value = err.response.data.errors ?? {};
        } else {
            generalError.value = err?.response?.data?.message || 'Unable to save post.';
        }
    } finally {
        saving.value = false;
    }
}

async function deletePost(post) {
    if (!window.confirm(`Delete "${post.title}"? This action cannot be undone.`)) {
        return;
    }

    await api.delete(`/admin/posts/${post.id}`);
    await fetchPosts(meta.value.current_page);
}

watch(
    () => filters.search,
    () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => fetchPosts(1), 300);
    },
);

watch([() => filters.status, () => filters.category], () => {
    fetchPosts(1);
});

onMounted(async () => {
    await Promise.all([fetchCategories(), fetchPosts(1)]);
    if (route.query.new === '1') {
        openCreate();
    }
});
</script>

<template>
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Manage Posts</h1>
                <p class="mt-1 text-sm text-slate-500">Create, edit, publish, or archive articles.</p>
            </div>
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700"
                @click="openCreate"
            >
                <Plus class="h-4 w-4" />
                <span>New Post</span>
            </button>
        </div>

        <!-- Filters -->
        <div class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-3">
            <div class="relative">
                <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input
                    v-model="filters.search"
                    type="search"
                    placeholder="Search title or content..."
                    class="w-full rounded-xl border border-slate-200 py-2 pr-3 pl-9 text-sm outline-none focus:border-indigo-500"
                />
            </div>

            <select
                v-model="filters.status"
                class="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-500"
            >
                <option value="">All Statuses</option>
                <option value="published">Published</option>
                <option value="draft">Draft</option>
            </select>

            <select
                v-model="filters.category"
                class="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-500"
            >
                <option value="">All Categories</option>
                <option v-for="cat in categories" :key="cat.id" :value="cat.slug">
                    {{ cat.name }}
                </option>
            </select>
        </div>

        <!-- Table -->
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-6 py-3.5 font-medium">Title</th>
                            <th class="px-6 py-3.5 font-medium">Category</th>
                            <th class="px-6 py-3.5 font-medium">Status</th>
                            <th class="px-6 py-3.5 font-medium">Views</th>
                            <th class="px-6 py-3.5 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-if="loading">
                            <td colspan="5" class="px-6 py-10 text-center text-slate-500">Loading posts...</td>
                        </tr>
                        <tr v-else-if="posts.length === 0">
                            <td colspan="5" class="px-6 py-10 text-center text-slate-500">No posts found.</td>
                        </tr>
                        <tr v-for="post in posts" :key="post.id" class="hover:bg-slate-50/70">
                            <td class="px-6 py-4">
                                <p class="font-medium text-slate-900">{{ post.title }}</p>
                                <p class="mt-0.5 text-xs text-slate-400">/{{ post.slug }}</p>
                            </td>
                            <td class="px-6 py-4 text-slate-600">
                                {{ post.category?.name || 'Uncategorized' }}
                            </td>
                            <td class="px-6 py-4">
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
                            <td class="px-6 py-4 text-slate-600">{{ post.views }}</td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <router-link
                                        v-if="post.status === 'published'"
                                        :to="{ name: 'public.post', params: { slug: post.slug } }"
                                        title="View public article"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                    >
                                        <ExternalLink class="h-4 w-4" />
                                    </router-link>
                                    <button
                                        v-if="canModify(post)"
                                        type="button"
                                        title="Edit post"
                                        class="rounded-lg p-1.5 text-slate-500 transition hover:bg-indigo-50 hover:text-indigo-600"
                                        @click="openEdit(post)"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </button>
                                    <button
                                        v-if="canModify(post)"
                                        type="button"
                                        title="Delete post"
                                        class="rounded-lg p-1.5 text-slate-500 transition hover:bg-rose-50 hover:text-rose-600"
                                        @click="deletePost(post)"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="meta.last_page > 1" class="flex items-center justify-between border-t border-slate-100 px-6 py-3 text-sm">
                <span class="text-slate-500">Page {{ meta.current_page }} of {{ meta.last_page }}</span>
                <div class="flex gap-2">
                    <button
                        type="button"
                        :disabled="meta.current_page <= 1"
                        class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium disabled:opacity-40"
                        @click="fetchPosts(meta.current_page - 1)"
                    >
                        Previous
                    </button>
                    <button
                        type="button"
                        :disabled="meta.current_page >= meta.last_page"
                        class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium disabled:opacity-40"
                        @click="fetchPosts(meta.current_page + 1)"
                    >
                        Next
                    </button>
                </div>
            </div>
        </div>

        <!-- Create / Edit Modal -->
        <div
            v-if="modalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
        >
            <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <h2 class="text-lg font-bold text-slate-900">
                        {{ editingId ? 'Edit Post' : 'Create Post' }}
                    </h2>
                    <button type="button" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100" @click="modalOpen = false">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div v-if="generalError" class="mt-4 rounded-xl bg-rose-50 p-3 text-sm text-rose-700">
                    {{ generalError }}
                </div>

                <form class="mt-5 space-y-4" @submit.prevent="savePost">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Title</label>
                        <input
                            v-model="form.title"
                            type="text"
                            required
                            class="mt-1 w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm outline-none focus:border-indigo-500"
                        />
                        <p v-if="formErrors.title" class="mt-1 text-xs text-rose-600">{{ formErrors.title[0] }}</p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Category</label>
                            <select
                                v-model="form.category_id"
                                class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-500"
                            >
                                <option value="">Uncategorized</option>
                                <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                                    {{ cat.name }}
                                </option>
                            </select>
                            <p v-if="formErrors.category_id" class="mt-1 text-xs text-rose-600">{{ formErrors.category_id[0] }}</p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700">Status</label>
                            <select
                                v-model="form.status"
                                class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-500"
                            >
                                <option value="published">Published</option>
                                <option value="draft">Draft</option>
                            </select>
                            <p v-if="formErrors.status" class="mt-1 text-xs text-rose-600">{{ formErrors.status[0] }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">
                            Excerpt <span class="font-normal text-slate-400">(optional)</span>
                        </label>
                        <textarea
                            v-model="form.excerpt"
                            rows="2"
                            class="mt-1 w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm outline-none focus:border-indigo-500"
                        />
                        <p v-if="formErrors.excerpt" class="mt-1 text-xs text-rose-600">{{ formErrors.excerpt[0] }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Content</label>
                        <textarea
                            v-model="form.content"
                            rows="7"
                            required
                            class="mt-1 w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm outline-none focus:border-indigo-500"
                        />
                        <p v-if="formErrors.content" class="mt-1 text-xs text-rose-600">{{ formErrors.content[0] }}</p>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                        <button
                            type="button"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                            @click="modalOpen = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="saving"
                            class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-60"
                        >
                            {{ saving ? 'Saving...' : editingId ? 'Update Post' : 'Create Post' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
