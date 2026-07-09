<script setup>
import { Head, router } from '@inertiajs/vue3';
import { onMounted, reactive, ref } from 'vue';
import api, { getToken, setToken } from '../services/api';

const form = reactive({
    email: 'demo@example.com',
    password: 'password',
});

const loading = ref(false);
const error = ref('');

async function submit() {
    loading.value = true;
    error.value = '';

    try {
        const response = await api.post('/auth/login', form);
        setToken(response.data.data.authorization.token);
        router.visit('/dashboard');
    } catch (requestError) {
        error.value = requestError.response?.data?.message || 'No se pudo iniciar sesion.';
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    if (getToken()) {
        router.visit('/dashboard');
    }
});
</script>

<template>
    <Head title="Login" />

    <main class="min-h-screen bg-[#f4f7f2] px-4 py-8 text-slate-900">
        <section class="mx-auto grid min-h-[calc(100vh-4rem)] max-w-6xl overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm lg:grid-cols-[1.05fr_0.95fr]">
            <div class="flex flex-col justify-between bg-[#132a26] p-8 text-white sm:p-10">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-medium text-white/80">
                        <span class="h-2 w-2 rounded-full bg-emerald-300"></span>
                        Client Workboard · acceso seguro
                    </div>

                    <div class="mt-12 max-w-xl">
                        <p class="text-sm font-medium text-emerald-200">Operaciones en un solo lugar</p>
                        <h1 class="mt-3 text-4xl font-semibold leading-tight sm:text-5xl">
                            Convierte pendientes en trabajo visible.
                        </h1>
                        <p class="mt-5 max-w-lg text-base leading-7 text-slate-200">
                            Cada persona inicia sesión, prioriza lo importante y actualiza su propio trabajo sin exponer información de otros usuarios.
                        </p>
                    </div>
                </div>

                <div class="mt-12 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-md border border-white/10 bg-white/10 p-4">
                        <p class="text-2xl font-semibold">JWT</p>
                        <p class="mt-1 text-xs leading-5 text-slate-300">Sesion protegida desde la API.</p>
                    </div>
                    <div class="rounded-md border border-white/10 bg-white/10 p-4">
                        <p class="text-2xl font-semibold">3</p>
                        <p class="mt-1 text-xs leading-5 text-slate-300">Estados para seguir avance.</p>
                    </div>
                    <div class="rounded-md border border-white/10 bg-white/10 p-4">
                        <p class="text-2xl font-semibold">API</p>
                        <p class="mt-1 text-xs leading-5 text-slate-300">Frontend separado del backend.</p>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-center p-6 sm:p-10">
                <section class="w-full max-w-md">
                    <div class="mb-8">
                        <p class="text-sm font-medium text-emerald-700">Acceso</p>
                        <h2 class="mt-2 text-3xl font-semibold text-slate-950">Entrar al panel</h2>
                        <p class="mt-3 text-sm leading-6 text-slate-600">
                            Usa la cuenta demo o registra una nueva desde la API para explorar el dashboard, los filtros y el flujo de tareas.
                        </p>
                    </div>

                    <form class="space-y-5" @submit.prevent="submit">
                        <div>
                            <label for="email" class="block text-sm font-medium text-slate-700">Correo</label>
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                autocomplete="email"
                                class="mt-2 w-full rounded-md border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none ring-emerald-700/15 focus:border-emerald-700 focus:ring-4"
                                required
                            >
                        </div>

                        <div>
                            <label for="password" class="block text-sm font-medium text-slate-700">Contrasena</label>
                            <input
                                id="password"
                                v-model="form.password"
                                type="password"
                                autocomplete="current-password"
                                class="mt-2 w-full rounded-md border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none ring-emerald-700/15 focus:border-emerald-700 focus:ring-4"
                                required
                            >
                        </div>

                        <p v-if="error" class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                            {{ error }}
                        </p>

                        <button
                            type="submit"
                            class="w-full rounded-md bg-[#132a26] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#1f403a] disabled:cursor-not-allowed disabled:opacity-60"
                            :disabled="loading"
                        >
                            {{ loading ? 'Validando acceso...' : 'Ingresar' }}
                        </button>
                    </form>

                    <p class="mt-6 rounded-md bg-slate-50 px-3 py-2 text-xs leading-5 text-slate-500">
                        La cuenta demo ya está cargada. Al cerrar sesión se elimina el token de este navegador.
                    </p>
                </section>
            </div>
        </section>
    </main>
</template>
