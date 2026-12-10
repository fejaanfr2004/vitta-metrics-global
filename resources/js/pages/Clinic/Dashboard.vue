<script setup>
import { Head } from '@inertiajs/vue3';

// Receive authenticated clinic information.
defineProps({
    unit: {
        type: Object,
        required: true,
    },

    network: {
        type: Object,
        default: null,
    },
});
</script>

<template>
    <Head title="Clinic Dashboard | Vitta Metrics Global" />

    <div class="min-h-screen bg-slate-50">

        <!-- Header -->
        <header class="bg-slate-950 text-white shadow-lg">
            <div class="mx-auto max-w-7xl px-6 py-5">

                <p class="text-xs font-semibold tracking-widest text-teal-400">
                    VITTA METRICS GLOBAL
                </p>

                <h1 class="mt-1 text-xl font-bold">
                    Clinic Dashboard
                </h1>

            </div>
        </header>

        <main class="mx-auto max-w-7xl px-6 py-10">

            <!-- Welcome -->
            <div class="mb-8">
                <p class="text-sm font-semibold uppercase tracking-widest text-teal-600">
                    Authorized Clinic Workspace
                </p>

                <h2 class="mt-2 text-3xl font-bold text-slate-900">
                    {{ unit.name }}
                </h2>

                <p class="mt-2 text-slate-500">
                    Welcome to your clinic management dashboard.
                </p>
            </div>

            <!-- Clinic Information -->
            <section class="grid gap-5 md:grid-cols-3">

                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <p class="text-sm text-slate-500">
                        Clinic ID
                    </p>

                    <h3 class="mt-2 text-3xl font-bold text-teal-700">
                        {{ unit.id }}
                    </h3>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <p class="text-sm text-slate-500">
                        Clinic Status
                    </p>

                    <h3 class="mt-2 text-xl font-bold text-green-700">
                        {{ unit.status }}
                    </h3>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <p class="text-sm text-slate-500">
                        Parent Network
                    </p>

                    <h3 class="mt-2 text-xl font-bold text-slate-900">
                        {{ network?.name ?? 'Independent Clinic' }}
                    </h3>
                </div>

            </section>

            <!-- Tenant Information -->
            <section class="mt-8 rounded-2xl border border-teal-200 bg-white p-6 shadow-sm">

                <h3 class="text-lg font-bold text-slate-900">
                    Tenant Information
                </h3>

                <p class="mt-3 text-sm text-slate-500">
                    Your authenticated workspace is connected to this clinic.
                </p>

                <div class="mt-5 rounded-xl bg-teal-50 p-5">
                    <p class="font-semibold text-teal-800">
                        Active Tenant ID: {{ unit.id }}
                    </p>

                    <p class="mt-2 text-sm text-slate-600">
                        Clinic: {{ unit.name }}
                    </p>
                </div>

            </section>

        </main>

    </div>
</template>
