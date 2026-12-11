<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../../layouts/AuthenticatedLayout.vue';

defineOptions({
    layout: AuthenticatedLayout,
});

defineProps({
    unit: Object,
    patient: Object,
    medicalRecord: Object,
    versions: Array,
    canUpdate: Boolean,
});

function formatDate(value) {
    if (!value) return 'Not provided';

    return new Date(value + 'T00:00:00').toLocaleDateString();
}

function formatDateTime(value) {
    if (!value) return 'Not available';

    return new Date(value.replace(' ', 'T')).toLocaleString();
}
</script>

<template>
    <Head title="Medical Record" />

    <div class="min-h-screen bg-[#0d0d0d] p-6 text-white md:p-8">
        <div class="mb-8 flex flex-col justify-between gap-4 md:flex-row md:items-center">
            <div>
                <p class="mb-2 text-sm text-teal-400">{{ unit.name }}</p>

                <h1 class="text-3xl font-bold">Medical Record</h1>

                <p class="mt-2 text-sm text-gray-400">
                    {{ patient.first_name }} {{ patient.last_name }}
                    · Patient ID #{{ patient.id }}
                </p>

                <p class="mt-1 text-sm text-gray-500">
                    Record ID #{{ medicalRecord.id }}
                </p>
            </div>

            <div class="flex flex-wrap gap-3">
                <Link
                    :href="`/clinic/${unit.id}/patients/${patient.id}/medical-records`"
                    class="rounded-lg border border-[#444] px-5 py-3 text-center font-medium text-gray-300 transition hover:bg-[#252525]"
                >
                    Medical History
                </Link>

                <Link
                    v-if="canUpdate"
                    :href="`/clinic/${unit.id}/patients/${patient.id}/medical-records/${medicalRecord.id}/edit`"
                    class="rounded-lg bg-teal-600 px-5 py-3 text-center font-semibold text-white transition hover:bg-teal-700"
                >
                    Edit Record
                </Link>
            </div>
        </div>

        <!-- Consultation information -->
        <section class="mb-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-xl border border-[#292929] bg-[#171717] p-5">
                <p class="text-sm text-gray-400">Consultation Date</p>
                <p class="mt-2 text-xl font-bold text-teal-400">
                    {{ formatDate(medicalRecord.record_date) }}
                </p>
            </div>

            <div class="rounded-xl border border-[#292929] bg-[#171717] p-5">
                <p class="text-sm text-gray-400">Attending Doctor</p>
                <p class="mt-2 text-xl font-bold">
                    {{ medicalRecord.doctor_name || 'Not available' }}
                </p>
            </div>

            <div class="rounded-xl border border-[#292929] bg-[#171717] p-5">
                <p class="text-sm text-gray-400">Follow-up Date</p>
                <p class="mt-2 text-xl font-bold">
                    {{ formatDate(medicalRecord.follow_up_date) }}
                </p>
            </div>
        </section>

        <!-- Clinical information -->
        <section class="overflow-hidden rounded-xl border border-[#292929] bg-[#171717]">
            <div class="border-b border-[#292929] p-6">
                <h2 class="text-xl font-bold">Clinical Information</h2>
                <p class="mt-1 text-sm text-gray-400">
                    Confidential consultation details.
                </p>
            </div>

            <div class="grid gap-8 p-6 md:grid-cols-2 md:p-8">
                <div class="md:col-span-2">
                    <h3 class="font-semibold text-teal-400">Diagnosis</h3>
                    <p class="mt-3 whitespace-pre-line break-words text-gray-200">
                        {{ medicalRecord.diagnosis }}
                    </p>
                </div>

                <div class="md:col-span-2 border-t border-[#292929] pt-6">
                    <h3 class="font-semibold text-teal-400">Symptoms</h3>
                    <p class="mt-3 whitespace-pre-line break-words text-gray-300">
                        {{ medicalRecord.symptoms || 'Not documented' }}
                    </p>
                </div>

                <div class="md:col-span-2 border-t border-[#292929] pt-6">
                    <h3 class="font-semibold text-teal-400">Clinical Notes</h3>
                    <p class="mt-3 whitespace-pre-line break-words text-gray-300">
                        {{ medicalRecord.clinical_notes || 'Not documented' }}
                    </p>
                </div>

                <div class="md:col-span-2 border-t border-[#292929] pt-6">
                    <h3 class="font-semibold text-teal-400">Treatment Plan</h3>
                    <p class="mt-3 whitespace-pre-line break-words text-gray-300">
                        {{ medicalRecord.treatment_plan || 'Not documented' }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Version history -->
        <section class="mt-8 overflow-hidden rounded-xl border border-[#292929] bg-[#171717]">
            <div class="border-b border-[#292929] p-6">
                <h2 class="text-xl font-bold">Record History</h2>

                <p class="mt-1 text-sm text-gray-400">
                    Previous saved versions of this medical record.
                </p>
            </div>

            <div class="divide-y divide-[#292929]">
                <details
                    v-for="version in versions"
                    :key="version.version_number"
                    class="p-6"
                >
                    <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold text-teal-400">
                                Version {{ version.version_number }}
                                · {{ version.action }}
                            </p>

                            <p class="mt-1 text-sm text-gray-400">
                                Changed by {{ version.changed_by || 'Unknown' }}
                            </p>

                            <p class="mt-1 text-xs text-gray-500">
                                {{ formatDateTime(version.created_at) }}
                            </p>
                        </div>

                        <span class="text-sm text-gray-400">
                            View snapshot ↓
                        </span>
                    </summary>

                    <div class="mt-5 grid gap-5 border-t border-[#292929] pt-5 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <p class="text-sm font-semibold text-gray-400">Diagnosis</p>
                            <p class="mt-2 whitespace-pre-line break-words text-gray-200">
                                {{ version.snapshot?.diagnosis }}
                            </p>
                        </div>

                        <div>
                            <p class="text-sm font-semibold text-gray-400">Symptoms</p>
                            <p class="mt-2 whitespace-pre-line break-words text-gray-300">
                                {{ version.snapshot?.symptoms || 'Not documented' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-sm font-semibold text-gray-400">Clinical Notes</p>
                            <p class="mt-2 whitespace-pre-line break-words text-gray-300">
                                {{ version.snapshot?.clinical_notes || 'Not documented' }}
                            </p>
                        </div>

                        <div class="md:col-span-2">
                            <p class="text-sm font-semibold text-gray-400">Treatment Plan</p>
                            <p class="mt-2 whitespace-pre-line break-words text-gray-300">
                                {{ version.snapshot?.treatment_plan || 'Not documented' }}
                            </p>
                        </div>
                    </div>
                </details>
            </div>
        </section>

        <section class="mt-6 rounded-lg border border-amber-700/40 bg-amber-950/20 p-4">
            <p class="text-sm text-amber-200">
                Confidential medical information. Access and changes are restricted
                according to your clinic permissions.
            </p>
        </section>
    </div>
</template>
