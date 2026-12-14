
<script setup>
import AuthenticatedLayout from '../../../layouts/AuthenticatedLayout.vue'

defineOptions({
    layout: AuthenticatedLayout,
})

import { Head, Link } from '@inertiajs/vue3'

defineProps({
    unit: Object,
    patient: Object,
    canUpdate: Boolean,
    canViewMedicalRecords: Boolean,
    canViewConsents: Boolean,
    canViewAudit: Boolean,
})
</script>

<template>
    <Head title="Patient Profile" />

    <div class="min-h-screen bg-[#0d0d0d] p-6 text-white md:p-8">

        <!-- Header -->
        <div class="mb-8 flex flex-col justify-between gap-4 md:flex-row md:items-center">
            <div>
                <p class="mb-2 text-sm text-[#d4af72]">
                    {{ unit.name }}
                </p>

                <h1 class="text-3xl font-bold">
                    Patient Profile
                </h1>

                <p class="mt-2 text-sm text-gray-400">
                    View registered patient information.
                </p>
            </div>

            <div class="flex flex-wrap gap-3">
                <Link
                    :href="`/clinic/${unit.id}/patients`"
                    class="rounded-lg border border-[#444] px-5 py-3 text-center font-medium text-gray-300 transition hover:bg-[#252525]"
                >
                    Back to Patients
                </Link>

                <Link
                    v-if="canViewMedicalRecords"
                    :href="`/clinic/${unit.id}/patients/${patient.id}/medical-records`"
                    class="rounded-lg border border-teal-600 px-5 py-3 text-center font-semibold text-teal-400 transition hover:bg-teal-900/20"
                >
                    Medical History
                </Link>

                <Link
                    v-if="canViewConsents"
                    :href="`/clinic/${unit.id}/patients/${patient.id}/consents`"
                    class="rounded-lg border border-[#d4af72] px-5 py-3 text-center font-semibold text-[#d4af72] transition hover:bg-[#d4af72]/10"
                >
                    Consent History
                </Link>

                <Link
                    v-if="canViewAudit"
                    :href="`/clinic/${unit.id}/patients/${patient.id}/audit-history`"
                    class="rounded-lg border border-purple-600 px-5 py-3 text-center font-semibold text-purple-400 transition hover:bg-purple-900/20"
                >
                    Audit History
                </Link>

                <Link
                    v-if="canUpdate"
                    :href="`/clinic/${unit.id}/patients/${patient.id}/edit`"
                    class="rounded-lg bg-[#d4af72] px-5 py-3 text-center font-semibold text-black transition hover:bg-[#f0d39e]"
                >
                    Edit Patient
                </Link>
            </div>
        </div>

        <!-- Patient information -->
        <div class="max-w-4xl overflow-hidden rounded-xl border border-[#292929] bg-[#171717]">

            <div class="border-b border-[#292929] p-6 md:p-8">
                <div class="flex items-center gap-4">
                    <div class="flex h-16 w-16 items-center justify-center rounded-full bg-[#d4af72]/15 text-2xl font-bold text-[#d4af72]">
                        {{ patient.first_name?.charAt(0)?.toUpperCase() }}
                    </div>

                    <div>
                        <h2 class="text-2xl font-bold">
                            {{ patient.first_name }} {{ patient.last_name }}
                        </h2>

                        <p class="mt-1 text-sm text-gray-400">
                            Patient ID: #{{ patient.id }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="p-6 md:p-8">
                <h3 class="mb-6 text-lg font-semibold text-[#d4af72]">
                    Personal Information
                </h3>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

                    <div>
                        <p class="text-sm text-gray-500">First Name</p>
                        <p class="mt-2 font-medium">
                            {{ patient.first_name }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Last Name</p>
                        <p class="mt-2 font-medium">
                            {{ patient.last_name || 'Not provided' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Date of Birth</p>
                        <p class="mt-2 font-medium">
                            {{ patient.date_of_birth || 'Not provided' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Sex</p>
                        <p class="mt-2 font-medium capitalize">
                            {{ patient.sex || 'Not provided' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Email Address</p>
                        <p class="mt-2 break-all font-medium">
                            {{ patient.email || 'Not provided' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Phone Number</p>
                        <p class="mt-2 font-medium">
                            {{ patient.phone || 'Not provided' }}
                        </p>
                    </div>

                    <div class="md:col-span-2">
                        <p class="text-sm text-gray-500">Address</p>
                        <p class="mt-2 whitespace-pre-line break-words font-medium">
                            {{ patient.address || 'Not provided' }}
                        </p>
                    </div>

                </div>
            </div>

        </div>
    </div>
</template>

