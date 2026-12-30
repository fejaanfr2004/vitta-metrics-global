<script setup>
import { Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';

defineProps({
    unit: { type: Object, required: true },
    financialSummaries: { type: Array, default: () => [] },
    recentEntries: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    canCreateEntry: { type: Boolean, default: false },
    canManageCategories: { type: Boolean, default: false },
    canRecordPayments: { type: Boolean, default: false },
    canViewAudit: { type: Boolean, default: false },
    canManageBankAccounts: { type: Boolean, default: false },
});

function money(amount, currency) {
    const value = Number.parseFloat(amount ?? '0');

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

function metrics(summary) {
    return [
        {
            label: 'Income recorded',
            value: summary.income_recorded,
            color: 'text-emerald-300',
        },
        {
            label: 'Payments received',
            value: summary.income_received,
            color: 'text-emerald-300',
        },
        {
            label: 'Receivable outstanding',
            value: summary.receivable_outstanding,
            color: 'text-amber-300',
        },
        {
            label: 'Expenses recorded',
            value: summary.expenses_recorded,
            color: 'text-rose-300',
        },
        {
            label: 'Payments made',
            value: summary.expenses_paid,
            color: 'text-rose-300',
        },
        {
            label: 'Payable outstanding',
            value: summary.payable_outstanding,
            color: 'text-amber-300',
        },
    ];
}
</script>

<template>
    <Head title="Finance" />

    <AuthenticatedLayout>
        <div class="min-h-full space-y-6 bg-slate-950 p-4 text-slate-100 sm:p-6 lg:p-8">

            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.22em] text-cyan-400">
                        Financial management
                    </p>
                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                        Finance overview
                    </h1>
                    <p class="mt-1 text-sm text-slate-400">
                        Income, expenses, payments and outstanding balances for {{ unit.name }}.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="rounded-xl border border-slate-700 bg-slate-900 px-4 py-3 text-sm">
                        <span class="text-slate-500">Clinic</span>
                        <span class="ml-2 font-semibold text-white">{{ unit.name }}</span>
                    </div>
                    <a
                        :href="`/clinic/${unit.id}/finance/entries`"
                        class="rounded-xl border border-slate-700 px-4 py-3 text-sm font-semibold text-slate-200 transition hover:bg-slate-800"
                    >
                        Transactions
                    </a>
                    <a
                        :href="`/clinic/${unit.id}/finance/cash-flow`"
                        class="rounded-xl border border-slate-700 px-4 py-3 text-sm font-semibold text-slate-200 transition hover:border-cyan-500 hover:bg-slate-800"
                    >
                        Cash Flow
                    </a>
                    <a
                        :href="`/clinic/${unit.id}/finance/cash-flow-statement`"
                        class="rounded-xl border border-slate-700 px-4 py-3 text-sm font-semibold text-slate-200 transition hover:border-cyan-500 hover:bg-slate-800"
                    >
                        Cash Flow Statement (DFC)
                    </a>
                    <a
                        v-if="canManageBankAccounts"
                        :href="`/clinic/${unit.id}/finance/bank-accounts`"
                        class="rounded-xl border border-cyan-700/60 px-4 py-3 text-sm font-semibold text-cyan-200 transition hover:border-cyan-500 hover:bg-slate-800"
                    >
                        Bank Accounts
                    </a>
                    <a
                        :href="`/clinic/${unit.id}/finance/daily-cash-closing`"
                        class="rounded-xl border border-slate-700 px-4 py-3 text-sm font-semibold text-slate-200 transition hover:border-cyan-500 hover:bg-slate-800"
                    >
                        Daily Cash Closing
                    </a>
                    <a
                        :href="`/clinic/${unit.id}/finance/profit-and-loss`"
                        class="rounded-xl border border-slate-700 px-4 py-3 text-sm font-semibold text-slate-200 transition hover:border-cyan-500 hover:bg-slate-800"
                    >
                        Profit &amp; Loss
                    </a>
                    <a
                        :href="`/clinic/${unit.id}/finance/receivables-payables`"
                        class="rounded-xl border border-slate-700 px-4 py-3 text-sm font-semibold text-slate-200 transition hover:border-cyan-500 hover:bg-slate-800"
                    >
                        Receivables / Payables
                    </a>
                    <a
                        v-if="canCreateEntry"
                        :href="`/clinic/${unit.id}/finance/entries/create`"
                        class="rounded-xl bg-cyan-500 px-4 py-3 text-sm font-semibold text-slate-950 transition hover:bg-cyan-400"
                    >
                        + Record transaction
                    </a>
                    <a
                        v-if="canManageCategories"
                        :href="`/clinic/${unit.id}/finance/categories`"
                        class="rounded-xl border border-slate-700 px-4 py-3 text-sm font-semibold text-slate-200 transition hover:bg-slate-800"
                    >
                        Manage categories
                    </a>
                </div>
            </div>

            <section class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5 shadow-xl">
                <div>
                    <h2 class="text-lg font-semibold text-white">
                        Financial position by currency
                    </h2>
                    <p class="mt-1 text-sm text-slate-400">
                        Each currency is calculated and displayed separately.
                    </p>
                </div>

                <div v-if="financialSummaries.length" class="mt-5 space-y-5">
                    <div
                        v-for="summary in financialSummaries"
                        :key="summary.currency"
                        class="rounded-xl border border-slate-800 bg-slate-950/70 p-4"
                    >
                        <div class="mb-4 flex items-center justify-between">
                            <h3 class="font-bold tracking-wide text-cyan-300">
                                {{ summary.currency }}
                            </h3>
                            <span class="text-xs text-slate-500">Currency summary</span>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                            <div
                                v-for="metric in metrics(summary)"
                                :key="metric.label"
                                class="rounded-lg bg-slate-900 p-4"
                            >
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                    {{ metric.label }}
                                </p>
                                <p class="mt-2 text-xl font-semibold" :class="metric.color">
                                    {{ money(metric.value, summary.currency) }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div
                    v-else
                    class="mt-5 rounded-xl border border-dashed border-slate-700 bg-slate-950/60 px-5 py-10 text-center"
                >
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-slate-800 text-2xl text-cyan-300">
                        ₹
                    </div>
                    <h3 class="mt-4 font-semibold text-white">No financial entries yet</h3>
                    <p class="mx-auto mt-1 max-w-md text-sm text-slate-400">
                        Income and expense totals will appear here after financial entries
                        have been recorded for this clinic.
                    </p>
                </div>
            </section>

            <section class="grid gap-5 xl:grid-cols-[minmax(0,1.65fr)_minmax(260px,0.75fr)]">

                <div class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900/80">
                    <div class="flex items-center justify-between border-b border-slate-800 px-5 py-4">
                        <div>
                            <h2 class="font-semibold text-white">Recent financial entries</h2>
                            <p class="mt-1 text-xs text-slate-500">
                                Latest 12 entries recorded for this clinic
                            </p>
                        </div>
                        <span class="rounded-full bg-slate-800 px-3 py-1 text-xs text-slate-300">
                            {{ recentEntries.length }} shown
                        </span>
                    </div>

                    <div v-if="recentEntries.length" class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-800 text-sm">
                            <thead class="bg-slate-950/60 text-left text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-5 py-3 font-medium">Entry</th>
                                    <th class="px-5 py-3 font-medium">Category</th>
                                    <th class="px-5 py-3 font-medium">Date</th>
                                    <th class="px-5 py-3 text-right font-medium">Amount</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-800/80">
                                <tr
                                    v-for="entry in recentEntries"
                                    :key="entry.id"
                                    class="transition hover:bg-slate-800/40"
                                >
                                    <td class="px-5 py-4">
                                        <p class="font-medium text-white">{{ entry.description }}</p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            {{ entry.counterparty || 'No counterparty' }}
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

                                    <td
                                        class="whitespace-nowrap px-5 py-4 text-right font-semibold"
                                        :class="entry.entry_type === 'income'
                                            ? 'text-emerald-300'
                                            : 'text-rose-300'"
                                    >
                                        {{ money(entry.amount, entry.currency) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-else class="px-5 py-10 text-center text-sm text-slate-500">
                        Your recent transactions will appear here.
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="font-semibold text-white">Active categories</h2>
                            <p class="mt-1 text-xs text-slate-500">
                                Income and expense classification
                            </p>
                        </div>
                        <span class="rounded-lg bg-slate-800 px-3 py-1.5 text-sm font-semibold text-cyan-300">
                            {{ categories.length }}
                        </span>
                    </div>

                    <div v-if="categories.length" class="mt-4 space-y-2">
                        <div
                            v-for="category in categories"
                            :key="category.id"
                            class="flex items-center justify-between gap-3 rounded-lg bg-slate-950/70 px-3 py-2.5"
                        >
                            <span class="truncate text-sm text-slate-200">
                                {{ category.name }}
                            </span>
                            <span
                                class="shrink-0 rounded-full px-2 py-1 text-[10px] font-semibold uppercase"
                                :class="category.entry_type === 'income'
                                    ? 'bg-emerald-500/10 text-emerald-300'
                                    : 'bg-rose-500/10 text-rose-300'"
                            >
                                {{ category.entry_type }}
                            </span>
                        </div>
                    </div>

                    <div v-else class="mt-4 rounded-xl border border-dashed border-slate-700 px-4 py-6 text-center">
                        <p class="text-sm text-slate-400">
                            No active categories have been configured.
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            Categories will be needed before financial entries can be recorded.
                        </p>
                    </div>
                </div>
            </section>

            <p class="text-xs leading-relaxed text-slate-500">
                This overview uses entries and payments recorded in Vitta Metrics.
                It is not yet a bank reconciliation, tax filing, or audited accounting statement.
            </p>
        </div>
    </AuthenticatedLayout>
</template>
