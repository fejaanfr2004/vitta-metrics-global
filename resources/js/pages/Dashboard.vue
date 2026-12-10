<script setup>
import { Head, Link } from '@inertiajs/vue3';

const metrics = [
    {
        title: 'Total Patients',
        description: 'Registered patient records',
    },
    {
        title: 'Appointments Today',
        description: 'Scheduled clinic appointments',
    },
    {
        title: 'Monthly Revenue',
        description: 'Recorded financial collections',
    },
    {
        title: 'Active Units',
        description: 'Configured clinic locations',
    },
];
</script>

<template>
    <Head title="Dashboard | Vitta Metrics Global" />

    <div class="min-h-screen bg-slate-50">
        <!-- Top navigation -->
        <header class="bg-slate-950 text-white shadow-lg">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-teal-400 text-xl font-bold text-slate-950">
                        V
                    </div>

                    <div>
                        <h1 class="text-lg font-bold tracking-wide">
                            VITTA METRICS
                        </h1>
                        <p class="text-xs tracking-widest text-slate-400">
                            GLOBAL HEALTHCARE INTELLIGENCE
                        </p>
                    </div>
                </div>

                <Link
                    href="/logout"
                    method="post"
                    as="button"
                    class="rounded-lg border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 transition hover:bg-slate-800"
                >
                    Sign out
                </Link>
            </div>
        </header>

        <!-- Dashboard content -->
        <main class="mx-auto max-w-7xl px-6 py-10">
            <div class="mb-9">
                <p class="mb-2 text-sm font-semibold uppercase tracking-widest text-teal-700">
                    Workspace overview
                </p>

                <h2 class="text-3xl font-bold text-slate-900">
                    Dashboard
                </h2>

                <p class="mt-3 text-slate-500">
                    Your healthcare operations and business intelligence workspace.
                </p>
            </div>

            <!-- Summary cards -->
            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                <div
                    v-for="metric in metrics"
                    :key="metric.title"
                    class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
                >
                    <p class="text-sm font-semibold text-slate-600">
                        {{ metric.title }}
                    </p>

                    <p class="mt-5 text-3xl font-bold text-slate-900">
                        —
                    </p>

                    <p class="mt-2 text-xs text-slate-400">
                        {{ metric.description }}
                    </p>
                </div>
            </div>

            <!-- Getting started section -->
            <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-teal-50 text-2xl text-teal-700">
                    ✦
                </div>

                <h3 class="mt-5 text-xl font-bold text-slate-900">
                    Welcome to Vitta Metrics Global
                </h3>

                <p class="mt-3 max-w-2xl leading-7 text-slate-500">
                    Your workspace is ready. Clinic networks, units, users,
                    patients and operational reporting will be configured as
                    we build the platform.
                </p>

                <p class="mt-4 text-sm font-medium text-teal-700">
                    Dashboard metrics will appear once operational data is available.
                </p>
            </section>

            <footer class="mt-10 text-center text-xs text-slate-400">
                © 2026 Vitta Metrics Global. All rights reserved.
            </footer>
        </main>
    </div>
</template>
