<script setup>
import { computed, onMounted, ref } from 'vue';
import AuthenticatedLayout from '../Layouts/AuthenticatedLayout.vue';
import api from '../services/api';

const loading = ref(true);
const error = ref('');
const dashboard = ref({
    total: 0,
    pending: 0,
    in_progress: 0,
    done: 0,
});

const openTasks = computed(() => dashboard.value.pending + dashboard.value.in_progress);

const completionRate = computed(() => {
    if (!dashboard.value.total) {
        return 0;
    }

    return Math.round((dashboard.value.done / dashboard.value.total) * 100);
});

const summaryText = computed(() => {
    if (!dashboard.value.total) {
        return 'Todavia no hay tareas registradas para esta cuenta.';
    }

    if (openTasks.value === 0) {
        return 'No quedan tareas abiertas. El tablero esta al dia.';
    }

    return `Quedan ${openTasks.value} tareas abiertas entre pendientes y en progreso.`;
});

const cards = computed(() => [
    {
        label: 'Registradas',
        value: dashboard.value.total,
        hint: 'Todo lo que existe para esta cuenta.',
        class: 'border-slate-200 bg-white text-slate-950',
    },
    {
        label: 'Pendientes',
        value: dashboard.value.pending,
        hint: 'Aun no han empezado.',
        class: 'border-[#ecd8a2] bg-[#fff8e5] text-[#6f4e00]',
    },
    {
        label: 'En progreso',
        value: dashboard.value.in_progress,
        hint: 'Ya estan en movimiento.',
        class: 'border-[#b8d7ca] bg-[#e9f5ef] text-[#18493d]',
    },
    {
        label: 'Completadas',
        value: dashboard.value.done,
        hint: 'Cerradas y sin edicion.',
        class: 'border-[#c8d6c4] bg-[#f1f6ef] text-[#255021]',
    },
]);

async function loadDashboard() {
    loading.value = true;
    error.value = '';

    try {
        const response = await api.get('/dashboard');
        dashboard.value = response.data.data;
    } catch (requestError) {
        error.value = requestError.response?.data?.message || 'No se pudo cargar el dashboard.';
    } finally {
        loading.value = false;
    }
}

onMounted(loadDashboard);
</script>

<template>
    <AuthenticatedLayout title="Resumen">
        <section class="space-y-6">
            <div v-if="loading" class="rounded-md border border-slate-200 bg-white p-6 text-sm text-slate-600">
                Preparando el resumen de tus tareas...
            </div>

            <div v-else-if="error" class="rounded-md border border-red-200 bg-red-50 p-6 text-sm text-red-700">
                {{ error }}
            </div>

            <template v-else>
                <div class="grid gap-4 lg:grid-cols-[1.2fr_0.8fr]">
                    <section class="rounded-lg border border-slate-200 bg-white p-6">
                        <p class="text-sm font-medium text-emerald-700">Estado general</p>
                        <h3 class="mt-2 text-2xl font-semibold text-slate-950">{{ summaryText }}</h3>
                        <p class="mt-3 max-w-2xl text-sm leading-6 text-slate-600">
                            Este resumen sale del endpoint del dashboard y solo considera las tareas del usuario autenticado.
                        </p>

                        <div class="mt-6">
                            <div class="mb-2 flex items-center justify-between text-sm">
                                <span class="font-medium text-slate-700">Avance completado</span>
                                <span class="font-semibold text-[#132a26]">{{ completionRate }}%</span>
                            </div>
                            <div class="h-3 overflow-hidden rounded-full bg-slate-100">
                                <div
                                    class="h-full rounded-full bg-[#132a26]"
                                    :style="{ width: `${completionRate}%` }"
                                ></div>
                            </div>
                        </div>
                    </section>

                    <aside class="rounded-lg border border-[#d9e5d3] bg-[#eef5ea] p-6">
                        <p class="text-sm font-semibold text-[#255021]">Lectura rapida</p>
                        <p class="mt-3 text-sm leading-6 text-[#355d32]">
                            Si tienes varias tareas abiertas, empieza por las de prioridad alta en el listado. Las completadas quedan cerradas para evitar cambios accidentales.
                        </p>
                    </aside>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <article
                        v-for="card in cards"
                        :key="card.label"
                        class="rounded-lg border p-5"
                        :class="card.class"
                    >
                        <p class="text-sm font-medium">{{ card.label }}</p>
                        <p class="mt-4 text-4xl font-semibold">{{ card.value }}</p>
                        <p class="mt-3 text-xs leading-5 opacity-80">{{ card.hint }}</p>
                    </article>
                </div>
            </template>
        </section>
    </AuthenticatedLayout>
</template>
