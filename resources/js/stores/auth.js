import { computed, ref } from 'vue';
import api from '@/services/api';

const user = ref(null);
const initialized = ref(false);
const loading = ref(false);

export function useAuth() {
    const isAuthenticated = computed(() => Boolean(user.value));
    const isAdmin = computed(() => Boolean(user.value?.is_admin || user.value?.role === 'admin'));
    const canAccessPanel = computed(() => Boolean(user.value?.can_access_panel || isAdmin.value));

    async function fetchUser(force = false) {
        if (initialized.value && !force) {
            return user.value;
        }

        loading.value = true;
        try {
            const { data } = await api.get('/auth/me');
            user.value = data.user;
            initialized.value = true;
            return user.value;
        } catch {
            user.value = null;
            initialized.value = true;
            return null;
        } finally {
            loading.value = false;
        }
    }

    async function login(credentials) {
        const { data } = await api.post('/auth/login', credentials);
        user.value = data.user;
        initialized.value = true;
        return data.user;
    }

    async function logout() {
        await api.post('/auth/logout');
        user.value = null;
        initialized.value = true;
    }

    return {
        user,
        initialized,
        loading,
        isAuthenticated,
        isAdmin,
        canAccessPanel,
        fetchUser,
        login,
        logout,
    };
}
