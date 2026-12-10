<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';

// Receive network and clinic information from Laravel.
const props = defineProps({
    network: {
        type: Object,
        required: true,
    },

    unit: {
        type: Object,
        required: true,
    },
});

// Populate the form with existing clinic information.
const form = useForm({
    name: props.unit.name,
    status: props.unit.status,
});

// Submit updated clinic information to Laravel.
const submit = () => {
    form.put(`/networks/${props.network.id}/units/${props.unit.id}`);
};
</script>

<template>
    <Head :title="'Edit ' + unit.name + ' | Clinic Management'" />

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

        <main class="mx-auto max-w-3xl px-6 py-12">

            <!-- Back Navigation -->
            <Link
                :href="`/networks/${network.id}/units/${unit.id}`"
                class="text-sm font-semibold text-teal-700 hover:text-teal-900"
            >
                ← Back to Clinic Details
            </Link>

            <!-- Page Heading -->
            <div class="mb-8 mt-7">

                <p class="text-sm font-semibold uppercase tracking-widest text-teal-600">
                    Clinic Management
                </p>

                <h2 class="mt-2 text-3xl font-bold text-slate-900">
                    Edit Healthcare Clinic
                </h2>

                <p class="mt-2 text-slate-500">
                    Update your clinic information.
                </p>

            </div>

            <!-- Parent Network Information -->
            <div class="mb-6 rounded-xl border border-teal-200 bg-teal-50 p-5">

                <p class="text-xs font-semibold uppercase tracking-wider text-teal-700">
                    Parent Healthcare Network
                </p>

                <h3 class="mt-2 text-lg font-bold text-slate-900">
                    {{ network.name }}
                </h3>

                <p class="mt-1 text-sm text-slate-600">
                    Network ID: {{ network.id }}
                </p>

                <p class="mt-1 text-sm text-slate-600">
                    Clinic ID: {{ unit.id }}
                </p>

            </div>

            <!-- Edit Form -->
            <section class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">

                <form @submit.prevent="submit">

                    <!-- Clinic Name -->
                    <div>

                        <label
                            for="name"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Clinic Name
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

                        <p class="mt-2 text-xs text-slate-400">
                            Maximum 150 characters.
                        </p>

                    </div>

                    <!-- Clinic Status -->
                    <div class="mt-6">

                        <label
                            for="status"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Clinic Status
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

                    <!-- Form Actions -->
                    <div class="mt-8 flex justify-end gap-3">

                        <Link
                            :href="`/networks/${network.id}/units/${unit.id}`"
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
