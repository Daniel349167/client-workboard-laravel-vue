<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import AuthenticatedLayout from '../Layouts/AuthenticatedLayout.vue';
import api from '../services/api';

const filters = reactive({
    status: '',
    priority: '',
    search: '',
});

const tasks = ref([]);
const loading = ref(true);
const error = ref('');
const showComposer = ref(false);
const creating = ref(false);
const createError = ref('');
const updatingTaskId = ref(null);

const taskForm = reactive({
    title: '',
    description: '',
    priority: 'medium',
    due_date: '',
});

const statusLabels = {
    pending: 'Pendiente',
    in_progress: 'En progreso',
    done: 'Completada',
};

const priorityLabels = {
    low: 'Baja',
    medium: 'Media',
    high: 'Alta',
};

const statusClasses = {
    pending: 'bg-amber-100 text-amber-800',
    in_progress: 'bg-blue-100 text-blue-800',
    done: 'bg-emerald-100 text-emerald-800',
};

const priorityClasses = {
    low: 'bg-slate-100 text-slate-700',
    medium: 'bg-[#fff4d6] text-[#745000]',
    high: 'bg-[#fde5df] text-[#8a2f1b]',
};

const resultText = computed(() => {
    if (tasks.value.length === 1) {
        return '1 tarea encontrada';
    }

    return `${tasks.value.length} tareas encontradas`;
});

const activeFilterCount = computed(() => Object.values(filters).filter(Boolean).length);

async function loadTasks() {
    loading.value = true;
    error.value = '';

    const params = Object.fromEntries(
        Object.entries(filters).filter(([, value]) => value),
    );

    try {
        const response = await api.get('/tasks', { params });
        tasks.value = response.data.data;
    } catch (requestError) {
        error.value = requestError.response?.data?.message || 'No se pudo cargar el listado.';
    } finally {
        loading.value = false;
    }
}

function clearFilters() {
    filters.status = '';
    filters.priority = '';
    filters.search = '';
    loadTasks();
}

function resetTaskForm() {
    taskForm.title = '';
    taskForm.description = '';
    taskForm.priority = 'medium';
    taskForm.due_date = '';
    createError.value = '';
}

function closeComposer() {
    showComposer.value = false;
    resetTaskForm();
}

async function submitTask() {
    creating.value = true;
    createError.value = '';

    try {
        await api.post('/tasks', {
            title: taskForm.title,
            description: taskForm.description || null,
            priority: taskForm.priority,
            due_date: taskForm.due_date || null,
        });

        closeComposer();
        await loadTasks();
    } catch (requestError) {
        const validationErrors = requestError.response?.data?.errors;
        createError.value = validationErrors
            ? Object.values(validationErrors).flat().join(' ')
            : requestError.response?.data?.message || 'No se pudo crear la tarea.';
    } finally {
        creating.value = false;
    }
}

function nextStatus(status) {
    return status === 'pending' ? 'in_progress' : 'done';
}

function nextStatusLabel(status) {
    return status === 'pending' ? 'Iniciar trabajo' : 'Marcar completada';
}

async function advanceTask(task) {
    updatingTaskId.value = task.id;
    error.value = '';

    try {
        await api.patch(`/tasks/${task.id}/status`, {
            status: nextStatus(task.status),
        });

        await loadTasks();
    } catch (requestError) {
        error.value = requestError.response?.data?.message || 'No se pudo actualizar el estado.';
    } finally {
        updatingTaskId.value = null;
    }
}

function formatDate(date) {
    if (!date) {
        return 'Sin fecha';
    }

    return new Intl.DateTimeFormat('es-PE', {
        year: 'numeric',
        month: 'short',
        day: '2-digit',
    }).format(new Date(`${date}T00:00:00`));
}

onMounted(loadTasks);
</script>

