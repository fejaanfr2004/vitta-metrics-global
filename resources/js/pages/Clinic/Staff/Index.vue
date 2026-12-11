<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import AuthenticatedLayout from '../../../layouts/AuthenticatedLayout.vue';

defineOptions({
    layout: AuthenticatedLayout,
});

const props = defineProps({
    unit: Object,
    staff: Object,
    roles: Array,
    filters: Object,
});

const search = ref(props.filters.search ?? '');
const roleFilter = ref(props.filters.role ?? '');
const statusFilter = ref(props.filters.status ?? '');

watch(
    [search, roleFilter, statusFilter],
    (_, __, onCleanup) => {
        const timeout = setTimeout(() => {
            router.get(
                `/clinic/${props.unit.id}/staff`,
                {
                    search: search.value || undefined,
                    role: roleFilter.value || undefined,
                    status: statusFilter.value || undefined,
                },
                {
                    preserveState: true,
                    replace: true,
                }
            );
        }, 300);

        onCleanup(() => clearTimeout(timeout));
    }
);

function formatDate(value) {
    if (!value) return 'Not provided';

    return new Date(value.replace(' ', 'T')).toLocaleDateString();
}
</script>

<template>
    <Head title="Clinic Staff Management" />

    <div class="min-h-screen bg-[#0d0d0d] p-6 text-white md:p-8">
        <div class="mb-8 flex flex-col justify-between gap-4 md:flex-row md:items-center">
            <div>
                <p class="mb-2 text-sm font-semibold uppercase tracking-widest text-teal-400">
                    {{ unit.name }}
                </p>

                <h1 class="text-3xl font-bold">Staff Management</h1>

                <p class="mt-2 text-sm text-gray-400">
                    Manage doctors and receptionists assigned to this clinic.
                </p>
            </div>

            <Link
                :href="`/clinic/${unit.id}/staff/create`"
                class="rounded-lg bg-teal-500 px-5 py-3 text-center font-semibold text-slate-950 transition hover:bg-teal-400"
            >
                + Register Staff
            </Link>
        </div>

        <section class="mb-6 grid gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-[#292929] bg-[#171717] p-5">
                <p class="text-sm text-gray-400">Total Staff</p>
                <p class="mt-2 text-3xl font-bold text-teal-400">
                    {{ staff.total }}
                </p>
            </div>

            <div class="rounded-xl border border-[#292929] bg-[#171717] p-5">
                <p class="text-sm text-gray-400">Current Page</p>
                <p class="mt-2 text-3xl font-bold">
                    {{ staff.data.length }}
                </p>
            </div>

            <div class="rounded-xl border border-[#292929] bg-[#171717] p-5">
                <p class="text-sm text-gray-400">Clinic</p>
                <p class="mt-2 truncate text-lg font-bold">
                    {{ unit.name }}
                </p>
            </div>
        </section>

        <section class="mb-6 rounded-xl border border-[#292929] bg-[#171717] p-5">
            <h2 class="mb-4 font-semibold">Search and Filter Staff</h2>

            <div class="grid gap-4 md:grid-cols-3">
                <input
                    v-model="search"
                    type="search"
                    placeholder="Search by name or email..."
                    class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
                />

                <select
                    v-model="roleFilter"
                    class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
                >
                    <option value="">All roles</option>
                    <option v-for="role in roles" :key="role" :value="role">
                        {{ role }}
                    </option>
                </select>

                <select
                    v-model="statusFilter"
                    class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
                >
                    <option value="">All statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-[#292929] bg-[#171717]">
            <div class="border-b border-[#292929] p-5">
                <h2 class="text-lg font-semibold">Clinic Staff</h2>
                <p class="mt-1 text-sm text-gray-400">
                    Staff membership and role assignments for this clinic.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[#202020] text-gray-400">
                        <tr>
                            <th class="px-5 py-4">Staff Member</th>
                            <th class="px-5 py-4">Role</th>
                            <th class="px-5 py-4">Status</th>
                            <th class="px-5 py-4">Joined</th>
                            <th class="px-5 py-4 text-right">Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="member in staff.data"
                            :key="member.id"
                            class="border-t border-[#292929] transition hover:bg-[#202020]"
                        >
                            <td class="px-5 py-4">
                                <p class="font-semibold text-white">
                                    {{ member.name }}
                                </p>
                                <p class="mt-1 text-xs text-gray-400">
                                    {{ member.email }}
                                </p>
                            </td>

                            <td class="px-5 py-4 text-gray-300">
                                {{ member.role }}
                            </td>

                            <td class="px-5 py-4">
                                <span
                                    class="rounded-full px-3 py-1 text-xs font-semibold"
                                    :class="member.status === 'active'
                                        ? 'bg-green-900/40 text-green-400'
                                        : 'bg-red-900/40 text-red-400'"
                                >
                                    {{ member.status }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-gray-400">
                                {{ formatDate(member.joined_at) }}
                            </td>

                            <td class="px-5 py-4 text-right">
                                <Link
                                    :href="`/clinic/${unit.id}/staff/${member.id}`"
                                    class="font-semibold text-teal-400 hover:text-teal-300"
                                >
                                    View Profile →
                                </Link>
                            </td>
                        </tr>

                        <tr v-if="staff.data.length === 0">
                            <td colspan="5" class="px-5 py-12 text-center text-gray-400">
                                No staff members found.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="staff.links.length > 3"
                class="flex flex-wrap items-center justify-between gap-3 border-t border-[#292929] p-5"
            >
                <p class="text-sm text-gray-400">
                    Showing {{ staff.from || 0 }} to {{ staff.to || 0 }}
                    of {{ staff.total }} staff members
                </p>

                <div class="flex flex-wrap gap-2">
                    <template v-for="(link, index) in staff.links" :key="index">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-state
                            class="rounded-lg border px-3 py-2 text-sm"
                            :class="link.active
                                ? 'border-teal-500 bg-teal-600 text-white'
                                : 'border-[#333] text-gray-300 hover:border-teal-500'"
                            v-html="link.label"
                        />

                        <span
                            v-else
                            class="rounded-lg border border-[#292929] px-3 py-2 text-sm text-gray-600"
                            v-html="link.label"
                        />
                    </template>
                </div>
            </div>
        </section>
    </div>
</template>
