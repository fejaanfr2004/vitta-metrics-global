<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../layouts/AuthenticatedLayout.vue';

defineOptions({
    layout: AuthenticatedLayout,
});

defineProps({
    unit: {
        type: Object,
        required: true,
    },

    network: {
        type: Object,
        default: null,
    },

    canViewPatients: {
        type: Boolean,
        default: false,
    },

    patientStats: {
        type: Object,
        default: () => ({
            active: 0,
            new_this_month: 0,
        }),
    },
});
</script>

<template>
    <Head title="Clinic Dashboard | Vitta Metrics Global" />

    <div>
        <div class="mb-8">
            <p class="text-sm font-semibold uppercase tracking-widest text-teal-600">
                Authorized Clinic Workspace
            </p>

            <h1 class="mt-2 text-3xl font-bold text-slate-900">
                {{ unit.name }}
            </h1>

            <p class="mt-2 text-slate-500">
                Welcome to your clinic management dashboard.
            </p>
        </div>

        <!-- Clinic Information -->
        <section class="grid gap-5 md:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <p class="text-sm text-slate-500">Clinic ID</p>
                <h2 class="mt-2 text-3xl font-bold text-teal-700">
                    {{ unit.id }}
                </h2>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <p class="text-sm text-slate-500">Clinic Status</p>
                <h2 class="mt-2 text-xl font-bold capitalize text-green-700">
                    {{ unit.status }}
                </h2>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <p class="text-sm text-slate-500">Parent Network</p>
                <h2 class="mt-2 text-xl font-bold text-slate-900">
                    {{ network?.name ?? 'Independent Clinic' }}
                </h2>
            </div>
        </section>

        <!-- Patient Statistics -->
        <section v-if="canViewPatients" class="mt-8">
            <div class="mb-4">
                <h2 class="text-xl font-bold text-slate-900">
                    Patient Overview
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    A summary of patients connected to your clinic.
                </p>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">
                        Active Patients
                    </p>

                    <h3 class="mt-2 text-3xl font-bold text-teal-700">
                        {{ patientStats.active }}
                    </h3>

                    <p class="mt-2 text-xs text-slate-500">
                        Patients currently active in this clinic.
                    </p>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">
                        New This Month
                    </p>

                    <h3 class="mt-2 text-3xl font-bold text-indigo-700">
                        {{ patientStats.new_this_month }}
                    </h3>

                    <p class="mt-2 text-xs text-slate-500">
                        Patients added to this clinic this month.
                    </p>
                </div>
            </div>
        </section>

        <!-- Clinic Management -->
        <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900">
                Clinic Management
            </h2>

            <p class="mt-2 text-sm text-slate-500">
                Access the available tools for your clinic.
            </p>

            <div class="mt-5 flex flex-wrap gap-3">
                <Link
                    :href="`/clinic/${unit.id}/patients`"
                    class="rounded-lg bg-teal-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-teal-700"
                >
                    Open Patient Management
                </Link>
            </div>
        </section>

        <!-- Workspace Information -->
        <section class="mt-8 rounded-2xl border border-teal-200 bg-teal-50 p-6">
            <h2 class="font-bold text-teal-900">
                Active Clinic Workspace
            </h2>

            <p class="mt-2 text-sm text-teal-800">
                Your account is connected to {{ unit.name }}.
                Clinic data access is controlled by your assigned permissions.
            </p>
        </section>
    </div>
</template>
