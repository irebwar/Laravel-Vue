<script setup>
import { onMounted, ref } from 'vue';
import { Shield, Trash2, Users } from 'lucide-vue-next';
import api from '@/services/api';
import { useAuth } from '@/stores/auth';

const { user: currentUser } = useAuth();
const users = ref([]);
const loading = ref(true);
const errorMessage = ref('');
const savingId = ref(null);

const roles = [
    { value: 'admin', label: 'Administrator' },
    { value: 'editor', label: 'Editor' },
    { value: 'viewer', label: 'Viewer' },
];

async function fetchUsers() {
    loading.value = true;
    errorMessage.value = '';
    try {
        const { data } = await api.get('/admin/users');
        users.value = data.data ?? [];
    } finally {
        loading.value = false;
    }
}

async function updateRole(target, newRole) {
    savingId.value = target.id;
    errorMessage.value = '';
    try {
        const { data } = await api.patch(`/admin/users/${target.id}/role`, { role: newRole });
        const idx = users.value.findIndex((u) => u.id === target.id);
        if (idx !== -1) {
            users.value[idx] = data.data;
        }
    } catch (err) {
        errorMessage.value =
            err?.response?.data?.errors?.role?.[0] ||
            err?.response?.data?.message ||
            'Could not update user role.';
        await fetchUsers();
    } finally {
        savingId.value = null;
    }
}

async function deleteUser(target) {
    if (!window.confirm(`Delete user "${target.email}"?`)) {
        return;
    }

    errorMessage.value = '';
    try {
        await api.delete(`/admin/users/${target.id}`);
        await fetchUsers();
    } catch (err) {
        errorMessage.value =
            err?.response?.data?.errors?.user?.[0] ||
            err?.response?.data?.message ||
            'Could not delete user.';
    }
}

onMounted(fetchUsers);
</script>

<template>
    <div class="space-y-6">
        <div>
            <h1 class="flex items-center gap-2 text-2xl font-bold text-slate-900">
                <Users class="h-6 w-6 text-indigo-600" />
                <span>Users &amp; RBAC Roles</span>
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Assign roles across Administrator, Editor, and Viewer accounts. The last remaining administrator is protected.
            </p>
        </div>

        <div v-if="errorMessage" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            {{ errorMessage }}
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-6 py-3.5 font-medium">User</th>
                            <th class="px-6 py-3.5 font-medium">Posts</th>
                            <th class="px-6 py-3.5 font-medium">Role</th>
                            <th class="px-6 py-3.5 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-if="loading">
                            <td colspan="4" class="px-6 py-10 text-center text-slate-500">Loading users...</td>
                        </tr>
                        <tr v-for="item in users" :key="item.id" class="hover:bg-slate-50/70">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <Shield v-if="item.role === 'admin'" class="h-4 w-4 text-indigo-600" />
                                    <p class="font-medium text-slate-900">{{ item.name }}</p>
                                    <span
                                        v-if="item.id === currentUser?.id"
                                        class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600"
                                    >
                                        You
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500">{{ item.email }}</p>
                            </td>
                            <td class="px-6 py-4 text-slate-600">{{ item.posts_count ?? 0 }}</td>
                            <td class="px-6 py-4">
                                <select
                                    :value="item.role"
                                    :disabled="savingId === item.id"
                                    class="rounded-xl border border-slate-200 px-3 py-1.5 text-sm outline-none focus:border-indigo-500 disabled:opacity-60"
                                    @change="updateRole(item, $event.target.value)"
                                >
                                    <option v-for="r in roles" :key="r.value" :value="r.value">
                                        {{ r.label }}
                                    </option>
                                </select>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <button
                                    type="button"
                                    :disabled="item.id === currentUser?.id"
                                    title="Delete user"
                                    class="rounded-lg p-1.5 text-slate-500 transition hover:bg-rose-50 hover:text-rose-600 disabled:cursor-not-allowed disabled:opacity-30"
                                    @click="deleteUser(item)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
