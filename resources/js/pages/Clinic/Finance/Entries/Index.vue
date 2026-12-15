<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps({
    unit: { type: Object, required: true },
    entries: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    canCreateEntry: { type: Boolean, default: false },
});

const form = reactive({
    type: props.filters.type ?? '',
    search: props.filters.search ?? '',
    from: props.filters.from ?? '',
    to: props.filters.to ?? '',
});

function applyFilters() {
    router.get(
        `/clinic/${props.unit.id}/finance/entries`,
        form,
        { preserveState: true, preserveScroll: true, replace: true }
    );
}

function clearFilters() {
    Object.assign(form, { type: '', search: '', from: '', to: '' });
    applyFilters();
}

function money(amount, currency) {
    const value = Number.parseFloat(amount ?? 0);

    try {
        return new Intl.NumberFormat(undefined, {
            style: 'currency',
            currency,
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(Number.isFinite(value) ? value : 0);
    } catch {
        return `${currency} ${(Number.isFinite(value) ? value : 0).toFixed(2)}`;
    }
}

function formatDate(value) {
    if (!value) return '—';

    const date = new Date(`${String(value).slice(0, 10)}T00:00:00`);

    if (Number.isNaN(date.getTime())) return '—';

    return new Intl.DateTimeFormat(undefined, {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(date);
}
</script>

<template>
    <Head title="Financial Transactions" />

    <div class="min-h-full space-y-6 bg-slate-950 p-4 text-slate-100 sm:p-6 lg:p-8">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.22em] text-cyan-400">
                    Financial management
                </p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                    Financial transactions
                </h1>
                <p class="mt-1 text-sm text-slate-400">
                    Review income and expenses recorded for {{ unit.name }}.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <Link
                    :href="`/clinic/${unit.id}/finance`"
                    class="rounded-xl border border-slate-700 px-4 py-2.5 text-sm font-medium text-slate-300 hover:bg-slate-800"
                >
                    Back to Finance
                </Link>

                <Link
                    v-if="canCreateEntry"
                    :href="`/clinic/${unit.id}/finance/entries/create`"
                    class="rounded-xl bg-cyan-500 px-4 py-2.5 text-sm font-semibold text-slate-950 hover:bg-cyan-400"
                >
                    + Record transaction
                </Link>
            </div>
        </div>

        <div
            v-if="$page.props.flash?.success"
            class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300"
        >
            {{ $page.props.flash.success }}
        </div>

        <section class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5">
            <h2 class="font-semibold text-white">Filter transactions</h2>

            <form class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-5" @submit.prevent="applyFilters">
                <div>
                    <label class="mb-2 block text-xs font-medium text-slate-400">Transaction type</label>
                    <select
                        v-model="form.type"
                        class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none"
                    >
                        <option value="">All types</option>
                        <option value="income">Income</option>
                        <option value="expense">Expense</option>
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-xs font-medium text-slate-400">Search</label>
                    <input
                        v-model="form.search"
                        type="search"
                        maxlength="100"
                        placeholder="Description, person, reference"
                        class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white placeholder:text-slate-600 focus:border-cyan-500 focus:outline-none"
                    />
                </div>

                <div>
                    <label class="mb-2 block text-xs font-medium text-slate-400">From date</label>
                    <input
                        v-model="form.from"
                        type="date"
                        class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none"
                    />
                </div>

                <div>
                    <label class="mb-2 block text-xs font-medium text-slate-400">To date</label>
                    <input
                        v-model="form.to"
                        type="date"
                        :min="form.from || undefined"
                        class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none"
                    />
                </div>

                <div class="flex items-end gap-2">
                    <button
                        type="submit"
                        class="flex-1 rounded-lg bg-cyan-500 px-4 py-2.5 text-sm font-semibold text-slate-950 hover:bg-cyan-400"
                    >
                        Apply
                    </button>
                    <button
                        type="button"
                        @click="clearFilters"
                        class="rounded-lg border border-slate-700 px-3 py-2.5 text-sm text-slate-300 hover:bg-slate-800"
                    >
                        Clear
                    </button>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900/80">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-800 px-5 py-4">
                <div>
                    <h2 class="font-semibold text-white">Transaction history</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ entries.total }} matching transactions
                    </p>
                </div>
                <span class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs text-slate-300">
                    {{ entries.from ?? 0 }}–{{ entries.to ?? 0 }} of {{ entries.total }}
                </span>
            </div>

            <div v-if="entries.data?.length" class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-800 text-sm">
                    <thead class="bg-slate-950/60 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Transaction</th>
                            <th class="px-5 py-3 font-medium">Category</th>
                            <th class="px-5 py-3 font-medium">Date</th>
                            <th class="px-5 py-3 font-medium">Created by</th>
                            <th class="px-5 py-3 text-right font-medium">Amount</th>
                            <th class="px-5 py-3 text-right font-medium">Paid</th>
                            <th class="px-5 py-3 text-right font-medium">Outstanding</th>
                            <th class="px-5 py-3 font-medium">Payment status</th>
                            <th class="px-5 py-3 text-right font-medium">Action</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-800/80">
                        <tr
                            v-for="entry in entries.data"
                            :key="entry.id"
                            class="transition hover:bg-slate-800/40"
                        >
                            <td class="px-5 py-4">
                                <p class="font-medium text-white">{{ entry.description }}</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ entry.counterparty || 'No counterparty' }}
                                    <span v-if="entry.reference"> · {{ entry.reference }}</span>
                                </p>
                                <span
                                    class="mt-2 inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase"
                                    :class="entry.entry_type === 'income'
                                        ? 'bg-emerald-500/10 text-emerald-300'
                                        : 'bg-rose-500/10 text-rose-300'"
                                >
                                    {{ entry.entry_type }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-slate-300">
                                {{ entry.category?.name || '—' }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-slate-400">
                                {{ formatDate(entry.entry_date) }}
                            </td>

                            <td class="px-5 py-4 text-slate-400">
                                {{ entry.creator?.name || '—' }}
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-right font-semibold"
                                :class="entry.entry_type === 'income'
                                    ? 'text-emerald-300'
                                    : 'text-rose-300'"
                            >
                                {{ money(entry.amount, entry.currency) }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right text-emerald-300">
                                {{ money(entry.total_paid, entry.currency) }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right font-semibold text-amber-300">
                                {{ money(entry.outstanding, entry.currency) }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-semibold uppercase"
                                    :class="{
                                        'bg-rose-500/10 text-rose-300': entry.payment_status === 'unpaid',
                                        'bg-amber-500/10 text-amber-300': entry.payment_status === 'partially_paid',
                                        'bg-emerald-500/10 text-emerald-300': entry.payment_status === 'paid',
                                    }"
                                >
                                    {{ entry.payment_status.replace('_', ' ') }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                <Link
                                    :href="`/clinic/${unit.id}/finance/entries/${entry.id}`"
                                    class="inline-flex rounded-lg border border-cyan-500/30 px-3 py-2 text-xs font-semibold text-cyan-300 hover:bg-cyan-500/10"
                                >
                                    View details
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-else class="px-5 py-14 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-slate-800 text-2xl text-cyan-300">
                    ₹
                </div>
                <h3 class="mt-4 font-semibold text-white">No transactions found</h3>
                <p class="mt-1 text-sm text-slate-400">
                    Try changing your filters or record your first financial transaction.
                </p>
            </div>

            <div
                v-if="entries.links?.length > 3"
                class="flex flex-wrap items-center justify-center gap-2 border-t border-slate-800 px-5 py-4"
            >
                <template v-for="(link, index) in entries.links" :key="index">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        preserve-scroll
                        class="rounded-lg px-3 py-2 text-xs font-medium"
                        :class="link.active
                            ? 'bg-cyan-500 text-slate-950'
                            : 'border border-slate-700 text-slate-300 hover:bg-slate-800'"
                    >
                        <span v-html="link.label"></span>
                    </Link>
                    <span
                        v-else
                        class="rounded-lg border border-slate-800 px-3 py-2 text-xs text-slate-600"
                    >
                        <span v-html="link.label"></span>
                    </span>
                </template>
            </div>
        </section>
    </div>
</template>
