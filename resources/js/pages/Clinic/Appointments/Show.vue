<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';

const props = defineProps({
    unit: {
        type: Object,
        required: true,
    },
    appointment: {
        type: Object,
        required: true,
    },
    canManage: {
        type: Boolean,
        default: false,
    },
});

const statusClasses = {
    scheduled: 'bg-blue-500/10 text-blue-400 border-blue-500/20',
    confirmed: 'bg-green-500/10 text-green-400 border-green-500/20',
    completed: 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20',
    cancelled: 'bg-red-500/10 text-red-400 border-red-500/20',
    no_show: 'bg-orange-500/10 text-orange-400 border-orange-500/20',
};

function formatDateTime(value) {
    if (!value) return 'Not available';

    // The server sends clinic-local time without a timezone suffix.
    // Parse it as UTC to preserve the displayed wall-clock time.
    const [datePart, timePart] = value.split('T');
    const [year, month, day] = datePart.split('-').map(Number);
    const [hour, minute] = timePart.split(':').map(Number);

    const date = new Date(Date.UTC(year, month - 1, day, hour, minute));

    return new Intl.DateTimeFormat('en-IN', {
        timeZone: 'UTC',
        day: '2-digit',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: true,
    }).format(date);
}

function getDuration() {
    if (!props.appointment.starts_at || !props.appointment.ends_at) {
        return 'Not available';
    }

    const start = new Date(`${props.appointment.starts_at}:00Z`);
    const end = new Date(`${props.appointment.ends_at}:00Z`);

    const minutes = Math.round((end - start) / 60000);

    if (minutes <= 0) return 'Not available';

    const hours = Math.floor(minutes / 60);
    const remainingMinutes = minutes % 60;

    if (hours && remainingMinutes) {
        return `${hours} hr ${remainingMinutes} min`;
    }

    if (hours) return `${hours} hr`;

    return `${remainingMinutes} min`;
}

function formatStatus(status) {
    if (!status) return 'Unknown';

    return status
        .replaceAll('_', ' ')
        .replace(/\b\w/g, (character) => character.toUpperCase());
}

function formatAppointmentType(type) {
    if (!type) return 'Not specified';

    return type
        .replaceAll('_', ' ')
        .replace(/\b\w/g, (character) => character.toUpperCase());
}

function formatCreatedAt(value) {
    if (!value) return 'Not available';

    const date = new Date(`${value.replace(' ', 'T')}Z`);

    if (Number.isNaN(date.getTime())) return value;

    return new Intl.DateTimeFormat('en-IN', {
        timeZone: props.unit.timezone || 'UTC',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: true,
    }).format(date);
}

const appointmentUrl = `/clinic/${props.unit.id}/appointments`;
const editUrl = `${appointmentUrl}/${props.appointment.id}/edit`;
</script>

