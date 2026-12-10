<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';

// Receive the selected healthcare network from Laravel.
const props = defineProps({
    network: {
        type: Object,
        required: true,
    },
});

// Create the clinic registration form.
const form = useForm({
    name: '',
});

// Submit the clinic information to Laravel.
const submit = () => {
    form.post(`/networks/${props.network.id}/units`);
};
</script>

<template>
    <Head title="Register Clinic | Vitta Metrics Global" />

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
                :href="`/networks/${network.id}`"
                class="text-sm font-semibold text-teal-700 hover:text-teal-900"
            >
                ← Back to Network
            </Link>

            <!-- Page Heading -->
            <div class="mb-8 mt-7">

                <p class="text-sm font-semibold uppercase tracking-widest text-teal-600">
                    Clinic Management
                </p>

                <h2 class="mt-2 text-3xl font-bold text-slate-900">
                    Register New Clinic
                </h2>

                <p class="mt-2 text-slate-500">
                    Add a clinic to your healthcare network.
                </p>

            </div>

            <!-- Registration Form -->
            <section class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">

                <form @submit.prevent="submit">

                    <!-- Parent Network -->
                    <div class="mb-6">

                        <label class="mb-2 block text-sm font-semibold text-slate-700">
                            Parent Healthcare Network
                        </label>

                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">

                            <p class="font-semibold text-slate-900">
                                {{ network.name }}
                            </p>

                            <p class="mt-1 text-xs text-slate-500">
                                Network ID: {{ network.id }}
                            </p>

                        </div>

                        <p class="mt-2 text-xs text-slate-400">
                            This clinic will automatically belong to this network.
                        </p>

                    </div>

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
                            placeholder="Example: Jaipur Clinic"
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

                    <!-- Actions -->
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
                            {{ form.processing ? 'Registering...' : 'Register Clinic' }}
                        </button>

                    </div>

                </form>

            </section>

        </main>

    </div>
</template>
