<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';

// Receive the existing network from Laravel.
const props = defineProps({
    network: {
        type: Object,
        required: true,
    },
});

// Populate the form with existing information.
const form = useForm({
    name: props.network.name,
    status: props.network.status,
});

// Submit updated information to Laravel.
const submit = () => {
    form.put(`/networks/${props.network.id}`);
};
</script>

<template>
    <Head :title="'Edit ' + network.name" />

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

        <main class="mx-auto max-w-3xl px-6 py-12">

            <Link
                :href="`/networks/${network.id}`"
                class="text-sm font-semibold text-teal-700"
            >
                ← Back to Network Details
            </Link>

            <div class="mt-7 mb-8">

                <p class="text-sm font-semibold uppercase tracking-widest text-teal-600">
                    Network Management
                </p>

                <h2 class="mt-2 text-3xl font-bold text-slate-900">
                    Edit Healthcare Network
                </h2>

                <p class="mt-2 text-slate-500">
                    Update your healthcare organization information.
                </p>

            </div>

            <!-- Edit Form -->
            <section class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">

                <form @submit.prevent="submit">

                    <!-- Network Name -->
                    <div>
                        <label
                            for="name"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Network Name
                        </label>

                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            maxlength="150"
                            required
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-teal-600 focus:ring-2 focus:ring-teal-100"
                        />

                        <p
                            v-if="form.errors.name"
                            class="mt-2 text-sm text-red-600"
                        >
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <!-- Network Status -->
                    <div class="mt-6">

                        <label
                            for="status"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Network Status
                        </label>

                        <select
                            id="status"
                            v-model="form.status"
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-teal-600 focus:ring-2 focus:ring-teal-100"
                        >
                            <option value="active">Active</option>
                            <option value="suspended">Suspended</option>
                        </select>

                        <p
                            v-if="form.errors.status"
                            class="mt-2 text-sm text-red-600"
                        >
                            {{ form.errors.status }}
                        </p>

                    </div>

                    <!-- Buttons -->
                    <div class="mt-8 flex justify-end gap-3">

                        <Link
                            :href="`/networks/${network.id}`"
                            class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            Cancel
                        </Link>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-xl bg-teal-700 px-6 py-3 text-sm font-semibold text-white hover:bg-teal-800 disabled:opacity-50"
                        >
                            {{ form.processing ? 'Saving...' : 'Save Changes' }}
                        </button>

                    </div>

                </form>

            </section>

        </main>

    </div>
</template>
