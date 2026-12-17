<script setup>
import { onMounted, reactive, ref } from 'vue';
import { Activity, RefreshCw } from 'lucide-vue-next';
import api from '@/services/api';

const logs = ref([]);
const meta = ref({ current_page: 1, last_page: 1, total: 0 });
const filters = reactive({
    action: '',
    entity: '',
});
const loading = ref(true);

const actionOptions = [
    { value: '', label: 'All Actions' },
    { value: 'post.created', label: 'Post Created' },
    { value: 'post.updated', label: 'Post Updated' },
    { value: 'post.status_changed', label: 'Post Status Changed' },
    { value: 'post.deleted', label: 'Post Deleted' },
    { value: 'category.created', label: 'Category Created' },
    { value: 'category.updated', label: 'Category Updated' },
    { value: 'category.deleted', label: 'Category Deleted' },
    { value: 'user.role_updated', label: 'User Role Updated' },
    { value: 'user.deleted', label: 'User Deleted' },
];

async function fetchLogs(page = 1) {
    loading.value = true;
    try {
        const { data } = await api.get('/admin/audit-logs', {
            params: {
                page,
                action: filters.action || undefined,
                entity: filters.entity || undefined,
            },
        });
        logs.value = data.data ?? [];
        meta.value = data.meta ?? { current_page: 1, last_page: 1, total: logs.value.length };
    } finally {
        loading.value = false;
    }
}

function formatDateTime(value) {
    if (!value) return '—';
    return new Date(value).toLocaleString();
}

function badgeClass(action) {
    if (action.endsWith('.deleted')) return 'bg-rose-50 text-rose-700';
    if (action.endsWith('.created')) return 'bg-emerald-50 text-emerald-700';
    if (action.includes('status') || action.includes('role')) return 'bg-indigo-50 text-indigo-700';
    return 'bg-amber-50 text-amber-700';
}

onMounted(() => fetchLogs(1));
</script>

<template>
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="flex items-center gap-2 text-2xl font-bold text-slate-900">
                    <Activity class="h-6 w-6 text-indigo-600" />
                    <span>Audit Logs</span>
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Append-only security trail of content, category, and RBAC mutations.
                </p>
            </div>
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50"
                @click="fetchLogs(meta.current_page)"
            >
                <RefreshCw class="h-4 w-4" />
                <span>Refresh</span>
            </button>
        </div>

        <div class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2">
            <select
                v-model="filters.action"
                class="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-500"
                @change="fetchLogs(1)"
            >
                <option v-for="opt in actionOptions" :key="opt.value" :value="opt.value">
                    {{ opt.label }}
                </option>
            </select>

            <select
                v-model="filters.entity"
                class="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-500"
                @change="fetchLogs(1)"
            >
                <option value="">All Entities</option>
                <option value="Post">Post</option>
                <option value="Category">Category</option>
                <option value="User">User</option>
            </select>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5 font-medium">When</th>
                            <th class="px-5 py-3.5 font-medium">Actor</th>
                            <th class="px-5 py-3.5 font-medium">Action</th>
                            <th class="px-5 py-3.5 font-medium">Target</th>
                            <th class="px-5 py-3.5 font-medium">Changes</th>
                            <th class="px-5 py-3.5 font-medium">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-if="loading">
                            <td colspan="6" class="px-6 py-10 text-center text-slate-500">Loading audit logs...</td>
                        </tr>
                        <tr v-else-if="logs.length === 0">
                            <td colspan="6" class="px-6 py-10 text-center text-slate-500">No audit events recorded yet.</td>
                        </tr>
                        <tr v-for="log in logs" :key="log.id" class="align-top hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-500">
                                {{ formatDateTime(log.created_at) }}
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-slate-900">{{ log.actor?.name || 'System' }}</p>
                                <p class="text-xs text-slate-400">{{ log.actor?.email || '—' }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span :class="['inline-flex rounded-full px-2.5 py-0.5 font-mono text-xs font-medium', badgeClass(log.action)]">
                                    {{ log.action }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-slate-600">
                                {{ log.auditable_type }}#{{ log.auditable_id ?? '—' }}
                            </td>
                            <td class="max-w-xs px-5 py-3.5 text-xs text-slate-600">
                                <div v-if="log.old_values" class="truncate text-rose-600">
                                    − {{ JSON.stringify(log.old_values) }}
                                </div>
                                <div v-if="log.new_values" class="truncate text-emerald-700">
                                    + {{ JSON.stringify(log.new_values) }}
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-slate-500">
                                {{ log.ip_address || '—' }}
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
                        @click="fetchLogs(meta.current_page - 1)"
                    >
                        Previous
                    </button>
                    <button
                        type="button"
                        :disabled="meta.current_page >= meta.last_page"
                        class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium disabled:opacity-40"
                        @click="fetchLogs(meta.current_page + 1)"
                    >
                        Next
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
