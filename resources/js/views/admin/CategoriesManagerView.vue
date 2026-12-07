<script setup>
import { onMounted, reactive, ref } from 'vue';
import { Pencil, Plus, Trash2, X } from 'lucide-vue-next';
import api from '@/services/api';

const categories = ref([]);
const loading = ref(true);
const modalOpen = ref(false);
const saving = ref(false);
const editingId = ref(null);
const formErrors = ref({});

const form = reactive({
    name: '',
    color: '#4f46e5',
    description: '',
});

async function fetchCategories() {
    loading.value = true;
    try {
        const { data } = await api.get('/admin/categories');
        categories.value = data.data ?? [];
    } finally {
        loading.value = false;
    }
}

function openCreate() {
    editingId.value = null;
    form.name = '';
    form.color = '#4f46e5';
    form.description = '';
    formErrors.value = {};
    modalOpen.value = true;
}

function openEdit(category) {
    editingId.value = category.id;
    form.name = category.name;
    form.color = category.color || '#4f46e5';
    form.description = category.description || '';
    formErrors.value = {};
    modalOpen.value = true;
}

async function saveCategory() {
    saving.value = true;
    formErrors.value = {};
    try {
        if (editingId.value) {
            await api.put(`/admin/categories/${editingId.value}`, form);
        } else {
            await api.post('/admin/categories', form);
        }
        modalOpen.value = false;
        await fetchCategories();
    } catch (err) {
        if (err?.response?.status === 422) {
            formErrors.value = err.response.data.errors ?? {};
        }
    } finally {
        saving.value = false;
    }
}

async function deleteCategory(category) {
    if (!window.confirm(`Delete category "${category.name}"? Posts in this category will become uncategorized.`)) {
        return;
    }

    await api.delete(`/admin/categories/${category.id}`);
    await fetchCategories();
}

onMounted(fetchCategories);
</script>

<template>
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Categories</h1>
                <p class="mt-1 text-sm text-slate-500">Organize public articles into clear topics.</p>
            </div>
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700"
                @click="openCreate"
            >
                <Plus class="h-4 w-4" />
                <span>New Category</span>
            </button>
        </div>

        <div v-if="loading" class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
            Loading categories...
        </div>

        <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div
                v-for="cat in categories"
                :key="cat.id"
                class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
            >
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="h-3.5 w-3.5 rounded-full" :style="{ backgroundColor: cat.color || '#4f46e5' }" />
                            <h2 class="font-semibold text-slate-900">{{ cat.name }}</h2>
                        </div>
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                            {{ cat.posts_count ?? 0 }} posts
                        </span>
                    </div>
                    <p class="mt-2 text-sm text-slate-500">
                        {{ cat.description || 'No description provided.' }}
                    </p>
                </div>

                <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-3">
                    <span class="font-mono text-xs text-slate-400">/{{ cat.slug }}</span>
                    <div class="flex gap-1">
                        <button
                            type="button"
                            class="rounded-lg p-1.5 text-slate-500 hover:bg-indigo-50 hover:text-indigo-600"
                            @click="openEdit(cat)"
                        >
                            <Pencil class="h-4 w-4" />
                        </button>
                        <button
                            type="button"
                            class="rounded-lg p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600"
                            @click="deleteCategory(cat)"
                        >
                            <Trash2 class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal -->
        <div v-if="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <h2 class="text-lg font-bold text-slate-900">
                        {{ editingId ? 'Edit Category' : 'Create Category' }}
                    </h2>
                    <button type="button" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100" @click="modalOpen = false">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form class="mt-5 space-y-4" @submit.prevent="saveCategory">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Name</label>
                        <input
                            v-model="form.name"
                            type="text"
                            required
                            class="mt-1 w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm outline-none focus:border-indigo-500"
                        />
                        <p v-if="formErrors.name" class="mt-1 text-xs text-rose-600">{{ formErrors.name[0] }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Badge Color</label>
                        <div class="mt-1 flex items-center gap-3">
                            <input v-model="form.color" type="color" class="h-10 w-14 cursor-pointer rounded-lg border border-slate-200 p-1" />
                            <input
                                v-model="form.color"
                                type="text"
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-2 font-mono text-sm outline-none focus:border-indigo-500"
                            />
                        </div>
                        <p v-if="formErrors.color" class="mt-1 text-xs text-rose-600">{{ formErrors.color[0] }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Description</label>
                        <textarea
                            v-model="form.description"
                            rows="3"
                            class="mt-1 w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm outline-none focus:border-indigo-500"
                        />
                        <p v-if="formErrors.description" class="mt-1 text-xs text-rose-600">{{ formErrors.description[0] }}</p>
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
                            {{ saving ? 'Saving...' : editingId ? 'Update' : 'Create' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
