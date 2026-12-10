<script setup>
import { Head, Link } from '@inertiajs/vue3';

// Receive network and clinic information from Laravel.
defineProps({
    network: {
        type: Object,
        required: true,
    },

    unit: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <Head :title="unit.name + ' | Clinic Details'" />

    <div class="min-h-screen bg-slate-50">

        <!-- Header -->
        <header class="bg-slate-950 text-white shadow-lg">
            <div class="mx-auto max-w-7xl px-6 py-5">

                <p class="text-xs font-semibold tracking-widest text-teal-400">
                    VITTA METRICS GLOBAL
                </p>

                <h1 class="mt-1 text-xl font-bold">
                    Clinic Management
                </h1>

            </div>
        </header>

        <main class="mx-auto max-w-7xl px-6 py-10">

            <!-- Back Navigation -->
            <Link
                :href="`/networks/${network.id}`"
                class="text-sm font-semibold text-teal-700 hover:text-teal-900"
            >
                ← Back to {{ network.name }}
            </Link>

            <!-- Clinic Heading -->
            <div class="mt-7 flex flex-wrap items-center justify-between gap-4">

                <div>
                    <p class="text-sm font-semibold uppercase tracking-widest text-teal-600">
                        Clinic Details
                    </p>

                    <h2 class="mt-2 text-3xl font-bold text-slate-900">
                        {{ unit.name }}
                    </h2>

                    <p class="mt-2 text-sm text-slate-500">
                        Clinic ID: {{ unit.id }}
                    </p>
                </div>

              <div class="flex flex-wrap items-center gap-3">

    <!-- Edit Clinic Button -->
    <Link
        :href="`/networks/${network.id}/units/${unit.id}/edit`"
        class="rounded-xl bg-teal-700 px-5 py-3 text-sm font-semibold text-white hover:bg-teal-800"
    >
        Edit Clinic
    </Link>

    <!-- Clinic Status -->
    <span
        class="rounded-full px-4 py-2 text-sm font-semibold"
        :class="unit.status === 'active'
            ? 'bg-green-100 text-green-700'
            : 'bg-red-100 text-red-700'"
    >
        {{ unit.status }}
    </span>

</div>
            </div>

            <!-- Clinic Information -->
            <section class="mt-8 grid gap-5 md:grid-cols-3">

                <!-- Clinic Name -->
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">

                    <p class="text-sm text-slate-500">
                        Clinic Name
                    </p>

                    <h3 class="mt-2 text-lg font-bold text-slate-900">
                        {{ unit.name }}
                    </h3>

                </div>

                <!-- Clinic Slug -->
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">

                    <p class="text-sm text-slate-500">
                        Clinic Slug
                    </p>

                    <h3 class="mt-2 break-all text-lg font-bold text-slate-900">
                        {{ unit.slug }}
                    </h3>

                </div>

                <!-- Clinic ID -->
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">

                    <p class="text-sm text-slate-500">
                        Clinic ID
                    </p>

                    <h3 class="mt-2 text-3xl font-bold text-teal-700">
                        {{ unit.id }}
                    </h3>

                </div>

            </section>

            <!-- Parent Network Information -->
            <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">

                <h3 class="text-lg font-bold text-slate-900">
                    Parent Healthcare Network
                </h3>

                <p class="mt-3 text-sm text-slate-500">
                    This clinic belongs to the following healthcare network.
                </p>

                <div class="mt-5 rounded-xl bg-teal-50 p-5">

                    <p class="text-lg font-bold text-slate-900">
                        {{ network.name }}
                    </p>

                    <p class="mt-1 text-sm text-slate-600">
                        Network ID: {{ network.id }}
                    </p>

                    <Link
                        :href="`/networks/${network.id}`"
                        class="mt-4 inline-block text-sm font-semibold text-teal-700 hover:text-teal-900"
                    >
                        View Network Details →
                    </Link>

                </div>

            </section>

            <!-- Clinic Status -->
            <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">

                <h3 class="text-lg font-bold text-slate-900">
                    Clinic Status
                </h3>

                <div class="mt-4 flex items-center gap-3">

                    <span
                        class="h-3 w-3 rounded-full"
                        :class="unit.status === 'active'
                            ? 'bg-green-500'
                            : 'bg-red-500'"
                    ></span>

                    <p class="text-sm font-medium text-slate-700">
                        This clinic is currently {{ unit.status }}.
                    </p>

                </div>

            </section>

        </main>

    </div>
</template>
