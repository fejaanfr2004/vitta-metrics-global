<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

// Receive data from Laravel.
const props = defineProps({
    networks: {
        type: Object,
        required: true,
    },

    filters: {
        type: Object,
        required: true,
    },
});

// Store current search and status selections.
const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');

// Send search and filter values to Laravel.
const applyFilters = () => {
    router.get('/networks', {
        search: search.value,
        status: status.value,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

// Reset all filters.
const clearFilters = () => {
    search.value = '';
    status.value = '';

    applyFilters();
};
</script>

<template>
    <Head title="Network Management | Vitta Metrics Global" />

    <div class="min-h-screen bg-slate-50">

        <!-- Header -->
        <header class="bg-slate-950 text-white shadow-lg">
            <div class="mx-auto max-w-7xl px-6 py-5 flex items-center justify-between">

                <div>
                    <p class="text-xs tracking-widest text-teal-400 font-semibold">
                        VITTA METRICS GLOBAL
                    </p>

                    <h1 class="mt-1 text-xl font-bold">
                        Network Management
                    </h1>
                </div>

                <Link
                    href="/dashboard"
                    class="rounded-lg border border-slate-700 px-4 py-2 text-sm hover:bg-slate-800"
                >
                    Back to Dashboard
                </Link>

            </div>
        </header>

        <!-- Main Content -->
        <main class="mx-auto max-w-7xl px-6 py-10">

            <!-- Page Heading -->
            <div class="mb-8 flex flex-wrap items-center justify-between gap-4">

                <div>
                    <p class="text-sm font-semibold uppercase tracking-widest text-teal-600">
                        Platform Administration
                    </p>

                    <h2 class="mt-2 text-3xl font-bold text-slate-900">
                        Healthcare Networks
                    </h2>

                    <p class="mt-2 text-slate-500">
                        View and manage registered healthcare networks.
                    </p>
                </div>

<div class="flex flex-wrap items-center gap-3">

    <!-- Total Networks -->
    <div class="rounded-xl border border-slate-200 bg-white px-6 py-4 shadow-sm">
        <p class="text-sm text-slate-500">
            Total Networks
        </p>

        <p class="mt-1 text-3xl font-bold text-teal-700">
            {{ networks.total }}
        </p>
    </div>

    <!-- Add Network Button -->
    <Link
        href="/networks/create"
        class="rounded-xl bg-teal-700 px-6 py-4 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800"
    >
        + Add Network
    </Link>

</div>
            </div>
            <!-- Search and Filters -->
            <form
                @submit.prevent="applyFilters"
                class="mb-6 grid gap-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:grid-cols-3"
            >

                <!-- Search by name or slug -->
                <div>
                    <label
                        for="network-search"
                        class="mb-2 block text-sm font-semibold text-slate-700"
                    >
                        Search Networks
                    </label>

                    <input
                        id="network-search"
                        v-model="search"
                        type="search"
                        placeholder="Search by name or slug..."
                        class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-teal-600 focus:ring-2 focus:ring-teal-100"
                    />
                </div>

                <!-- Filter by status -->
                <div>
                    <label
                        for="network-status"
                        class="mb-2 block text-sm font-semibold text-slate-700"
                    >
                        Network Status
                    </label>

                    <select
                        id="network-status"
                        v-model="status"
                        class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-teal-600 focus:ring-2 focus:ring-teal-100"
                    >
                        <option value="">All Statuses</option>
                        <option value="active">Active</option>
                        <option value="suspended">Suspended</option>
                    </select>
                </div>

                <!-- Filter Actions -->
                <div class="flex flex-wrap items-end gap-2">

                    <button
                        type="submit"
                        class="rounded-xl bg-teal-700 px-5 py-3 text-sm font-semibold text-white hover:bg-teal-800"
                    >
                        Apply Filters
                    </button>

                    <button
                        type="button"
                        @click="clearFilters"
                        class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Clear
                    </button>

                </div>

            </form>
            <!-- Networks Table -->
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-200 px-6 py-5">
                    <h3 class="text-lg font-bold text-slate-900">
                        Registered Networks
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Healthcare organizations registered on Vitta Metrics.
                    </p>
                </div>

                <!-- Empty State -->
                <div
                    v-if="networks.data.length === 0"
                    class="px-6 py-16 text-center"
                >
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-teal-50 text-teal-700 text-3xl">
                        +
                    </div>

                    <h4 class="mt-5 text-lg font-bold text-slate-900">
                        No networks registered yet
                    </h4>

                    <p class="mt-2 text-sm text-slate-500">
                        Healthcare networks will appear here after registration.
                    </p>
                </div>

                <!-- Network List -->
                <div v-else class="overflow-x-auto">

                    <table class="w-full text-left">

                        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-4">Network Name</th>
                                <th class="px-6 py-4">Slug</th>
                                <th class="px-6 py-4">Clinics</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4">Created</th>
				<th class="px-6 py-4">Actions</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">

                            <tr
                                v-for="network in networks.data"
                                :key="network.id"
                                class="hover:bg-slate-50 transition"
                            >
                                <td class="px-6 py-4 font-semibold text-slate-900">
                                    {{ network.name }}
                                </td>

                                <td class="px-6 py-4 text-sm text-slate-500">
                                    {{ network.slug }}
                                </td>

                                <td class="px-6 py-4 text-sm font-semibold text-slate-700">
                                    {{ network.units_count }}
                                </td>

                                <td class="px-6 py-4">
                                    <span
                                        class="rounded-full px-3 py-1 text-xs font-semibold"
                                        :class="network.status === 'active'
                                            ? 'bg-green-50 text-green-700'
                                            : 'bg-red-50 text-red-700'"
                                    >
                                        {{ network.status }}
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-sm text-slate-500">
                                    {{ network.created_at }}
                                </td>
				<td class="px-6 py-4">
    <Link
        :href="'/networks/' + network.id"
        class="rounded-lg bg-teal-50 px-4 py-2 text-sm font-semibold text-teal-700 hover:bg-teal-100"
    >
        View
    </Link>
</td>
                            </tr>

                        </tbody>

                    </table>

                </div>

                <!-- Pagination -->
                <div class="flex items-center justify-between border-t border-slate-200 px-6 py-4">

                    <span class="text-sm text-slate-500">
                        Showing {{ networks.from ?? 0 }} to {{ networks.to ?? 0 }}
                        of {{ networks.total }} networks
                    </span>

                    <div class="flex gap-2">
                        <Link
                            v-if="networks.prev_page_url"
                            :href="networks.prev_page_url"
                            class="rounded-lg border border-slate-200 px-4 py-2 text-sm hover:bg-slate-50"
                        >
                            Previous
                        </Link>

                        <Link
                            v-if="networks.next_page_url"
                            :href="networks.next_page_url"
                            class="rounded-lg border border-slate-200 px-4 py-2 text-sm hover:bg-slate-50"
                        >
                            Next
                        </Link>
                    </div>

                </div>

            </section>

            <footer class="mt-10 text-center text-xs text-slate-400">
                © 2026 Vitta Metrics Global. All rights reserved.
            </footer>

        </main>

    </div>
</template>
