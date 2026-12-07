<script setup>
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { ArrowLeft, Lock, ShieldCheck } from 'lucide-vue-next';
import { useAuth } from '@/stores/auth';

const router = useRouter();
const route = useRoute();
const { login } = useAuth();

const form = reactive({
    email: '',
    password: '',
    remember: false,
});

const submitting = ref(false);
const errorMessage = ref('');

function fillDemo() {
    form.email = 'admin@example.com';
    form.password = 'password';
}

async function handleSubmit() {
    submitting.value = true;
    errorMessage.value = '';

    try {
        await login(form);
        const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/admin';
        await router.push(redirect);
    } catch (err) {
        errorMessage.value = err?.response?.data?.message || 'Unable to sign in. Please check your credentials.';
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center bg-slate-100 px-4 py-12">
        <div class="w-full max-w-md">
            <router-link
                :to="{ name: 'public.home' }"
                class="mb-6 inline-flex items-center gap-2 text-sm font-medium text-slate-600 transition hover:text-indigo-600"
            >
                <ArrowLeft class="h-4 w-4" />
                <span>Back to Public View</span>
            </router-link>

            <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-600 text-white">
                        <ShieldCheck class="h-6 w-6" />
                    </div>
                    <div>
                        <h1 class="text-xl font-bold text-slate-900">Admin Sign In</h1>
                        <p class="text-sm text-slate-500">Access the LaraVue management dashboard</p>
                    </div>
                </div>

                <div
                    v-if="errorMessage"
                    class="mt-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"
                >
                    {{ errorMessage }}
                </div>

                <form class="mt-6 space-y-4" @submit.prevent="handleSubmit">
                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            required
                            autocomplete="email"
                            placeholder="admin@example.com"
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                        />
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
                        <input
                            id="password"
                            v-model="form.password"
                            type="password"
                            required
                            autocomplete="current-password"
                            placeholder="••••••••"
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                        />
                    </div>

                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input
                            v-model="form.remember"
                            type="checkbox"
                            class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        <span>Keep me signed in</span>
                    </label>

                    <button
                        type="submit"
                        :disabled="submitting"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 disabled:opacity-60"
                    >
                        <Lock class="h-4 w-4" />
                        <span>{{ submitting ? 'Signing in...' : 'Sign In to Dashboard' }}</span>
                    </button>
                </form>

                <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-600">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <p class="font-semibold text-slate-800">Seeded Admin Credentials</p>
                            <p class="mt-1">Email: <code class="font-mono">admin@example.com</code></p>
                            <p>Password: <code class="font-mono">password</code></p>
                        </div>
                        <button
                            type="button"
                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-medium text-slate-700 transition hover:bg-slate-100"
                            @click="fillDemo"
                        >
                            Fill
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
