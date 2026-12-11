<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import AuthenticatedLayout from '../../../layouts/AuthenticatedLayout.vue';

defineOptions({
    layout: AuthenticatedLayout,
});

const props = defineProps({
    unit: Object,
    appointments: Object,
    calendarAppointments: {
        type: Array,
        default: () => [],
    },
    operationalAppointments: {
        type: Array,
        default: () => [],
    },
    calendarMonth: String,
    filters: Object,
    canManage: Boolean,
});

const search = ref(props.filters.search ?? '');
const statusFilter = ref(props.filters.status ?? '');
const dateFilter = ref(props.filters.date ?? '');
const viewMode = ref('list');
const selectedMonth = ref(props.calendarMonth);

watch(
    () => props.calendarMonth,
    (value) => {
        selectedMonth.value = value;
    }
);

watch(
    [search, statusFilter, dateFilter],
    (_, __, onCleanup) => {
        const timeout = setTimeout(() => {
            router.get(
                `/clinic/${props.unit.id}/appointments`,
                {
                    search: search.value || undefined,
                    status: statusFilter.value || undefined,
                    date: dateFilter.value || undefined,
                    month: selectedMonth.value,
                },
                {
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                }
            );
        }, 300);

        onCleanup(() => clearTimeout(timeout));
    }
);

const monthLabel = computed(() => {
    const [year, month] = selectedMonth.value.split('-').map(Number);

    return new Intl.DateTimeFormat('en-IN', {
        month: 'long',
        year: 'numeric',
        timeZone: 'UTC',
    }).format(new Date(Date.UTC(year, month - 1, 1)));
});

function formatLocalDate(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

const calendarDays = computed(() => {
    const [year, month] = selectedMonth.value.split('-').map(Number);

    const firstDay = new Date(year, month - 1, 1);
    const daysInMonth = new Date(year, month, 0).getDate();

    const offset = (firstDay.getDay() + 6) % 7;
    const totalCells = Math.ceil((offset + daysInMonth) / 7) * 7;

    const today = new Date();
    const todayKey = formatLocalDate(today);

    return Array.from({ length: totalCells }, (_, index) => {
        const date = new Date(year, month - 1, index - offset + 1);
        const dateKey = formatLocalDate(date);

        return {
            key: dateKey,
            day: date.getDate(),
            inCurrentMonth: date.getMonth() === month - 1,
            isToday: dateKey === todayKey,
            appointments: props.calendarAppointments.filter(
                (appointment) => appointment.starts_at?.slice(0, 10) === dateKey
            ),
        };
    });
});

function changeMonth(offset) {
    const [year, month] = selectedMonth.value.split('-').map(Number);
    const date = new Date(year, month - 1 + offset, 1);

    const nextMonth = [
        date.getFullYear(),
        String(date.getMonth() + 1).padStart(2, '0'),
    ].join('-');

    loadMonth(nextMonth);
}

function loadMonth(month) {
    router.get(
        `/clinic/${props.unit.id}/appointments`,
        {
            search: search.value || undefined,
            status: statusFilter.value || undefined,
            date: dateFilter.value || undefined,
            month,
        },
        {
            preserveState: true,
            preserveScroll: true,
        }
    );
}

function goToToday() {
    const today = new Date();
    loadMonth(
        `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}`
    );
}

function formatDateTime(value) {
    if (!value) return 'Not available';

    const [datePart, timePart] = value.split('T');
    if (!datePart || !timePart) return value;

    const [year, month, day] = datePart.split('-').map(Number);
    const [hour, minute] = timePart.split(':').map(Number);

    const date = new Date(Date.UTC(year, month - 1, day, hour, minute));

    return new Intl.DateTimeFormat('en-IN', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'UTC',
    }).format(date);
}

function formatTime(value) {
    if (!value) return '';

    const timePart = value.split('T')[1];
    if (!timePart) return '';

    const [hour, minute] = timePart.split(':').map(Number);

    return new Intl.DateTimeFormat('en-IN', {
        hour: 'numeric',
        minute: '2-digit',
        hour12: true,
        timeZone: 'UTC',
    }).format(new Date(Date.UTC(2020, 0, 1, hour, minute)));
}

function statusClass(status) {
    const classes = {
        scheduled: 'bg-blue-900/40 text-blue-400',
        confirmed: 'bg-teal-900/40 text-teal-400',
        checked_in: 'bg-cyan-900/40 text-cyan-400',
        waiting: 'bg-amber-900/40 text-amber-400',
        in_consultation: 'bg-sky-900/40 text-sky-400',
        completed: 'bg-green-900/40 text-green-400',
        cancelled: 'bg-red-900/40 text-red-400',
        no_show: 'bg-orange-900/40 text-orange-400',
    };

    return classes[status] ?? 'bg-gray-800 text-gray-300';
}

