<script setup>
import { Head, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';

const props = defineProps({
    unit: { type: Object, required: true },
    filters: { type: Object, required: true },
    currencies: { type: Array, default: () => [] },
    currencySummaries: { type: Array, default: () => [] },
    openingBalanceAvailable: { type: Boolean, default: false },
    closingBalanceAvailable: { type: Boolean, default: false },
});

const form = reactive({
    from: props.filters.from,
    to: props.filters.to,
    currency: props.filters.currency || '',
});

function applyFilters() {
    router.get(`/clinic/${props.unit.id}/finance/cash-flow-statement`, form, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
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

const sections = [
    { key: 'operating', label: 'Operating activities', description: 'Cash generated from or used in the clinic’s operating activities.' },
    { key: 'investing', label: 'Investing activities', description: 'Cash received or paid for investing activities.' },
    { key: 'financing', label: 'Financing activities', description: 'Cash received or paid through financing activities.' },
];
</script>

<template>
    <Head title="Cash Flow Statement (DFC)" />

    <AuthenticatedLayout>
        <div class="min-h-full space-y-6 bg-slate-950 p-4 text-slate-100 sm:p-6 lg:p-8">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.22em] text-cyan-400">
                        Financial management
                    </p>
                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                        Cash Flow Statement (DFC)
                    </h1>
                    <p class="mt-1 text-sm text-slate-400">
                        Cash movements classified by activity for {{ unit.name }}.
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
                <h2 class="font-semibold text-white">Report filters</h2>
                <p class="mt-1 text-xs text-slate-500">
                    The statement uses the date payments were actually recorded as paid.
                </p>

                <form class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4" @submit.prevent="applyFilters">
                    <label class="block">
                        <span class="mb-2 block text-xs font-medium text-slate-400">From date</span>
                        <input
                            v-model="form.from"
                            type="date"
                            required
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white focus:border-cyan-500 focus:outline-none"
                        />
                    </label>

                    <label class="block">
                        <span class="mb-2 block text-xs font-medium text-slate-400">To date</span>
                        <input
                            v-model="form.to"
                            type="date"
                            required
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white focus:border-cyan-500 focus:outline-none"
                        />
                    </label>

                    <label class="block">
                        <span class="mb-2 block text-xs font-medium text-slate-400">Currency</span>
                        <select
                            v-model="form.currency"
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white focus:border-cyan-500 focus:outline-none"
                        >
                            <option value="">All currencies</option>
                            <option v-for="currency in currencies" :key="currency" :value="currency">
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

            <section class="rounded-2xl border border-amber-700/50 bg-amber-950/30 p-5">
                <h2 class="font-semibold text-amber-200">Opening and closing balances unavailable</h2>
                <p class="mt-2 text-sm leading-relaxed text-amber-100/80">
                    This report currently calculates net cash movement from recorded payments.
                    Opening cash/bank balances have not yet been configured, so a verified
                    opening or closing balance cannot be displayed. No bank connection or
                    reconciliation is implied.
                </p>
            </section>

            <section>
                <div class="mb-4">
                    <h2 class="text-lg font-semibold text-white">Statement by currency</h2>
                    <p class="mt-1 text-sm text-slate-400">
                        Each currency is reported separately; different currencies are never added together.
                    </p>
                </div>

                <div v-if="currencySummaries.length" class="space-y-5">
                    <article
                        v-for="summary in currencySummaries"
                        :key="summary.currency"
                        class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900/80"
                    >
                        <div class="flex items-center justify-between border-b border-slate-800 px-5 py-4">
                            <h3 class="font-bold tracking-wide text-cyan-300">{{ summary.currency }}</h3>
                            <span class="text-xs text-slate-500">Selected date range</span>
                        </div>

                        <div class="grid gap-3 p-5 sm:grid-cols-3">
                            <div
                                v-for="section in sections"
                                :key="section.key"
                                class="rounded-xl border border-slate-800 bg-slate-950 p-4"
                            >
                                <h4 class="font-semibold text-white">{{ section.label }}</h4>
                                <p class="mt-1 min-h-8 text-xs text-slate-500">{{ section.description }}</p>

                                <div class="mt-4 space-y-3">
                                    <div>
                                        <p class="text-xs text-slate-500">Cash inflows</p>
                                        <p class="mt-1 font-semibold text-emerald-300">
                                            {{ money(summary[`${section.key}_inflows`], summary.currency) }}
                                        </p>
                                    </div>
                                    <div>
                                        <p class="text-xs text-slate-500">Cash outflows</p>
                                        <p class="mt-1 font-semibold text-rose-300">
                                            {{ money(summary[`${section.key}_outflows`], summary.currency) }}
                                        </p>
                                    </div>
                                    <div class="border-t border-slate-800 pt-3">
                                        <p class="text-xs text-slate-500">Net {{ section.key }} cash flow</p>
                                        <p class="mt-1 text-lg font-bold" :class="netClass(summary[`${section.key}_net`])">
                                            {{ money(summary[`${section.key}_net`], summary.currency) }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="grid gap-3 border-t border-slate-800 p-5 sm:grid-cols-2">
                            <div class="rounded-xl bg-slate-950 p-4">
                                <p class="text-xs text-slate-500">Unclassified cash inflows</p>
                                <p class="mt-2 font-semibold text-amber-300">
                                    {{ money(summary.unclassified_inflows, summary.currency) }}
                                </p>
                            </div>
                            <div class="rounded-xl bg-slate-950 p-4">
                                <p class="text-xs text-slate-500">Unclassified cash outflows</p>
                                <p class="mt-2 font-semibold text-amber-300">
                                    {{ money(summary.unclassified_outflows, summary.currency) }}
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-col justify-between gap-2 border-t border-slate-800 bg-slate-950/80 px-5 py-5 sm:flex-row sm:items-center">
                            <div>
                                <p class="text-sm font-semibold text-white">Net cash movement</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    Includes classified and unclassified recorded payments.
                                </p>
                            </div>
                            <p class="text-2xl font-bold" :class="netClass(summary.net_cash_movement)">
                                {{ money(summary.net_cash_movement, summary.currency) }}
                            </p>
                        </div>
                    </article>
                </div>

                <div v-else class="rounded-2xl border border-dashed border-slate-700 bg-slate-900/60 px-5 py-10 text-center">
                    <h3 class="font-semibold text-white">No recorded payments</h3>
                    <p class="mt-2 text-sm text-slate-400">
                        No payments were found for this clinic and selected date range.
                    </p>
                </div>
            </section>

            <p class="text-xs leading-relaxed text-slate-500">
                DFC classification is assigned to financial categories. Subcategories inherit
                their parent category’s classification when their own classification is blank.
                Only recorded payments are included; unpaid entries are excluded. This is an
                operational cash-basis report, not a bank statement or a substitute for
                jurisdiction-specific statutory reporting.
            </p>
        </div>
    </AuthenticatedLayout>
</template>
