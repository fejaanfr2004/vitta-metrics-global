<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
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
    patients: {
        type: Array,
        default: () => [],
    },
    doctors: {
        type: Array,
        default: () => [],
    },
    timezone: {
        type: String,
        default: 'UTC',
    },
});

const form = useForm({
    patient_id: props.appointment.patient_id,
    doctor_id: props.appointment.doctor_id,
    starts_at: props.appointment.starts_at,
    ends_at: props.appointment.ends_at,
    appointment_type: props.appointment.appointment_type || 'consultation',
    reason: props.appointment.reason || '',
    notes: props.appointment.notes || '',
    status: props.appointment.status || 'scheduled',
});

const appointmentUrl = `/clinic/${props.unit.id}/appointments`;
const updateUrl = `${appointmentUrl}/${props.appointment.id}`;

const statuses = [
    { value: 'scheduled', label: 'Scheduled' },
    { value: 'confirmed', label: 'Confirmed' },
    { value: 'completed', label: 'Completed' },
    { value: 'cancelled', label: 'Cancelled' },
    { value: 'no_show', label: 'No Show' },
];

function submit() {
    form.put(updateUrl);
}
</script>

<template>
    <Head :title="`Edit Appointment #${appointment.id}`" />

    <AuthenticatedLayout>
        <div class="mx-auto max-w-4xl space-y-6">
            <!-- Heading -->
            <div>
                <Link
                    :href="`${appointmentUrl}/${appointment.id}`"
                    class="text-sm text-teal-400 transition hover:text-teal-300"
                >
                    ← Back to Appointment Details
                </Link>

                <h1 class="mt-3 text-2xl font-bold text-white">
                    Edit Appointment
                </h1>

                <p class="mt-1 text-sm text-gray-400">
                    Update appointment #{{ appointment.id }} for {{ unit.name }}.
                </p>
            </div>

            <!-- General error -->
            <div
                v-if="form.errors.appointment"
                class="rounded-lg border border-red-500/30 bg-red-500/10 p-4 text-sm text-red-400"
            >
                {{ form.errors.appointment }}
            </div>

            <!-- Form -->
            <form
                @submit.prevent="submit"
                class="space-y-6 rounded-xl border border-gray-800 bg-gray-900 p-6"
            >
                <!-- Patient and doctor -->
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-300">
                            Patient <span class="text-red-400">*</span>
                        </label>

                        <select
                            v-model="form.patient_id"
                            required
                            class="w-full rounded-lg border border-gray-700 bg-gray-950 px-3 py-3 text-sm text-white outline-none focus:border-teal-500"
                        >
                            <option value="" disabled>Select a patient</option>

                            <option
                                v-for="patient in patients"
                                :key="patient.id"
                                :value="patient.id"
                            >
                                {{ patient.first_name }} {{ patient.last_name }}
                            </option>
                        </select>

                        <p v-if="form.errors.patient_id" class="mt-1 text-sm text-red-400">
                            {{ form.errors.patient_id }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-300">
                            Doctor <span class="text-red-400">*</span>
                        </label>

                        <select
                            v-model="form.doctor_id"
                            required
                            class="w-full rounded-lg border border-gray-700 bg-gray-950 px-3 py-3 text-sm text-white outline-none focus:border-teal-500"
                        >
                            <option value="" disabled>Select a doctor</option>

                            <option
                                v-for="doctor in doctors"
                                :key="doctor.id"
                                :value="doctor.id"
                            >
                                {{ doctor.name }}
                            </option>
                        </select>

                        <p v-if="form.errors.doctor_id" class="mt-1 text-sm text-red-400">
                            {{ form.errors.doctor_id }}
                        </p>
                    </div>
                </div>

                <!-- Schedule -->
                <div class="border-t border-gray-800 pt-5">
                    <h2 class="text-lg font-semibold text-white">
                        Appointment Schedule
                    </h2>

                    <p class="mt-1 text-sm text-gray-400">
                        All dates and times use {{ timezone }}.
                    </p>

                    <div class="mt-5 grid gap-5 sm:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-300">
                                Start Date & Time <span class="text-red-400">*</span>
                            </label>

                            <input
                                v-model="form.starts_at"
                                type="datetime-local"
                                required
                                class="w-full rounded-lg border border-gray-700 bg-gray-950 px-3 py-3 text-sm text-white outline-none focus:border-teal-500"
                            />

                            <p v-if="form.errors.starts_at" class="mt-1 text-sm text-red-400">
                                {{ form.errors.starts_at }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-300">
                                End Date & Time <span class="text-red-400">*</span>
                            </label>

                            <input
                                v-model="form.ends_at"
                                type="datetime-local"
                                required
                                class="w-full rounded-lg border border-gray-700 bg-gray-950 px-3 py-3 text-sm text-white outline-none focus:border-teal-500"
                            />

                            <p v-if="form.errors.ends_at" class="mt-1 text-sm text-red-400">
                                {{ form.errors.ends_at }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Type and status -->
                <div class="grid gap-5 border-t border-gray-800 pt-5 sm:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-300">
                            Appointment Type <span class="text-red-400">*</span>
                        </label>

                        <select
                            v-model="form.appointment_type"
                            required
                            class="w-full rounded-lg border border-gray-700 bg-gray-950 px-3 py-3 text-sm text-white outline-none focus:border-teal-500"
                        >
                            <option value="consultation">Consultation</option>
                            <option value="follow_up">Follow-up</option>
                            <option value="checkup">General Checkup</option>
                            <option value="emergency">Emergency</option>
                            <option value="procedure">Procedure</option>
                            <option value="other">Other</option>
                        </select>

                        <p v-if="form.errors.appointment_type" class="mt-1 text-sm text-red-400">
                            {{ form.errors.appointment_type }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-300">
                            Appointment Status <span class="text-red-400">*</span>
                        </label>

                        <select
                            v-model="form.status"
                            required
                            class="w-full rounded-lg border border-gray-700 bg-gray-950 px-3 py-3 text-sm text-white outline-none focus:border-teal-500"
                        >
                            <option
                                v-for="status in statuses"
                                :key="status.value"
                                :value="status.value"
                            >
                                {{ status.label }}
                            </option>
                        </select>

                        <p v-if="form.errors.status" class="mt-1 text-sm text-red-400">
                            {{ form.errors.status }}
                        </p>
                    </div>
                </div>

                <!-- Reason -->
                <div class="border-t border-gray-800 pt-5">
                    <label class="mb-2 block text-sm font-medium text-gray-300">
                        Reason for Appointment
                    </label>

                    <textarea
                        v-model="form.reason"
                        rows="4"
                        maxlength="10000"
                        placeholder="Enter the reason for this appointment..."
                        class="w-full rounded-lg border border-gray-700 bg-gray-950 px-3 py-3 text-sm text-white outline-none placeholder:text-gray-600 focus:border-teal-500"
                    ></textarea>

                    <p v-if="form.errors.reason" class="mt-1 text-sm text-red-400">
                        {{ form.errors.reason }}
                    </p>
                </div>

                <!-- Notes -->
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-300">
                        Additional Notes
                    </label>

                    <textarea
                        v-model="form.notes"
                        rows="4"
                        maxlength="10000"
                        placeholder="Enter any additional appointment notes..."
                        class="w-full rounded-lg border border-gray-700 bg-gray-950 px-3 py-3 text-sm text-white outline-none placeholder:text-gray-600 focus:border-teal-500"
                    ></textarea>

                    <p v-if="form.errors.notes" class="mt-1 text-sm text-red-400">
                        {{ form.errors.notes }}
                    </p>
                </div>

                <!-- Buttons -->
                <div class="flex flex-col-reverse gap-3 border-t border-gray-800 pt-5 sm:flex-row sm:justify-end">
                    <Link
                        :href="`${appointmentUrl}/${appointment.id}`"
                        class="rounded-lg border border-gray-700 px-5 py-3 text-center text-sm font-medium text-gray-300 transition hover:bg-gray-800"
                    >
                        Cancel
                    </Link>

                    <button
                        type="submit"
                        :disabled="form.processing || patients.length === 0 || doctors.length === 0"
                        class="rounded-lg bg-teal-500 px-6 py-3 text-sm font-semibold text-gray-950 transition hover:bg-teal-400 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ form.processing ? 'Saving Changes...' : 'Update Appointment' }}
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
