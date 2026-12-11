<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../../layouts/AuthenticatedLayout.vue';

defineOptions({
    layout: AuthenticatedLayout,
});

const props = defineProps({
    unit: Object,
    staff: Object,
    canEditRole: Boolean,
    isCurrentUser: Boolean,
});

function changeStatus() {
    const newStatus = props.staff.status === 'active' ? 'inactive' : 'active';

    router.patch(
        `/clinic/${props.unit.id}/staff/${props.staff.id}/status`,
        { status: newStatus },
        { preserveScroll: true }
    );
}

function formatDate(value) {
    if (!value) return 'Not provided';

    return new Date(value.replace(' ', 'T')).toLocaleString();
}
</script>

<template>
    <Head title="Staff Profile" />

    <div class="min-h-screen bg-[#0d0d0d] p-6 text-white md:p-8">
        <div class="mb-8 flex flex-col justify-between gap-4 md:flex-row md:items-center">
            <div>
                <p class="mb-2 text-sm font-semibold uppercase tracking-widest text-teal-400">
                    {{ unit.name }}
                </p>

                <h1 class="text-3xl font-bold">Staff Profile</h1>

                <p class="mt-2 text-sm text-gray-400">
                    View clinic staff information and membership.
                </p>
            </div>

            <div class="flex flex-wrap gap-3">
                <Link
                    :href="`/clinic/${unit.id}/staff`"
                    class="rounded-lg border border-[#444] px-5 py-3 text-center text-gray-300 transition hover:bg-[#252525]"
                >
                    Back to Staff
                </Link>

                <Link
                    v-if="canEditRole"
                    :href="`/clinic/${unit.id}/staff/${staff.id}/edit`"
                    class="rounded-lg bg-teal-500 px-5 py-3 text-center font-semibold text-slate-950 transition hover:bg-teal-400"
                >
                    Change Role
                </Link>
            </div>
        </div>

        <section class="max-w-3xl overflow-hidden rounded-xl border border-[#292929] bg-[#171717]">
            <div class="border-b border-[#292929] p-6 md:p-8">
                <div class="flex flex-wrap items-center gap-4">
                    <div class="flex h-16 w-16 items-center justify-center rounded-full bg-teal-500/15 text-2xl font-bold text-teal-400">
                        {{ staff.name?.charAt(0)?.toUpperCase() }}
                    </div>

                    <div>
                        <h2 class="text-2xl font-bold">{{ staff.name }}</h2>
                        <p class="mt-1 text-sm text-gray-400">
                            {{ staff.email }}
                        </p>
                        <p class="mt-1 text-xs text-gray-500">
                            Staff ID: #{{ staff.id }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="space-y-6 p-6 md:p-8">
                <div class="grid gap-6 sm:grid-cols-2">
                    <div>
                        <p class="text-sm text-gray-500">Assigned Clinic</p>
                        <p class="mt-2 font-semibold">{{ unit.name }}</p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Clinic Role</p>
                        <p class="mt-2 font-semibold">{{ staff.role }}</p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Membership Status</p>
                        <span
                            class="mt-2 inline-flex rounded-full px-3 py-1 text-xs font-semibold"
                            :class="staff.status === 'active'
                                ? 'bg-green-900/40 text-green-400'
                                : 'bg-red-900/40 text-red-400'"
                        >
                            {{ staff.status }}
                        </span>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Joined Clinic</p>
                        <p class="mt-2 font-semibold">
                            {{ formatDate(staff.joined_at) }}
                        </p>
                    </div>
                </div>

                <div
                    v-if="canEditRole && !isCurrentUser"
                    class="border-t border-[#292929] pt-6"
                >
                    <h3 class="font-semibold">Clinic Access Management</h3>

                    <p class="mt-2 text-sm text-gray-400">
                        Deactivating membership prevents this staff member from
                        accessing this clinic. It does not delete their account
                        or memberships in other clinics.
                    </p>

                    <button
                        type="button"
                        @click="changeStatus"
                        class="mt-4 rounded-lg border px-5 py-3 text-sm font-semibold transition"
                        :class="staff.status === 'active'
                            ? 'border-red-700 text-red-400 hover:bg-red-950/30'
                            : 'border-green-700 text-green-400 hover:bg-green-950/30'"
                    >
                        {{ staff.status === 'active'
                            ? 'Deactivate Clinic Access'
                            : 'Activate Clinic Access' }}
                    </button>
                </div>

                <div
                    v-if="isCurrentUser"
                    class="border-t border-[#292929] pt-5 text-sm text-gray-400"
                >
                    This is your own staff account. You cannot change your
                    clinic membership status here.
                </div>
            </div>
        </section>
    </div>
</template>
