<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../../layouts/AuthenticatedLayout.vue';

defineOptions({
    layout: AuthenticatedLayout,
});

const props = defineProps({
    unit: Object,
    patients: Array,
    doctors: Array,
    timezone: String,
});

const form = useForm({
    patient_id: '',
    doctor_id: '',
    starts_at: '',
    ends_at: '',
    appointment_type: '',
    reason: '',
    notes: '',
});

function submit() {
    form.post(`/clinic/${props.unit.id}/appointments`);
}
</script>

<template>
    <Head title="Schedule Appointment" />

    <div class="min-h-screen bg-[#0d0d0d] p-6 text-white md:p-8">
        <div class="mb-8">
            <Link
                :href="`/clinic/${unit.id}/appointments`"
                class="text-sm font-semibold text-teal-400 hover:text-teal-300"
            >
                ← Back to Appointments
            </Link>

            <p class="mt-6 text-sm font-semibold uppercase tracking-widest text-teal-400">
                {{ unit.name }}
            </p>

            <h1 class="mt-2 text-3xl font-bold">Schedule Appointment</h1>

            <p class="mt-2 text-sm text-gray-400">
                Register a new patient appointment.
                Clinic timezone: {{ timezone }}
            </p>
        </div>

        <form
            @submit.prevent="submit"
            class="max-w-4xl space-y-6 rounded-xl border border-[#292929] bg-[#171717] p-6 md:p-8"
        >
            <!-- Patient and doctor -->
            <section>
                <h2 class="mb-5 text-lg font-semibold">Patient and Doctor</h2>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm text-gray-300">
                            Select Patient *
                        </label>

                        <select
                            v-model="form.patient_id"
                            required
                            class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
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

                        <p v-if="form.errors.patient_id" class="mt-2 text-sm text-red-400">
                            {{ form.errors.patient_id }}
                        </p>

                        <p v-if="patients.length === 0" class="mt-2 text-sm text-amber-400">
                            No active patients are available in this clinic.
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm text-gray-300">
                            Assign Doctor *
                        </label>

                        <select
                            v-model="form.doctor_id"
                            required
                            class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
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

                        <p v-if="form.errors.doctor_id" class="mt-2 text-sm text-red-400">
                            {{ form.errors.doctor_id }}
                        </p>

                        <p v-if="doctors.length === 0" class="mt-2 text-sm text-amber-400">
                            No active doctors are available in this clinic.
                        </p>
                    </div>
                </div>
            </section>

            <div class="border-t border-[#292929]"></div>

            <!-- Date and time -->
            <section>
                <h2 class="mb-5 text-lg font-semibold">Appointment Schedule</h2>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm text-gray-300">
                            Start Date and Time *
                        </label>

                        <input
                            v-model="form.starts_at"
                            type="datetime-local"
                            required
                            class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
                        />

                        <p v-if="form.errors.starts_at" class="mt-2 text-sm text-red-400">
                            {{ form.errors.starts_at }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm text-gray-300">
                            End Date and Time *
                        </label>

                        <input
                            v-model="form.ends_at"
                            type="datetime-local"
                            required
                            class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
                        />

                        <p v-if="form.errors.ends_at" class="mt-2 text-sm text-red-400">
                            {{ form.errors.ends_at }}
                        </p>
                    </div>
                </div>

                <p class="mt-3 text-xs text-gray-500">
                    Enter times using the clinic's local timezone: {{ timezone }}.
                    The system stores appointment times in UTC.
                </p>
            </section>

            <div class="border-t border-[#292929]"></div>

            <!-- Appointment details -->
            <section>
                <h2 class="mb-5 text-lg font-semibold">Appointment Details</h2>

                <div class="space-y-5">
                    <div>
                        <label class="mb-2 block text-sm text-gray-300">
                            Appointment Type
                        </label>

                        <input
                            v-model="form.appointment_type"
                            type="text"
                            maxlength="100"
                            placeholder="e.g. General Consultation, Follow-up"
                            class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
                        />

                        <p v-if="form.errors.appointment_type" class="mt-2 text-sm text-red-400">
                            {{ form.errors.appointment_type }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm text-gray-300">
                            Reason for Appointment
                        </label>

                        <textarea
                            v-model="form.reason"
                            rows="3"
                            maxlength="10000"
                            placeholder="Enter the reason for the visit..."
                            class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
                        ></textarea>

                        <p v-if="form.errors.reason" class="mt-2 text-sm text-red-400">
                            {{ form.errors.reason }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm text-gray-300">
                            Internal Notes
                        </label>

                        <textarea
                            v-model="form.notes"
                            rows="4"
                            maxlength="20000"
                            placeholder="Enter internal appointment notes..."
                            class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
                        ></textarea>

                        <p v-if="form.errors.notes" class="mt-2 text-sm text-red-400">
                            {{ form.errors.notes }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- General error -->
            <div
                v-if="form.errors.appointment"
                class="rounded-lg border border-red-800 bg-red-900/20 p-4 text-sm text-red-400"
            >
                {{ form.errors.appointment }}
            </div>

            <!-- Actions -->
            <div class="flex flex-col-reverse gap-3 border-t border-[#292929] pt-6 sm:flex-row sm:justify-end">
                <Link
                    :href="`/clinic/${unit.id}/appointments`"
                    class="rounded-lg border border-[#444] px-5 py-3 text-center font-semibold text-gray-300 transition hover:bg-[#252525]"
                >
                    Cancel
                </Link>

                <button
                    type="submit"
                    :disabled="form.processing || patients.length === 0 || doctors.length === 0"
                    class="rounded-lg bg-teal-500 px-6 py-3 font-semibold text-slate-950 transition hover:bg-teal-400 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {{ form.processing ? 'Scheduling...' : 'Schedule Appointment' }}
                </button>
            </div>
        </form>
    </div>
</template>
