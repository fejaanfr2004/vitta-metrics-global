<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../../layouts/AuthenticatedLayout.vue';

defineOptions({
    layout: AuthenticatedLayout,
});

defineProps({
    unit: Object,
    patient: Object,
    records: Object,
    canCreate: Boolean,
});

function formatDate(date) {
    if (!date) return 'Not provided';

    return new Date(date + 'T00:00:00').toLocaleDateString();
}
</script>

<template>
    <Head title="Patient Medical History" />

    <div class="min-h-screen bg-[#0d0d0d] p-6 text-white md:p-8">
        <div class="mb-8 flex flex-col justify-between gap-4 md:flex-row md:items-center">
            <div>
                <p class="mb-2 text-sm text-teal-400">{{ unit.name }}</p>

                <h1 class="text-3xl font-bold">Medical History</h1>

                <p class="mt-2 text-gray-400">
                    {{ patient.first_name }} {{ patient.last_name }}
                    · Patient ID #{{ patient.id }}
                </p>
            </div>

            <div class="flex flex-wrap gap-3">
                <Link
                    :href="`/clinic/${unit.id}/patients/${patient.id}`"
                    class="rounded-lg border border-[#444] px-5 py-3 text-center text-gray-300 hover:bg-[#252525]"
                >
                    Back to Patient
                </Link>

                <Link
                    v-if="canCreate"
                    :href="`/clinic/${unit.id}/patients/${patient.id}/medical-records/create`"
                    class="rounded-lg bg-[#d4af72] px-5 py-3 text-center font-semibold text-black hover:bg-[#f0d39e]"
                >
                    + Create Medical Record
                </Link>
            </div>
        </div>

        <section class="mb-6 rounded-xl border border-[#292929] bg-[#171717] p-6">
            <p class="text-sm text-gray-400">Total Medical Records</p>

            <p class="mt-2 text-3xl font-bold text-teal-400">
                {{ records.total }}
            </p>
        </section>

        <section class="overflow-hidden rounded-xl border border-[#292929] bg-[#171717]">
            <div class="border-b border-[#292929] p-5">
                <h2 class="text-lg font-semibold">Consultation History</h2>

                <p class="mt-1 text-sm text-gray-400">
                    Clinical records created for this patient at this clinic.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[#202020] text-gray-400">
                        <tr>
                            <th class="px-5 py-4">Record Date</th>
                            <th class="px-5 py-4">Diagnosis</th>
                            <th class="px-5 py-4">Doctor</th>
                            <th class="px-5 py-4">Follow-up</th>
                            <th class="px-5 py-4 text-right">Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="record in records.data"
                            :key="record.id"
                            class="border-t border-[#292929] hover:bg-[#202020]"
                        >
                            <td class="whitespace-nowrap px-5 py-4">
                                {{ formatDate(record.record_date) }}
                            </td>

                            <td class="max-w-xs px-5 py-4">
                                <p class="whitespace-pre-line break-words">
                                    {{ record.diagnosis }}
                                </p>
                            </td>

                            <td class="px-5 py-4 text-gray-400">
                                {{ record.doctor_name || 'Not available' }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-gray-400">
                                {{ formatDate(record.follow_up_date) }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                <Link
                                    :href="`/clinic/${unit.id}/patients/${patient.id}/medical-records/${record.id}`"
                                    class="font-semibold text-teal-400 hover:text-teal-300"
                                >
                                    View Record
                                </Link>
                            </td>
                        </tr>

                        <tr v-if="records.data.length === 0">
                            <td colspan="5" class="px-5 py-14 text-center text-gray-400">
                                <p class="text-lg font-semibold">No medical records yet</p>
                                <p class="mt-2 text-sm">
                                    Clinical consultation records will appear here.
                                </p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="records.links.length > 3"
                class="flex flex-wrap justify-between gap-3 border-t border-[#292929] p-5"
            >
                <p class="text-sm text-gray-400">
                    Showing {{ records.from || 0 }} to {{ records.to || 0 }}
                    of {{ records.total }} records
                </p>

                <div class="flex flex-wrap gap-2">
                    <template v-for="(link, index) in records.links" :key="index">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-state
                            class="rounded-lg border px-3 py-2 text-sm"
                            :class="link.active
                                ? 'border-teal-500 bg-teal-700 text-white'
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
        </section>
    </div>
</template>
