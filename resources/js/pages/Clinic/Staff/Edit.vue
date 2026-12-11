<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../../layouts/AuthenticatedLayout.vue';

defineOptions({
    layout: AuthenticatedLayout,
});

const props = defineProps({
    unit: Object,
    staff: Object,
    roles: Array,
});

const form = useForm({
    role: props.staff.role,
});

function submit() {
    form.put(`/clinic/${props.unit.id}/staff/${props.staff.id}`);
}
</script>

<template>
    <Head title="Change Staff Role" />

    <div class="min-h-screen bg-[#0d0d0d] p-6 text-white md:p-8">
        <div class="mb-8">
            <p class="mb-2 text-sm font-semibold uppercase tracking-widest text-teal-400">
                {{ unit.name }}
            </p>

            <h1 class="text-3xl font-bold">Change Staff Role</h1>

            <p class="mt-2 text-sm text-gray-400">
                Update the clinic-specific role assigned to this staff member.
            </p>
        </div>

        <form
            @submit.prevent="submit"
            class="max-w-2xl rounded-xl border border-[#292929] bg-[#171717] p-6 md:p-8"
        >
            <div class="mb-6 border-b border-[#292929] pb-5">
                <p class="text-sm text-gray-400">Staff Member</p>
                <h2 class="mt-2 text-xl font-bold">{{ staff.name }}</h2>
                <p class="mt-1 text-sm text-gray-400">{{ staff.email }}</p>
                <p class="mt-1 text-xs text-gray-500">
                    Staff ID: #{{ staff.id }}
                </p>
            </div>

            <div>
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

            <div class="mt-6 rounded-lg border border-amber-700/40 bg-amber-950/20 p-4">
                <p class="font-semibold text-amber-300">Role Access</p>
                <p class="mt-1 text-sm text-amber-200/80">
                    Changing this role changes permissions for this clinic.
                    It does not change the staff member's role in other clinics.
                </p>
            </div>

            <div class="mt-8 flex flex-col-reverse gap-3 border-t border-[#292929] pt-6 sm:flex-row sm:justify-end">
                <Link
                    :href="`/clinic/${unit.id}/staff/${staff.id}`"
                    class="rounded-lg border border-[#444] px-6 py-3 text-center text-gray-300 transition hover:bg-[#252525]"
                >
                    Cancel
                </Link>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded-lg bg-teal-500 px-6 py-3 font-semibold text-slate-950 transition hover:bg-teal-400 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {{ form.processing ? 'Saving...' : 'Save Role' }}
                </button>
            </div>
        </form>
    </div>
</template>
