<script setup>
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    network: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <Head :title="network.name + ' | Network Details'" />

    <div class="min-h-screen bg-slate-50">

        <!-- Header -->
        <header class="bg-slate-950 text-white shadow-lg">
            <div class="mx-auto max-w-7xl px-6 py-5">

                <p class="text-xs font-semibold tracking-widest text-teal-400">
                    VITTA METRICS GLOBAL
                </p>

                <h1 class="mt-1 text-xl font-bold">
                    Network Management
                </h1>

            </div>
        </header>

        <main class="mx-auto max-w-7xl px-6 py-10">

            <!-- Back Navigation -->
            <Link
                href="/networks"
                class="text-sm font-semibold text-teal-700 hover:text-teal-900"
            >
                ← Back to Networks
            </Link>

            <!-- Network Heading -->
            <div class="mt-7 flex flex-wrap items-center justify-between gap-4">

                <div>
                    <p class="text-sm font-semibold uppercase tracking-widest text-teal-600">
                        Network Details
                    </p>

                    <h2 class="mt-2 text-3xl font-bold text-slate-900">
                        {{ network.name }}
                    </h2>

                    <p class="mt-2 text-sm text-slate-500">
                        Network ID: {{ network.id }}
                    </p>
                </div>
<div class="flex flex-wrap items-center gap-3">

    <!-- Add Clinic Button -->
    <Link
        :href="'/networks/' + network.id + '/units/create'"
        class="rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white hover:bg-indigo-700"
    >
        + Add Clinic
    </Link>

    <!-- Edit Network Button -->
    <Link
        :href="'/networks/' + network.id + '/edit'"
        class="rounded-xl bg-teal-700 px-5 py-3 text-sm font-semibold text-white hover:bg-teal-800"
    >
        Edit Network
    </Link>

    <!-- Network Status -->
    <span
        class="rounded-full px-4 py-2 text-sm font-semibold"
        :class="network.status === 'active'
            ? 'bg-green-100 text-green-700'
            : 'bg-slate-200 text-slate-700'"
    >
        {{ network.status }}
    </span>

</div>
            </div>

            <!-- Network Information -->
            <section class="mt-8 grid gap-5 md:grid-cols-3">

                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <p class="text-sm text-slate-500">
                        Network Name
                    </p>

                    <h3 class="mt-2 text-lg font-bold text-slate-900">
                        {{ network.name }}
                    </h3>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <p class="text-sm text-slate-500">
                        Network Slug
                    </p>

                    <h3 class="mt-2 break-all text-lg font-bold text-slate-900">
                        {{ network.slug }}
                    </h3>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <p class="text-sm text-slate-500">
                        Total Clinics
                    </p>

                    <h3 class="mt-2 text-3xl font-bold text-teal-700">
                        {{ network.units.length }}
                    </h3>
                </div>

            </section>

            <!-- Clinic Directory -->
            <section class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-200 px-6 py-5">
                    <h3 class="text-lg font-bold text-slate-900">
                        Associated Clinics
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Clinics registered under this healthcare network.
                    </p>
                </div>

                <!-- Empty State -->
                <div
                    v-if="network.units.length === 0"
                    class="px-6 py-16 text-center"
                >
                    <h4 class="text-lg font-bold text-slate-900">
                        No clinics registered yet
                    </h4>

                    <p class="mt-2 text-sm text-slate-500">
                        Clinics associated with this network will appear here.
                    </p>
                </div>

                <!-- Clinic Table -->
                <div v-else class="overflow-x-auto">

                    <table class="w-full text-left">

                        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-4">Clinic Name</th>
                                <th class="px-6 py-4">Slug</th>
                                <th class="px-6 py-4">Clinic ID</th>
                                <th class="px-6 py-4">Status</th>
				<th class="px-6 py-4">Actions</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">

                            <tr
                                v-for="unit in network.units"
                                :key="unit.id"
                            >
                                <td class="px-6 py-4 font-semibold text-slate-900">
                                    {{ unit.name }}
                                </td>

                                <td class="px-6 py-4 text-sm text-slate-500">
                                    {{ unit.slug }}
                                </td>

                                <td class="px-6 py-4 text-sm text-slate-500">
                                    {{ unit.id }}
                                </td>

                                <td class="px-6 py-4">
                                    <span class="rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700">
                                        {{ unit.status }}
                                    </span>
                                </td>
				<td class="px-6 py-4">
    <Link
        :href="`/networks/${network.id}/units/${unit.id}`"
        class="rounded-lg bg-teal-50 px-4 py-2 text-sm font-semibold text-teal-700 hover:bg-teal-100"
    >
        View
    </Link>
</td>
                            </tr>

                        </tbody>

                    </table>

                </div>

            </section>

        </main>

    </div>
</template>
