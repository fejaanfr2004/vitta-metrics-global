<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';

// Create the network registration form.
const form = useForm({
    name: '',
});

// Submit the form to Laravel.
const submit = () => {
    form.post('/networks');
};
</script>

<template>
    <Head title="Create Network | Vitta Metrics Global" />

    <div class="min-h-screen bg-slate-50">

        <!-- Header -->
        <header class="bg-slate-950 text-white">
            <div class="mx-auto max-w-7xl px-6 py-5">
                <p class="text-xs font-semibold tracking-widest text-teal-400">
                    VITTA METRICS GLOBAL
                </p>

                <h1 class="mt-1 text-xl font-bold">
                    Network Management
                </h1>
            </div>
        </header>

        <!-- Main Content -->
        <main class="mx-auto max-w-3xl px-6 py-12">

            <div class="mb-8">
                <Link
                    href="/networks"
                    class="text-sm font-medium text-teal-700 hover:text-teal-900"
                >
                    ← Back to Networks
                </Link>

                <h2 class="mt-6 text-3xl font-bold text-slate-900">
                    Create Healthcare Network
                </h2>

                <p class="mt-2 text-slate-500">
                    Register a new healthcare organization on Vitta Metrics.
                </p>
            </div>

            <!-- Registration Form -->
            <section class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">

                <form @submit.prevent="submit">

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
                            placeholder="Example: ABC Healthcare"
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

                    <div class="mt-8 flex flex-wrap justify-end gap-3">

                        <Link
                            href="/networks"
                            class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            Cancel
                        </Link>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-xl bg-teal-700 px-6 py-3 text-sm font-semibold text-white hover:bg-teal-800 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {{ form.processing ? 'Creating...' : 'Create Network' }}
                        </button>

                    </div>

                </form>

            </section>

        </main>

    </div>
</template>
