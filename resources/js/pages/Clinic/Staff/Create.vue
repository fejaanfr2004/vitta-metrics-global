<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../../layouts/AuthenticatedLayout.vue';

defineOptions({
    layout: AuthenticatedLayout,
});

const props = defineProps({
    unit: Object,
    roles: Array,
});

const form = useForm({
    name: '',
    email: '',
    role: props.roles[0] ?? '',
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post(`/clinic/${props.unit.id}/staff`);
}
</script>

<template>
    <Head title="Register Clinic Staff" />

    <div class="min-h-screen bg-[#0d0d0d] p-6 text-white md:p-8">
        <div class="mb-8">
            <p class="mb-2 text-sm font-semibold uppercase tracking-widest text-teal-400">
                {{ unit.name }}
            </p>

            <h1 class="text-3xl font-bold">Register New Staff</h1>

            <p class="mt-2 text-sm text-gray-400">
                Create a staff account and assign it to this clinic.
            </p>
        </div>

        <form
            @submit.prevent="submit"
            class="max-w-3xl rounded-xl border border-[#292929] bg-[#171717] p-6 md:p-8"
        >
            <div class="mb-6 border-b border-[#292929] pb-5">
                <h2 class="text-lg font-semibold text-teal-400">
                    Staff Account Information
                </h2>
                <p class="mt-2 text-sm text-gray-400">
                    The new account will receive access to {{ unit.name }}
                    according to its assigned role.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label class="mb-2 block text-sm font-medium text-gray-300">
                        Full Name *
                    </label>

                    <input
                        v-model="form.name"
                        type="text"
                        maxlength="150"
                        required
                        autocomplete="name"
                        placeholder="Enter staff member's full name"
                        class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
                    />

                    <p v-if="form.errors.name" class="mt-2 text-sm text-red-400">
                        {{ form.errors.name }}
                    </p>
                </div>

                <div class="md:col-span-2">
                    <label class="mb-2 block text-sm font-medium text-gray-300">
                        Email Address *
                    </label>

                    <input
                        v-model="form.email"
                        type="email"
                        maxlength="190"
                        required
                        autocomplete="email"
                        placeholder="staff@example.com"
                        class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
                    />

                    <p v-if="form.errors.email" class="mt-2 text-sm text-red-400">
                        {{ form.errors.email }}
                    </p>
                </div>

                <div class="md:col-span-2">
                    <label class="mb-2 block text-sm font-medium text-gray-300">
                        Clinic Role *
                    </label>

                    <select
                        v-model="form.role"
                        required
                        class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
                    >
                        <option v-for="role in roles" :key="role" :value="role">
                            {{ role }}
                        </option>
                    </select>

                    <p v-if="form.errors.role" class="mt-2 text-sm text-red-400">
                        {{ form.errors.role }}
                    </p>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-300">
                        Temporary Password *
                    </label>

                    <input
                        v-model="form.password"
                        type="password"
                        minlength="8"
                        required
                        autocomplete="new-password"
                        placeholder="Minimum 8 characters"
                        class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
                    />

                    <p v-if="form.errors.password" class="mt-2 text-sm text-red-400">
                        {{ form.errors.password }}
                    </p>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-300">
                        Confirm Password *
                    </label>

                    <input
                        v-model="form.password_confirmation"
                        type="password"
                        minlength="8"
                        required
                        autocomplete="new-password"
                        placeholder="Enter password again"
                        class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
                    />
                </div>
            </div>

            <div class="mt-8 rounded-lg border border-amber-700/40 bg-amber-950/20 p-4">
                <p class="font-semibold text-amber-300">
                    Account Security
                </p>
                <p class="mt-1 text-sm text-amber-200/80">
                    Give the temporary password to the staff member securely.
                    Do not send or store passwords in public messages or source control.
                    Email invitations are not enabled yet.
                </p>
            </div>

            <div class="mt-8 flex flex-col-reverse gap-3 border-t border-[#292929] pt-6 sm:flex-row sm:justify-end">
                <Link
                    :href="`/clinic/${unit.id}/staff`"
                    class="rounded-lg border border-[#444] px-6 py-3 text-center font-medium text-gray-300 transition hover:bg-[#252525]"
                >
                    Cancel
                </Link>

                <button
                    type="submit"
                    :disabled="form.processing || roles.length === 0"
                    class="rounded-lg bg-teal-500 px-6 py-3 font-semibold text-slate-950 transition hover:bg-teal-400 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {{ form.processing ? 'Creating Account...' : 'Register Staff' }}
                </button>
            </div>
        </form>
    </div>
</template>