<template>
    <AuthenticatedLayout title="Tareas">
        <section class="space-y-6">
            <div class="rounded-lg border border-slate-200 bg-white p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm font-medium text-emerald-700">Gestión operativa</p>
                        <h3 class="mt-1 text-xl font-semibold text-slate-950">Prioriza, crea y mueve el trabajo de tu equipo.</h3>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="rounded-full bg-[#132a26] px-3 py-1 text-xs font-semibold text-white">
                            {{ activeFilterCount }} filtros activos
                        </span>
                        <button
                            type="button"
                            class="rounded-md bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800"
                            @click="showComposer = true"
                        >
                            Nueva tarea
                        </button>
                    </div>
                </div>
            </div>

            <form
                v-if="showComposer"
                class="rounded-lg border border-emerald-200 bg-emerald-50/50 p-5"
                @submit.prevent="submitTask"
            >
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold text-emerald-800">Nuevo item de trabajo</p>
                        <p class="mt-1 text-sm text-slate-600">La API valida y asocia esta tarea solo a tu sesión.</p>
                    </div>
                    <button
                        type="button"
                        class="text-sm font-medium text-slate-600 hover:text-slate-950"
                        @click="closeComposer"
                    >
                        Cancelar
                    </button>
                </div>

                <div class="mt-5 grid gap-4 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label for="new-title" class="block text-sm font-medium text-slate-700">Título</label>
                        <input
                            id="new-title"
                            v-model="taskForm.title"
                            type="text"
                            maxlength="255"
                            required
                            class="mt-2 w-full rounded-md border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none ring-emerald-700/15 focus:border-emerald-700 focus:ring-4"
                            placeholder="Ej. Validar propuesta con el cliente"
                        >
                    </div>

                    <div>
                        <label for="new-priority" class="block text-sm font-medium text-slate-700">Prioridad</label>
                        <select
                            id="new-priority"
                            v-model="taskForm.priority"
                            class="mt-2 w-full rounded-md border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none ring-emerald-700/15 focus:border-emerald-700 focus:ring-4"
                        >
                            <option value="low">Baja</option>
                            <option value="medium">Media</option>
                            <option value="high">Alta</option>
                        </select>
                    </div>

                    <div>
                        <label for="new-date" class="block text-sm font-medium text-slate-700">Fecha límite</label>
                        <input
                            id="new-date"
                            v-model="taskForm.due_date"
                            type="date"
                            class="mt-2 w-full rounded-md border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none ring-emerald-700/15 focus:border-emerald-700 focus:ring-4"
                        >
                    </div>

                    <div class="md:col-span-2">
                        <label for="new-description" class="block text-sm font-medium text-slate-700">Contexto <span class="font-normal text-slate-500">(opcional)</span></label>
                        <textarea
                            id="new-description"
                            v-model="taskForm.description"
                            rows="3"
                            class="mt-2 w-full resize-y rounded-md border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none ring-emerald-700/15 focus:border-emerald-700 focus:ring-4"
                            placeholder="Añade la información que necesita quien continúe el trabajo."
                        ></textarea>
                    </div>
                </div>

                <p v-if="createError" role="alert" class="mt-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                    {{ createError }}
                </p>

                <div class="mt-5 flex justify-end gap-3">
                    <button type="button" class="rounded-md border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-white" @click="closeComposer">Cancelar</button>
                    <button
                        type="submit"
                        class="rounded-md bg-[#132a26] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#1f403a] disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="creating"
                    >
                        {{ creating ? 'Creando…' : 'Crear tarea' }}
                    </button>
                </div>
            </form>

            <form class="rounded-lg border border-slate-200 bg-white p-5" @submit.prevent="loadTasks">
                <div class="grid gap-4 md:grid-cols-[1fr_170px_170px_auto] md:items-end">
                    <div>
                        <label for="search" class="block text-sm font-medium text-slate-700">Titulo contiene</label>
                        <input
                            id="search"
                            v-model="filters.search"
                            type="search"
                            class="mt-2 w-full rounded-md border border-slate-300 px-3 py-2.5 text-sm outline-none ring-emerald-700/15 focus:border-emerald-700 focus:ring-4"
                            placeholder="Ej. laravel, reporte, cliente"
                        >
                    </div>

                    <div>
                        <label for="status" class="block text-sm font-medium text-slate-700">Estado</label>
                        <select
                            id="status"
                            v-model="filters.status"
                            class="mt-2 w-full rounded-md border border-slate-300 px-3 py-2.5 text-sm outline-none ring-emerald-700/15 focus:border-emerald-700 focus:ring-4"
                            @change="loadTasks"
                        >
                            <option value="">Todos</option>
                            <option value="pending">Pendiente</option>
                            <option value="in_progress">En progreso</option>
                            <option value="done">Completada</option>
                        </select>
                    </div>

                    <div>
                        <label for="priority" class="block text-sm font-medium text-slate-700">Prioridad</label>
                        <select
                            id="priority"
                            v-model="filters.priority"
                            class="mt-2 w-full rounded-md border border-slate-300 px-3 py-2.5 text-sm outline-none ring-emerald-700/15 focus:border-emerald-700 focus:ring-4"
                            @change="loadTasks"
                        >
                            <option value="">Todas</option>
                            <option value="low">Baja</option>
                            <option value="medium">Media</option>
                            <option value="high">Alta</option>
                        </select>
                    </div>

                    <div class="flex gap-2">
                        <button
                            type="submit"
                            class="rounded-md bg-[#132a26] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#1f403a]"
                        >
                            Buscar
                        </button>
                        <button
                            type="button"
                            class="rounded-md border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-100"
                            @click="clearFilters"
                        >
                            Limpiar
                        </button>
                    </div>
                </div>
            </form>

            <div v-if="loading" class="rounded-md border border-slate-200 bg-white p-6 text-sm text-slate-600">
                Consultando tus tareas...
            </div>

            <div v-else-if="error" class="rounded-md border border-red-200 bg-red-50 p-6 text-sm text-red-700">
                {{ error }}
            </div>

            <div v-else-if="tasks.length === 0" class="rounded-md border border-slate-200 bg-white p-6 text-sm text-slate-600">
                No se encontraron tareas con esos filtros. Prueba limpiarlos o busca con otro titulo.
            </div>

            <div v-else class="space-y-4">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-slate-700">{{ resultText }}</p>
                    <p class="text-xs text-slate-500">Solo se muestran tareas del usuario autenticado.</p>
                </div>

                <article
                    v-for="task in tasks"
                    :key="task.id"
                    class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm"
                >
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="statusClasses[task.status]">
                                    {{ statusLabels[task.status] || task.status }}
                                </span>
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="priorityClasses[task.priority]">
                                    Prioridad {{ priorityLabels[task.priority] || task.priority }}
                                </span>
                            </div>
                            <h4 class="mt-4 text-lg font-semibold text-slate-950">{{ task.title }}</h4>
                            <p v-if="task.description" class="mt-2 max-w-3xl text-sm leading-6 text-slate-600">
                                {{ task.description }}
                            </p>
                        </div>

                        <div class="rounded-md border border-slate-200 bg-slate-50 px-4 py-3 text-sm lg:min-w-40">
                            <p class="text-xs font-medium uppercase tracking-[0.16em] text-slate-500">Fecha limite</p>
                            <p class="mt-2 font-semibold text-slate-900">{{ formatDate(task.due_date) }}</p>
                        </div>
                    </div>

                    <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-4">
                        <p class="text-xs text-slate-500">
                            {{ task.status === 'done' ? 'Cerrada: las reglas de negocio bloquean cambios posteriores.' : 'Puedes avanzar el estado sin salir del tablero.' }}
                        </p>
                        <button
                            v-if="task.status !== 'done'"
                            type="button"
                            class="rounded-md border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:border-emerald-700 hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-60"
                            :disabled="updatingTaskId === task.id"
                            @click="advanceTask(task)"
                        >
                            {{ updatingTaskId === task.id ? 'Guardando…' : nextStatusLabel(task.status) }}
                        </button>
                    </div>
                </article>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