function statusLabel(status) {
    return (status ?? '').replaceAll('_', ' ');
}

const processingAppointmentIds = ref([]);

function nextStatusActions(status) {
    const actions = {
        scheduled: [
            { status: 'confirmed', label: 'Confirm' },
            { status: 'cancelled', label: 'Cancel' },
            { status: 'no_show', label: 'Mark no-show' },
        ],
        confirmed: [
            { status: 'checked_in', label: 'Check in' },
            { status: 'cancelled', label: 'Cancel' },
            { status: 'no_show', label: 'Mark no-show' },
        ],
        checked_in: [
            { status: 'waiting', label: 'Move to waiting' },
            { status: 'cancelled', label: 'Cancel' },
        ],
        waiting: [
            { status: 'in_consultation', label: 'Start consultation' },
            { status: 'cancelled', label: 'Cancel' },
        ],
        in_consultation: [
            { status: 'completed', label: 'Complete consultation' },
        ],
    };

    return actions[status] ?? [];
}

function updateAppointmentStatus(appointment, nextStatus) {
    if (processingAppointmentIds.value.includes(appointment.id)) {
        return;
    }

    processingAppointmentIds.value = [
        ...processingAppointmentIds.value,
        appointment.id,
    ];

    router.patch(
        `/clinic/${props.unit.id}/appointments/${appointment.id}/status`,
        { status: nextStatus },
        {
            preserveScroll: true,
            onFinish: () => {
                processingAppointmentIds.value =
                    processingAppointmentIds.value.filter(
                        (id) => id !== appointment.id
                    );
            },
        }
    );
}

const operationalSummary = computed(() => {
    const items = props.operationalAppointments;

    return {
        total: items.length,
        waiting: items.filter((item) => item.status === 'waiting').length,
        inConsultation: items.filter(
            (item) => item.status === 'in_consultation'
        ).length,
        completed: items.filter((item) => item.status === 'completed').length,
    };
});

let operationalRefreshTimer = null;

onMounted(() => {
    operationalRefreshTimer = setInterval(() => {
        if (viewMode.value === 'operational') {
            router.reload({
                only: ['operationalAppointments'],
                preserveScroll: true,
                preserveState: true,
            });
        }
    }, 15000);
});

onUnmounted(() => {
    if (operationalRefreshTimer) {
        clearInterval(operationalRefreshTimer);
    }
});
</script>

