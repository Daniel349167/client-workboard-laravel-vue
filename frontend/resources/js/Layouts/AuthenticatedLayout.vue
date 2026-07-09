<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import api, { clearToken, getToken } from '../services/api';

const props = defineProps({
    title: {
        type: String,
        required: true,
    },
});

const user = ref(null);
const loading = ref(true);
const error = ref('');

const today = new Intl.DateTimeFormat('es-PE', {
    weekday: 'long',
    day: '2-digit',
    month: 'short',
}).format(new Date());

const initials = computed(() => {
    if (!user.value?.name) {
        return 'U';
    }

    return user.value.name
        .split(' ')
        .map((part) => part[0])
        .join('')
        .slice(0, 2)
        .toUpperCase();
});

function isActive(path) {
    return window.location.pathname === path;
}

async function loadUser() {
    if (!getToken()) {
        router.visit('/login');
        return;
    }

    try {
        const response = await api.get('/me');
        user.value = response.data.data;
    } catch (requestError) {
        error.value = 'No se pudo validar la sesion.';
    } finally {
        loading.value = false;
    }
}

async function logout() {
    try {
        await api.post('/auth/logout');
    } catch (requestError) {
        // The token is cleared locally even when it was already expired server-side.
    }

    clearToken();
    router.visit('/login');
}

onMounted(loadUser);
</script>

<template>
    <Head :title="props.title" />

    <div class="min-h-screen bg-[#f4f7f2] text-slate-900">
        <div class="mx-auto grid min-h-screen max-w-7xl lg:grid-cols-[260px_1fr]">
            <aside class="border-b border-slate-200 bg-[#132a26] p-5 text-white lg:border-b-0 lg:border-r lg:border-[#132a26]">
                <div class="flex items-center justify-between lg:block">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-[0.18em] text-emerald-200">Client Workboard</p>
                        <h1 class="mt-2 text-2xl font-semibold">Trabajo en curso</h1>
                    </div>
                    <p class="text-right text-xs capitalize text-slate-300 lg:mt-8 lg:text-left">{{ today }}</p>
                </div>

                <nav class="mt-6 grid gap-2 sm:grid-cols-2 lg:grid-cols-1">
                    <Link
                        href="/dashboard"
                        class="rounded-md px-4 py-3 text-sm font-medium"
                        :class="isActive('/dashboard') ? 'bg-white text-[#132a26]' : 'text-slate-200 hover:bg-white/10 hover:text-white'"
                    >
                        Resumen
                    </Link>
                    <Link
                        href="/tasks"
                        class="rounded-md px-4 py-3 text-sm font-medium"
                        :class="isActive('/tasks') ? 'bg-white text-[#132a26]' : 'text-slate-200 hover:bg-white/10 hover:text-white'"
                    >
                        Lista de tareas
                    </Link>
                </nav>

                <div v-if="user" class="mt-8 rounded-md border border-white/10 bg-white/10 p-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-md bg-emerald-200 text-sm font-semibold text-[#132a26]">
                            {{ initials }}
                        </div>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold">{{ user.name }}</p>
                            <p class="truncate text-xs text-slate-300">{{ user.email }}</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="mt-4 w-full rounded-md border border-white/20 px-3 py-2 text-sm font-medium text-white hover:bg-white/10"
                        @click="logout"
                    >
                        Cerrar sesion
                    </button>
                </div>
            </aside>

            <main class="px-4 py-6 sm:px-6 lg:px-8">
                <header class="mb-6 flex flex-col gap-2 border-b border-slate-200 pb-5 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-sm font-medium text-emerald-700">Area de trabajo</p>
                        <h2 class="text-3xl font-semibold text-slate-950">{{ props.title }}</h2>
                    </div>
                    <p class="text-sm text-slate-500">Datos cargados desde la API protegida.</p>
                </header>

                <div v-if="loading" class="rounded-md border border-slate-200 bg-white p-6 text-sm text-slate-600">
                    Revisando la sesion antes de mostrar informacion privada...
                </div>

                <div v-else-if="error" class="rounded-md border border-red-200 bg-red-50 p-6 text-sm text-red-700">
                    {{ error }}
                </div>

                <slot v-else />
            </main>
        </div>
    </div>
</template>
