<script setup>
import { Head, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';

const props = defineProps({
    unit: { type: Object, required: true },
    filters: { type: Object, required: true },
    currencies: { type: Array, default: () => [] },
    currencySummaries: { type: Array, default: () => [] },
    rows: { type: Array, default: () => [] },
});

const form = reactive({
    period: props.filters.period,
    from: props.filters.from,
    to: props.filters.to,
    currency: props.filters.currency || '',
});

function applyFilters() {
    router.get(
        `/clinic/${props.unit.id}/finance/cash-flow`,
        form,
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
}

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

function netClass(amount) {
    return Number.parseFloat(amount) >= 0
        ? 'text-emerald-300'
        : 'text-rose-300';
}
</script>

<template>
    <Head title="Cash Flow" />

    <AuthenticatedLayout>
        <div class="min-h-full space-y-6 bg-slate-950 p-4 text-slate-100 sm:p-6 lg:p-8">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.22em] text-cyan-400">
                        Financial management
                    </p>

                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                        Cash flow
                    </h1>

                    <p class="mt-1 text-sm text-slate-400">
                        Actual money received and paid by {{ unit.name }}.
                    </p>
                </div>

                <a
                    :href="`/clinic/${unit.id}/finance`"
                    class="inline-flex items-center justify-center rounded-xl border border-slate-700 px-4 py-3 text-sm font-semibold text-slate-200 transition hover:bg-slate-800"
                >
                    ← Back to Finance
                </a>
            </div>

            <section class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5">
                <div class="mb-4">
                    <h2 class="font-semibold text-white">Report filters</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Choose the reporting period and date range.
                    </p>
                </div>

                <form
                    class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5"
                    @submit.prevent="applyFilters"
                >
                    <label class="block">
                        <span class="mb-2 block text-xs font-medium text-slate-400">
                            Group by
                        </span>

                        <select
                            v-model="form.period"
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white focus:border-cyan-500 focus:outline-none"
                        >
                            <option value="daily">Daily</option>
                            <option value="weekly">Weekly</option>
                            <option value="monthly">Monthly</option>
                        </select>
                    </label>

                    <label class="block">
                        <span class="mb-2 block text-xs font-medium text-slate-400">
                            From date
                        </span>

                        <input
                            v-model="form.from"
                            type="date"
                            required
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white focus:border-cyan-500 focus:outline-none"
                        />
                    </label>

                    <label class="block">
                        <span class="mb-2 block text-xs font-medium text-slate-400">
                            To date
                        </span>

                        <input
                            v-model="form.to"
                            type="date"
                            required
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white focus:border-cyan-500 focus:outline-none"
                        />
                    </label>

                    <label class="block">
                        <span class="mb-2 block text-xs font-medium text-slate-400">
                            Currency
                        </span>

                        <select
                            v-model="form.currency"
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white focus:border-cyan-500 focus:outline-none"
                        >
                            <option value="">All currencies</option>
                            <option
                                v-for="currency in currencies"
                                :key="currency"
                                :value="currency"
                            >
                                {{ currency }}
                            </option>
                        </select>
                    </label>

                    <div class="flex items-end">
                        <button
                            type="submit"
                            class="w-full rounded-xl bg-cyan-500 px-4 py-3 text-sm font-bold text-slate-950 transition hover:bg-cyan-400"
                        >
                            Apply filters
                        </button>
                    </div>
                </form>
            </section>

            <section>
                <div class="mb-4">
                    <h2 class="text-lg font-semibold text-white">
                        Cash position by currency
                    </h2>
                    <p class="mt-1 text-sm text-slate-400">
                        Currency totals are never combined.
                    </p>
                </div>

                <div
                    v-if="currencySummaries.length"
                    class="grid gap-4 xl:grid-cols-2"
                >
                    <article
                        v-for="summary in currencySummaries"
                        :key="summary.currency"
                        class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5"
                    >
                        <div class="mb-4 flex items-center justify-between">
                            <h3 class="font-bold tracking-wide text-cyan-300">
                                {{ summary.currency }}
                            </h3>
                            <span class="text-xs text-slate-500">
                                Selected date range
                            </span>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-3">
                            <div class="rounded-xl bg-slate-950 p-4">
                                <p class="text-xs text-slate-500">Income received</p>
                                <p class="mt-2 text-lg font-semibold text-emerald-300">
                                    {{ money(summary.income_received, summary.currency) }}
                                </p>
                            </div>

                            <div class="rounded-xl bg-slate-950 p-4">
                                <p class="text-xs text-slate-500">Expenses paid</p>
                                <p class="mt-2 text-lg font-semibold text-rose-300">
                                    {{ money(summary.expenses_paid, summary.currency) }}
                                </p>
                            </div>

                            <div class="rounded-xl bg-slate-950 p-4">
                                <p class="text-xs text-slate-500">Net cash flow</p>
                                <p
                                    class="mt-2 text-lg font-semibold"
                                    :class="netClass(summary.net_cash_flow)"
                                >
                                    {{ money(summary.net_cash_flow, summary.currency) }}
                                </p>
                            </div>
                        </div>
                    </article>
                </div>

                <div
                    v-else
                    class="rounded-2xl border border-dashed border-slate-700 bg-slate-900/60 px-5 py-10 text-center"
                >
                    <h3 class="font-semibold text-white">No recorded payments</h3>
                    <p class="mt-2 text-sm text-slate-400">
                        No payments were found for the selected clinic, dates and currency.
                    </p>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900/80">
                <div class="border-b border-slate-800 px-5 py-4">
                    <h2 class="font-semibold text-white">Cash flow breakdown</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Grouped by {{ form.period }} payment date.
                    </p>
                </div>

                <div v-if="rows.length" class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-800 text-sm">
                        <thead class="bg-slate-950/70 text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-4 font-medium">Period</th>
                                <th class="px-5 py-4 font-medium">Currency</th>
                                <th class="px-5 py-4 text-right font-medium">Income received</th>
                                <th class="px-5 py-4 text-right font-medium">Expenses paid</th>
                                <th class="px-5 py-4 text-right font-medium">Net cash flow</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-800/80">
                            <tr
                                v-for="row in rows"
                                :key="`${row.period_key}-${row.currency}`"
                                class="transition hover:bg-slate-800/40"
                            >
                                <td class="whitespace-nowrap px-5 py-4 font-medium text-white">
                                    {{ row.period }}
                                </td>

                                <td class="px-5 py-4 font-semibold text-cyan-300">
                                    {{ row.currency }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-right text-emerald-300">
                                    {{ money(row.income_received, row.currency) }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-right text-rose-300">
                                    {{ money(row.expenses_paid, row.currency) }}
                                </td>

                                <td
                                    class="whitespace-nowrap px-5 py-4 text-right font-semibold"
                                    :class="netClass(row.net_cash_flow)"
                                >
                                    {{ money(row.net_cash_flow, row.currency) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="px-5 py-10 text-center text-sm text-slate-500">
                    No cash flow records to display.
                </div>
            </section>

            <p class="text-xs leading-relaxed text-slate-500">
                Cash flow is calculated from recorded payment transactions using their payment dates.
                Unpaid balances are excluded. This report does not represent bank reconciliation
                or a connected bank account statement.
            </p>
        </div>
    </AuthenticatedLayout>
</template>