<template>
    <Head :title="`Appointment #${appointment.id}`" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Page heading -->
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <Link
                        :href="appointmentUrl"
                        class="text-sm font-medium text-teal-700 transition hover:text-teal-900"
                    >
                        ← Back to Appointments
                    </Link>

                    <h1 class="mt-3 text-2xl font-bold text-slate-900">
                        Appointment Details
                    </h1>

                    <p class="mt-1 text-sm text-slate-600">
                        Appointment #{{ appointment.id }} · {{ unit.name }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <Link
                        v-if="canManage"
                        :href="editUrl"
                        class="rounded-lg bg-teal-500 px-5 py-2.5 text-sm font-semibold text-gray-950 transition hover:bg-teal-400"
                    >
                        Edit Appointment
                    </Link>

                    <Link
                        :href="appointmentUrl"
                        class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
                    >
                        All Appointments
                    </Link>
                </div>
            </div>

            <!-- Appointment status -->
            <div class="rounded-xl border border-gray-800 bg-gray-900 p-5">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <p class="text-sm text-gray-400">Current Status</p>

                        <span
                            class="mt-2 inline-flex rounded-full border px-3 py-1 text-sm font-semibold"
                            :class="statusClasses[appointment.status] || 'border-gray-700 bg-gray-800 text-gray-300'"
                        >
                            {{ formatStatus(appointment.status) }}
                        </span>
                    </div>

                    <div class="sm:text-right">
                        <p class="text-sm text-gray-400">Appointment Type</p>
                        <p class="mt-1 font-semibold text-white">
                            {{ formatAppointmentType(appointment.appointment_type) }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Schedule information -->
            <div class="rounded-xl border border-gray-800 bg-gray-900 p-6">
                <h2 class="text-lg font-semibold text-white">
                    Schedule Information
                </h2>

                <div class="mt-5 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <p class="text-sm text-gray-400">Start Date & Time</p>
                        <p class="mt-2 font-medium text-white">
                            {{ formatDateTime(appointment.starts_at) }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-400">End Date & Time</p>
                        <p class="mt-2 font-medium text-white">
                            {{ formatDateTime(appointment.ends_at) }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-400">Duration</p>
                        <p class="mt-2 font-medium text-white">
                            {{ getDuration() }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-400">Clinic Timezone</p>
                        <p class="mt-2 font-medium text-white">
                            {{ unit.timezone || 'UTC' }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Patient and doctor information -->
            <div class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-xl border border-gray-800 bg-gray-900 p-6">
                    <h2 class="text-lg font-semibold text-white">
                        Patient Information
                    </h2>

                    <div class="mt-5">
                        <p class="text-sm text-gray-400">Patient Name</p>
                        <p class="mt-2 font-medium text-white">
                            {{ appointment.patient_name || 'Not available' }}
                        </p>
                    </div>

                    <div class="mt-5">
                        <p class="text-sm text-gray-400">Patient ID</p>
                        <p class="mt-2 font-medium text-white">
                            {{ appointment.patient_id }}
                        </p>
                    </div>
                </div>

                <div class="rounded-xl border border-gray-800 bg-gray-900 p-6">
                    <h2 class="text-lg font-semibold text-white">
                        Doctor Information
                    </h2>

                    <div class="mt-5">
                        <p class="text-sm text-gray-400">Assigned Doctor</p>
                        <p class="mt-2 font-medium text-white">
                            {{ appointment.doctor_name || 'Not assigned' }}
                        </p>
                    </div>

                    <div class="mt-5">
                        <p class="text-sm text-gray-400">Doctor ID</p>
                        <p class="mt-2 font-medium text-white">
                            {{ appointment.doctor_id }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Appointment reason and notes -->
            <div class="rounded-xl border border-gray-800 bg-gray-900 p-6">
                <h2 class="text-lg font-semibold text-white">
                    Clinical & Appointment Notes
                </h2>

                <div class="mt-5">
                    <p class="text-sm text-gray-400">Reason for Appointment</p>

                    <p class="mt-2 whitespace-pre-wrap text-sm leading-6 text-gray-200">
                        {{ appointment.reason || 'No reason provided.' }}
                    </p>
                </div>

                <div class="mt-6 border-t border-gray-800 pt-5">
                    <p class="text-sm text-gray-400">Additional Notes</p>

                    <p class="mt-2 whitespace-pre-wrap text-sm leading-6 text-gray-200">
                        {{ appointment.notes || 'No additional notes.' }}
                    </p>
                </div>
            </div>

            <!-- Record information -->
            <div class="rounded-xl border border-gray-800 bg-gray-900 p-6">
                <h2 class="text-lg font-semibold text-white">
                    Record Information
                </h2>

                <div class="mt-5 grid gap-6 sm:grid-cols-2">
                    <div>
                        <p class="text-sm text-gray-400">Created By</p>
                        <p class="mt-2 font-medium text-white">
                            {{ appointment.created_by_name || 'Not available' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-400">Created At</p>
                        <p class="mt-2 font-medium text-white">
                            {{ formatCreatedAt(appointment.created_at) }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
