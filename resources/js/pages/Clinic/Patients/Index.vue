
<script setup>
import AuthenticatedLayout from '../../../layouts/AuthenticatedLayout.vue'

defineOptions({
    layout: AuthenticatedLayout,
})

import { Head, Link, router } from '@inertiajs/vue3'
import { ref, watch } from 'vue'


const props = defineProps({
    unit: Object,
    patients: Object,
    filters: Object,
    canCreate: Boolean,
})

// Search field starts with the current search filter.
const search = ref(props.filters.search ?? '')

watch(search, (value, oldValue, onCleanup) => {
    const timeout = setTimeout(() => {
        router.get(
            `/clinic/${props.unit.id}/patients`,
            { search: value },
            {
                preserveState: true,
                replace: true,
            }
        )
    }, 300)

    onCleanup(() => clearTimeout(timeout))
})
function formatDate(date) {
    if (!date) return 'Not provided'

    return new Date(date + 'T00:00:00').toLocaleDateString()
}
</script>

<template>
    <Head title="Patient Management" />

    <div class="min-h-screen bg-[#0d0d0d] p-6 text-white md:p-8">

        <!-- Header -->
        <div class="mb-8 flex flex-col justify-between gap-4 md:flex-row md:items-center">
            <div>
                <p class="mb-2 text-sm text-[#d4af72]">
                    {{ unit.name }}
                </p>

                <h1 class="text-3xl font-bold">
                    Patient Management
                </h1>

                <p class="mt-2 text-sm text-gray-400">
                    Manage and view patients registered with this clinic.
                </p>
            </div>

            <Link
                v-if="canCreate"
                :href="`/clinic/${unit.id}/patients/create`"
                class="rounded-lg bg-[#d4af72] px-5 py-3 text-center font-semibold text-black transition hover:bg-[#f0d39e]"
            >
                + Register Patient
            </Link>
        </div>

        <!-- Patient count -->
        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="rounded-xl border border-[#292929] bg-[#171717] p-5">
                <p class="text-sm text-gray-400">Total Patients</p>

                <p class="mt-2 text-3xl font-bold text-[#d4af72]">
                    {{ patients.total }}
                </p>
            </div>
        </div>

        <!-- Search -->
        <div class="mb-6 rounded-xl border border-[#292929] bg-[#171717] p-5">
            <label class="mb-2 block text-sm font-medium text-gray-300">
                Search Patients
            </label>

            <input
                v-model="search"
                type="text"
                placeholder="Search by name, email or phone..."
                class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none transition focus:border-[#d4af72]"
            />
        </div>

        <!-- Patient table -->
        <div class="overflow-hidden rounded-xl border border-[#292929] bg-[#171717]">

            <div class="border-b border-[#292929] p-5">
                <h2 class="text-lg font-semibold">
                    Registered Patients
                </h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[#202020] text-gray-400">
                        <tr>
                            <th class="px-5 py-4">Patient</th>
                            <th class="px-5 py-4">Date of Birth</th>
                            <th class="px-5 py-4">Sex</th>
                            <th class="px-5 py-4">Email</th>
                            <th class="px-5 py-4">Phone</th>
                            <th class="px-5 py-4 text-right">Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="patient in patients.data"
                            :key="patient.id"
                            class="border-t border-[#292929] transition hover:bg-[#202020]"
                        >
                            <td class="px-5 py-4 font-medium text-white">
                                {{ patient.first_name }} {{ patient.last_name }}
                            </td>

                            <td class="px-5 py-4 text-gray-400">
                                {{ formatDate(patient.date_of_birth) }}
                            </td>

                            <td class="px-5 py-4 capitalize text-gray-400">
                                {{ patient.sex || 'Not provided' }}
                            </td>

                            <td class="px-5 py-4 text-gray-400">
                                {{ patient.email || 'Not provided' }}
                            </td>

                            <td class="px-5 py-4 text-gray-400">
                                {{ patient.phone || 'Not provided' }}
                            </td>

                            <td class="px-5 py-4 text-right">
                                <Link
                                    :href="`/clinic/${unit.id}/patients/${patient.id}`"
                                    class="font-semibold text-[#d4af72] hover:text-[#f0d39e]"
                                >
                                    View Profile →
                                </Link>
                            </td>
                        </tr>

                        <tr v-if="patients.data.length === 0">
                            <td
                                colspan="6"
                                class="px-5 py-12 text-center text-gray-400"
                            >
                                No patients found.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div
                v-if="patients.links.length > 3"
                class="flex flex-wrap items-center justify-between gap-3 border-t border-[#292929] p-5"
            >
                <p class="text-sm text-gray-400">
                    Showing {{ patients.from || 0 }} to {{ patients.to || 0 }}
                    of {{ patients.total }} patients
                </p>

                <div class="flex flex-wrap gap-2">
                    <template
                        v-for="(link, index) in patients.links"
                        :key="index"
                    >
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-state
                            class="rounded-lg border px-3 py-2 text-sm transition"
                            :class="link.active
                                ? 'border-[#d4af72] bg-[#d4af72] text-black'
                                : 'border-[#333] text-gray-300 hover:border-[#d4af72]'"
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
    </div>
</template>