<template>
    <Head title="Appointment Management" />

    <div class="min-h-screen bg-[#0d0d0d] p-6 text-white md:p-8">
        <div class="mb-8 flex flex-col justify-between gap-4 md:flex-row md:items-center">
            <div>
                <p class="mb-2 text-sm font-semibold uppercase tracking-widest text-teal-400">
                    {{ unit.name }}
                </p>

                <h1 class="text-3xl font-bold">Appointment Management</h1>

                <p class="mt-2 text-sm text-gray-400">
                    View and manage clinic appointments.
                    All times are displayed in {{ unit.timezone || 'UTC' }}.
                </p>
            </div>

            <Link
                v-if="canManage"
                :href="`/clinic/${unit.id}/appointments/create`"
                class="rounded-lg bg-teal-500 px-5 py-3 text-center font-semibold text-slate-950 transition hover:bg-teal-400"
            >
                + Schedule Appointment
            </Link>
        </div>

        <section class="mb-6 grid gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-[#292929] bg-[#171717] p-5">
                <p class="text-sm text-gray-400">Matching Appointments</p>
                <p class="mt-2 text-3xl font-bold text-teal-400">
                    {{ appointments.total }}
                </p>
            </div>

            <div class="rounded-xl border border-[#292929] bg-[#171717] p-5">
                <p class="text-sm text-gray-400">Current Page</p>
                <p class="mt-2 text-3xl font-bold">
                    {{ appointments.data.length }}
                </p>
            </div>

            <div class="rounded-xl border border-[#292929] bg-[#171717] p-5">
                <p class="text-sm text-gray-400">Clinic Timezone</p>
                <p class="mt-2 text-lg font-bold text-teal-400">
                    {{ unit.timezone || 'UTC' }}
                </p>
            </div>
        </section>

        <section class="mb-6 rounded-xl border border-[#292929] bg-[#171717] p-5">
            <h2 class="mb-4 font-semibold">Search and Filter Appointments</h2>

            <div class="grid gap-4 md:grid-cols-3">
                <input
                    v-model="search"
                    type="search"
                    placeholder="Search by patient name..."
                    class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
                />

                <select
                    v-model="statusFilter"
                    class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
                >
                    <option value="">All statuses</option>
                    <option value="scheduled">Scheduled</option>
                    <option value="confirmed">Confirmed</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="no_show">No Show</option>
                </select>

                <input
                    v-model="dateFilter"
                    type="date"
                    class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
                />
            </div>

            <button
                v-if="search || statusFilter || dateFilter"
                type="button"
                @click="search = ''; statusFilter = ''; dateFilter = ''"
                class="mt-4 text-sm font-semibold text-teal-400 hover:text-teal-300"
            >
                Clear all filters
            </button>
        </section>

        <section class="overflow-hidden rounded-xl border border-[#292929] bg-[#171717]">
            <div class="flex flex-col justify-between gap-4 border-b border-[#292929] p-5 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-lg font-semibold">Clinic Appointments</h2>
                    <p class="mt-1 text-sm text-gray-400">
                        Appointment schedules and assigned doctors.
                    </p>
                </div>

                <div class="flex gap-2">
                    <button
                        type="button"
                        @click="viewMode = 'list'"
                        class="rounded-lg px-4 py-2 text-sm font-semibold transition"
                        :class="viewMode === 'list'
                            ? 'bg-teal-500 text-slate-950'
                            : 'border border-[#444] text-gray-300 hover:border-teal-500'"
                    >
                        List View
                    </button>

                    <button
                        type="button"
                        @click="viewMode = 'operational'"
                        class="rounded-lg px-4 py-2 text-sm font-semibold transition"
                        :class="viewMode === 'operational'
                            ? 'bg-teal-500 text-slate-950'
                            : 'border border-[#444] text-gray-300 hover:border-teal-500'"
                    >
                        Operational View
                    </button>

                    <button
                        type="button"
                        @click="viewMode = 'calendar'"
                        class="rounded-lg px-4 py-2 text-sm font-semibold transition"
                        :class="viewMode === 'calendar'
                            ? 'bg-teal-500 text-slate-950'
                            : 'border border-[#444] text-gray-300 hover:border-teal-500'"
                    >
                        Calendar View
                    </button>
                </div>
            </div>

            <!-- LIST VIEW -->
            <div v-if="viewMode === 'list'">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-[#202020] text-gray-400">
                            <tr>
                                <th class="px-5 py-4">Patient</th>
                                <th class="px-5 py-4">Doctor</th>
                                <th class="px-5 py-4">Date and Time</th>
                                <th class="px-5 py-4">Type</th>
                                <th class="px-5 py-4">Status</th>
                                <th class="px-5 py-4 text-right">Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="appointment in appointments.data"
                                :key="appointment.id"
                                class="border-t border-[#292929] transition hover:bg-[#202020]"
                            >
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-white">
                                        {{ appointment.patient_name || 'Unknown Patient' }}
                                    </p>
                                    <p class="mt-1 text-xs text-gray-500">
                                        Appointment #{{ appointment.id }}
                                    </p>
                                </td>

                                <td class="px-5 py-4 text-gray-300">
                                    {{ appointment.doctor_name || 'Not assigned' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4">
                                    <p class="font-medium text-white">
                                        {{ formatDateTime(appointment.starts_at) }}
                                    </p>
                                    <p class="mt-1 text-xs text-gray-400">
                                        Until {{ formatDateTime(appointment.ends_at) }}
                                    </p>
                                </td>

                                <td class="px-5 py-4 text-gray-300">
                                    {{ appointment.appointment_type || 'General' }}
                                </td>

                                <td class="px-5 py-4">
                                    <span
                                        class="rounded-full px-3 py-1 text-xs font-semibold capitalize"
                                        :class="statusClass(appointment.status)"
                                    >
                                        {{ statusLabel(appointment.status) }}
                                    </span>
                                </td>

                                <td class="px-5 py-4 text-right">
                                    <Link
                                        :href="`/clinic/${unit.id}/appointments/${appointment.id}`"
                                        class="whitespace-nowrap font-semibold text-teal-400 hover:text-teal-300"
                                    >
                                        View Details →
                                    </Link>
                                </td>
                            </tr>

                            <tr v-if="appointments.data.length === 0">
                                <td colspan="6" class="px-5 py-12 text-center text-gray-400">
                                    No appointments found.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-if="appointments.links.length > 3"
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-[#292929] p-5"
                >
                    <p class="text-sm text-gray-400">
                        Showing {{ appointments.from || 0 }} to {{ appointments.to || 0 }}
                        of {{ appointments.total }} appointments
                    </p>

                    <div class="flex flex-wrap gap-2">
                        <template
                            v-for="(link, index) in appointments.links"
                            :key="index"
                        >
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                preserve-state
                                preserve-scroll
                                class="rounded-lg border px-3 py-2 text-sm"
                                :class="link.active
                                    ? 'border-teal-500 bg-teal-600 text-white'
                                    : 'border-[#333] text-gray-300 hover:border-teal-500'"
                                v-html="link.label"
                            />

                            <span
                                v-else
                                class="rounded-lg border border-[#292929] px-3 py-2 text-sm text-gray-600"
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </div>
            </div>

            <!-- CALENDAR VIEW -->
            <div v-else-if="viewMode === 'calendar'" class="p-4 sm:p-5">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="changeMonth(-1)"
                            aria-label="Previous month"
                            class="rounded-lg border border-[#444] px-3 py-2 text-gray-300 hover:border-teal-500 hover:text-teal-400"
                        >
                            ←
                        </button>

                        <h3 class="min-w-36 text-center text-lg font-bold">
                            {{ monthLabel }}
                        </h3>

                        <button
                            type="button"
                            @click="changeMonth(1)"
                            aria-label="Next month"
                            class="rounded-lg border border-[#444] px-3 py-2 text-gray-300 hover:border-teal-500 hover:text-teal-400"
                        >
                            →
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="goToToday"
                        class="rounded-lg border border-teal-500 px-4 py-2 text-sm font-semibold text-teal-400 hover:bg-teal-500/10"
                    >
                        Today
                    </button>
                </div>

                <div class="grid grid-cols-7 overflow-hidden rounded-t-lg border border-[#333] bg-[#202020]">
                    <div
                        v-for="day in ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']"
                        :key="day"
                        class="border-r border-[#333] px-1 py-3 text-center text-xs font-semibold text-gray-400 last:border-r-0 sm:text-sm"
                    >
                        {{ day }}
                    </div>
                </div>

                <div class="grid grid-cols-7 overflow-hidden rounded-b-lg border-b border-l border-[#333]">
                    <div
                        v-for="day in calendarDays"
                        :key="day.key"
                        class="min-h-28 border-r border-t border-[#333] p-1.5 sm:min-h-36 sm:p-2"
                        :class="day.inCurrentMonth ? 'bg-[#171717]' : 'bg-[#111111]'"
                    >
                        <div class="mb-2 flex justify-end">
                            <span
                                class="flex h-7 w-7 items-center justify-center rounded-full text-xs font-semibold"
                                :class="day.isToday
                                    ? 'bg-teal-500 text-slate-950'
                                    : day.inCurrentMonth
                                        ? 'text-gray-300'
                                        : 'text-gray-600'"
                            >
                                {{ day.day }}
                            </span>
                        </div>

                        <div class="space-y-1">
                            <Link
                                v-for="appointment in day.appointments"
                                :key="appointment.id"
                                :href="`/clinic/${unit.id}/appointments/${appointment.id}`"
                                class="block overflow-hidden rounded-md border border-teal-500/20 bg-teal-500/10 p-1.5 text-left transition hover:border-teal-400 hover:bg-teal-500/20"
                                :title="`${appointment.patient_name} - ${appointment.doctor_name}`"
                            >
                                <p class="truncate text-[10px] font-bold text-teal-300 sm:text-xs">
                                    {{ formatTime(appointment.starts_at) }}
                                </p>
                                <p class="truncate text-[10px] font-medium text-white sm:text-xs">
                                    {{ appointment.patient_name || 'Unknown Patient' }}
                                </p>
                                <p class="hidden truncate text-[10px] text-gray-400 sm:block">
                                    {{ appointment.doctor_name || 'Not assigned' }}
                                </p>
                            </Link>
                        </div>
                    </div>
                </div>

                <p class="mt-4 text-xs text-gray-500">
                    Select an appointment to view its details. Calendar times use the clinic timezone.
                </p>

                <div
                    v-if="calendarAppointments.length === 0"
                    class="mt-4 rounded-lg border border-dashed border-[#444] p-6 text-center text-sm text-gray-400"
                >
                    No appointments scheduled in this month.
                </div>
            </div>

            <!-- OPERATIONAL VIEW -->
            <div v-else class="p-5">
                <div class="mb-5 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <h3 class="text-xl font-bold">Today's Clinic Workflow</h3>
                        <p class="mt-1 text-sm text-gray-400">
                            Operational queue for {{ unit.timezone || 'UTC' }}.
                        </p>
                    </div>

                    <span class="rounded-full border border-teal-500/30 bg-teal-500/10 px-3 py-2 text-xs font-semibold text-teal-300">
                        Refreshes every 15 seconds
                    </span>
                </div>

                <div class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl border border-[#333] bg-[#202020] p-4">
                        <p class="text-sm text-gray-400">Today's Appointments</p>
                        <p class="mt-2 text-2xl font-bold text-white">{{ operationalSummary.total }}</p>
                    </div>
                    <div class="rounded-xl border border-[#333] bg-[#202020] p-4">
                        <p class="text-sm text-gray-400">Waiting</p>
                        <p class="mt-2 text-2xl font-bold text-amber-400">{{ operationalSummary.waiting }}</p>
                    </div>
                    <div class="rounded-xl border border-[#333] bg-[#202020] p-4">
                        <p class="text-sm text-gray-400">In Consultation</p>
                        <p class="mt-2 text-2xl font-bold text-sky-400">{{ operationalSummary.inConsultation }}</p>
                    </div>
                    <div class="rounded-xl border border-[#333] bg-[#202020] p-4">
                        <p class="text-sm text-gray-400">Completed</p>
                        <p class="mt-2 text-2xl font-bold text-green-400">{{ operationalSummary.completed }}</p>
                    </div>
                </div>

                <div
                    v-if="operationalAppointments.length === 0"
                    class="rounded-xl border border-dashed border-[#444] p-10 text-center"
                >
                    <p class="font-semibold text-gray-300">No appointments scheduled for today.</p>
                    <p class="mt-2 text-sm text-gray-500">Today's appointments will appear here.</p>
                </div>

                <div v-else class="space-y-3">
                    <article
                        v-for="appointment in operationalAppointments"
                        :key="appointment.id"
                        class="rounded-xl border border-[#333] bg-[#202020] p-4"
                    >
                        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-3">
                                    <h4 class="font-semibold text-white">
                                        {{ appointment.patient_name || 'Unknown Patient' }}
                                    </h4>
                                    <span
                                        class="rounded-full px-3 py-1 text-xs font-semibold capitalize"
                                        :class="statusClass(appointment.status)"
                                    >
                                        {{ statusLabel(appointment.status) }}
                                    </span>
                                </div>

                                <div class="mt-3 grid gap-2 text-sm text-gray-400 sm:grid-cols-3">
                                    <p>
                                        <span class="text-gray-500">Time:</span>
                                        {{ formatTime(appointment.starts_at) }} – {{ formatTime(appointment.ends_at) }}
                                    </p>
                                    <p>
                                        <span class="text-gray-500">Doctor:</span>
                                        {{ appointment.doctor_name || 'Not assigned' }}
                                    </p>
                                    <p>
                                        <span class="text-gray-500">Type:</span>
                                        {{ appointment.appointment_type || 'General' }}
                                    </p>
                                </div>

                                <p class="mt-2 text-xs text-gray-600">
                                    Appointment #{{ appointment.id }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <Link
                                    :href="`/clinic/${unit.id}/appointments/${appointment.id}`"
                                    class="rounded-lg border border-[#444] px-3 py-2 text-sm font-semibold text-gray-300 hover:border-teal-500 hover:text-teal-300"
                                >
                                    Details
                                </Link>

                                <template
                                    v-if="canManage && nextStatusActions(appointment.status).length"
                                >
                                    <button
                                        v-for="action in nextStatusActions(appointment.status)"
                                        :key="action.status"
                                        type="button"
                                        :disabled="processingAppointmentIds.includes(appointment.id)"
                                        @click="updateAppointmentStatus(appointment, action.status)"
                                        class="rounded-lg bg-teal-500 px-3 py-2 text-sm font-semibold text-slate-950 transition hover:bg-teal-400 disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        {{ action.label }}
                                    </button>
                                </template>

                                <span v-else-if="!canManage" class="text-xs text-gray-500">
                                    Read-only
                                </span>
                            </div>
                        </div>
                    </article>
                </div>

                <p class="mt-5 text-xs text-gray-500">
                    This view refreshes periodically; it is not a real-time push connection.
                    Clinical reasons and private notes are not displayed here.
                </p>
            </div>
        </section>
    </div>
</template>
