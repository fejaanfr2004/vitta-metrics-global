<script setup>
import { computed, reactive } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';

const props = defineProps({
    unit: { type: Object, required: true },
    filters: { type: Object, required: true },
    currencies: { type: Array, default: () => [] },
    reports: { type: Array, default: () => [] },
});

const form = reactive({
    from: props.filters.from,
    to: props.filters.to,
    currency: props.filters.currency || '',
});

const hasUnclassified = computed(() =>
    props.reports.some(report => report.has_unclassified)
);

function applyFilters() {
    router.get(
        `/clinic/${props.unit.id}/finance/profit-and-loss`,
        {
            from: form.from,
            to: form.to,
            currency: form.currency || undefined,
        },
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

function lineStyle(key) {
    if (['net_revenue', 'contribution_margin', 'operating_profit', 'ebitda', 'net_profit'].includes(key)) {
        return 'border-t border-slate-700 bg-slate-800/60 font-semibold text-white';
    }

    if (['discounts', 'variable_costs', 'operating_expenses', 'depreciation_amortization', 'financial_expenses', 'taxes'].includes(key)) {
        return 'text-rose-300';
    }

    return 'text-slate-300';
}

function classificationLabel(value) {
    const labels = {
        revenue: 'Revenue',
        other_income: 'Other income',
        discount: 'Discount',
        variable_cost: 'Variable cost',
        operating_expense: 'Operating expense',
        administrative_expense: 'Administrative expense',
        commercial_expense: 'Commercial expense',
        depreciation_amortization: 'Depreciation / amortization',
        financial_expense: 'Financial expense',
        tax: 'Tax',
        unclassified: 'Unclassified',
    };

    return labels[value] || value;
}
</script>

<template>
    <Head title="Profit and Loss Statement" />

    <AuthenticatedLayout>
        <div class="min-h-full space-y-6 bg-slate-950 p-4 text-slate-100 sm:p-6 lg:p-8">

            <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.22em] text-cyan-400">
                        Financial reporting
                    </p>
                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                        Profit and Loss Statement
                    </h1>
                    <p class="mt-1 text-sm text-slate-400">
                        Accrual-based financial performance for {{ unit.name }}.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a
                        :href="`/clinic/${unit.id}/finance`"
                        class="rounded-xl border border-slate-700 px-4 py-3 text-sm font-semibold text-slate-200 transition hover:bg-slate-800"
                    >
                        Finance overview
                    </a>
                    <a
                        :href="`/clinic/${unit.id}/finance/categories`"
                        class="rounded-xl border border-slate-700 px-4 py-3 text-sm font-semibold text-slate-200 transition hover:bg-slate-800"
                    >
                        Configure categories
                    </a>
                </div>
            </div>

            <section class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5">
                <div class="mb-4">
                    <h2 class="font-semibold text-white">Report filters</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Select the accounting period and currency.
                    </p>
                </div>

                <form
                    class="grid gap-4 sm:grid-cols-2 xl:grid-cols-[1fr_1fr_1fr_auto]"
                    @submit.prevent="applyFilters"
                >
                    <label class="block">
                        <span class="mb-2 block text-xs font-medium uppercase tracking-wide text-slate-400">
                            From date
                        </span>
                        <input
                            v-model="form.from"
                            type="date"
                            required
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white outline-none focus:border-cyan-500"
                        />
                    </label>

                    <label class="block">
                        <span class="mb-2 block text-xs font-medium uppercase tracking-wide text-slate-400">
                            To date
                        </span>
                        <input
                            v-model="form.to"
                            type="date"
                            required
                            :min="form.from"
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white outline-none focus:border-cyan-500"
                        />
                    </label>

                    <label class="block">
                        <span class="mb-2 block text-xs font-medium uppercase tracking-wide text-slate-400">
                            Currency
                        </span>
                        <select
                            v-model="form.currency"
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white outline-none focus:border-cyan-500"
                        >
                            <option value="">All currencies separately</option>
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
                            class="w-full rounded-xl bg-cyan-500 px-5 py-3 text-sm font-bold text-slate-950 transition hover:bg-cyan-400"
                        >
                            Apply filters
                        </button>
                    </div>
                </form>
            </section>

            <div
                class="rounded-xl border border-cyan-500/20 bg-cyan-500/5 p-4 text-sm text-cyan-100"
            >
                <p class="font-semibold">Accrual accounting basis</p>
                <p class="mt-1 text-cyan-100/70">
                    Transactions are included according to their recorded transaction date,
                    not the date on which payment was received or made. Only posted entries
                    are included. Each currency is calculated independently.
                </p>
            </div>

            <div
                v-if="hasUnclassified"
                class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-4"
            >
                <div class="flex items-start gap-3">
                    <span class="text-xl text-amber-300">!</span>
                    <div>
                        <h2 class="font-semibold text-amber-200">
                            Some financial entries are not classified
                        </h2>
                        <p class="mt-1 text-sm text-amber-100/70">
                            Unclassified amounts are displayed separately and excluded
                            from the calculated profit figures. Configure DRE classifications
                            in Finance → Manage categories to include them correctly.
                        </p>
                    </div>
                </div>
            </div>

            <section
                v-for="report in reports"
                :key="report.currency"
                class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900/80 shadow-xl"
            >
                <div class="flex flex-col justify-between gap-2 border-b border-slate-800 px-5 py-5 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-xl font-bold text-white">
                            Profit and Loss
                        </h2>
                        <p class="mt-1 text-sm text-slate-400">
                            {{ filters.from }} to {{ filters.to }}
                        </p>
                    </div>
                    <span class="rounded-lg border border-cyan-500/30 bg-cyan-500/10 px-4 py-2 text-sm font-bold text-cyan-300">
                        {{ report.currency }}
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-950/70 text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-4 font-medium">Financial statement item</th>
                                <th class="px-5 py-4 text-right font-medium">Amount</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-800/80">
                            <tr
                                v-for="line in report.lines"
                                :key="line.key"
                                :class="lineStyle(line.key)"
                            >
                                <td class="px-5 py-4">
                                    {{ line.label }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right font-mono tabular-nums">
                                    {{ money(line.amount, report.currency) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-slate-800 bg-slate-950/50 p-5">
                    <h3 class="font-semibold text-white">
                        Unclassified amounts
                    </h3>
                    <p class="mt-1 text-xs text-slate-500">
                        These amounts are excluded from the calculated statement above.
                    </p>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div class="rounded-xl border border-slate-800 bg-slate-900 p-4">
                            <p class="text-xs uppercase tracking-wide text-slate-500">
                                Unclassified income
                            </p>
                            <p class="mt-2 text-lg font-semibold text-amber-300">
                                {{ money(report.unclassified.income, report.currency) }}
                            </p>
                        </div>
                        <div class="rounded-xl border border-slate-800 bg-slate-900 p-4">
                            <p class="text-xs uppercase tracking-wide text-slate-500">
                                Unclassified expenses
                            </p>
                            <p class="mt-2 text-lg font-semibold text-amber-300">
                                {{ money(report.unclassified.expenses, report.currency) }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="border-t border-slate-800 p-5">
                    <h3 class="font-semibold text-white">
                        Transaction breakdown
                    </h3>
                    <p class="mt-1 text-xs text-slate-500">
                        Individual posted entries included in this report.
                    </p>

                    <div v-if="report.breakdown.length" class="mt-4 overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-slate-950/70 text-left text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-4 py-3 font-medium">Date</th>
                                    <th class="px-4 py-3 font-medium">Description</th>
                                    <th class="px-4 py-3 font-medium">Category</th>
                                    <th class="px-4 py-3 font-medium">Classification</th>
                                    <th class="px-4 py-3 text-right font-medium">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                <tr
                                    v-for="entry in report.breakdown"
                                    :key="entry.entry_id"
                                    class="text-slate-300"
                                >
                                    <td class="whitespace-nowrap px-4 py-3">
                                        {{ entry.date }}
                                    </td>
                                    <td class="px-4 py-3 font-medium text-white">
                                        {{ entry.description }}
                                    </td>
                                    <td class="px-4 py-3">
                                        {{ entry.category }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="rounded-full bg-slate-800 px-2 py-1 text-xs">
                                            {{ classificationLabel(entry.classification) }}
                                        </span>
                                    </td>
                                    <td
                                        class="whitespace-nowrap px-4 py-3 text-right font-mono tabular-nums"
                                        :class="entry.entry_type === 'income' ? 'text-emerald-300' : 'text-rose-300'"
                                    >
                                        {{ money(entry.amount, report.currency) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <p v-else class="mt-4 rounded-xl border border-dashed border-slate-700 p-6 text-center text-sm text-slate-500">
                        No posted transactions for this currency and period.
                    </p>
                </div>
            </section>

            <section
                v-if="!reports.length"
                class="rounded-2xl border border-dashed border-slate-700 bg-slate-900/50 px-5 py-12 text-center"
            >
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-slate-800 text-2xl text-cyan-300">
                    ₹
                </div>
                <h2 class="mt-4 font-semibold text-white">
                    No financial data for this period
                </h2>
                <p class="mx-auto mt-2 max-w-md text-sm text-slate-400">
                    No posted financial transactions match the selected date range
                    and currency filters.
                </p>
            </section>

            <p class="text-xs leading-relaxed text-slate-500">
                Management reporting only. Accuracy depends on the clinic's transaction
                records and category classifications. This report does not replace
                statutory financial statements or professional accounting review.
            </p>
        </div>
    </AuthenticatedLayout>
</template>
