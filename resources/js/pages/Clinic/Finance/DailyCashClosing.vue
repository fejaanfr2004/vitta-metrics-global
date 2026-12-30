<script setup>
import { computed, reactive } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';

const props = defineProps({
    unit: { type: Object, required: true },
    today: { type: String, required: true },
    date: { type: String, required: true },
    currency: { type: String, required: true },
    currencies: { type: Array, default: () => [] },
    cashReceived: { type: String, default: '0.00' },
    cashPaidOut: { type: String, default: '0.00' },
    expectedClosingCash: { type: String, default: '0.00' },
    existingClosing: { type: Object, default: null },
    history: { type: Array, default: () => [] },
    canCloseCash: { type: Boolean, default: false },
});

const filters = reactive({
    date: props.date,
    currency: props.currency,
});

const form = useForm({
    closing_date: props.date,
    currency: props.currency,
    opening_cash: props.existingClosing?.opening_cash ?? '0.00',
    counted_closing_cash: props.existingClosing?.counted_closing_cash ?? '',
    notes: props.existingClosing?.notes ?? '',
});

const expectedAmount = computed(() => {
    const opening = Number(form.opening_cash || 0);
    const received = Number(props.cashReceived || 0);
    const paidOut = Number(props.cashPaidOut || 0);

    return opening + received - paidOut;
});

const variance = computed(() => {
    if (form.counted_closing_cash === '' || !Number.isFinite(Number(form.counted_closing_cash))) {
        return null;
    }

    return Number(form.counted_closing_cash) - expectedAmount.value;
});

function money(amount, currency = props.currency) {
    const value = Number(amount ?? 0);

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

function varianceClass(amount) {
    if (amount === null) return 'text-slate-300';
    if (Math.abs(amount) < 0.005) return 'text-emerald-300';
    return amount < 0 ? 'text-rose-300' : 'text-amber-300';
}

function varianceLabel(amount) {
    if (amount === null) return 'Enter counted cash';
    if (Math.abs(amount) < 0.005) return 'Balanced';
    return amount < 0 ? 'Cash shortage' : 'Cash surplus';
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

function formatTimestamp(value) {
    if (!value) return '—';

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) return '—';

    return new Intl.DateTimeFormat(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(date);
}

function applyFilters() {
    router.get(
        `/clinic/${props.unit.id}/finance/daily-cash-closing`,
        filters,
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
}

function submitClosing() {
    form.post(`/clinic/${props.unit.id}/finance/daily-cash-closing`, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Daily Cash Closing" />

    <AuthenticatedLayout>
        <div class="min-h-full space-y-6 bg-slate-950 p-4 text-slate-100 sm:p-6 lg:p-8">
            <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.22em] text-cyan-400">
                        Financial management / Cash control
                    </p>

                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                        Daily cash closing
                    </h1>

                    <p class="mt-1 text-sm text-slate-400">
                        Reconcile the physical cash drawer for {{ unit.name }}.
                    </p>

                    <p class="mt-1 text-xs text-slate-500">
                        Clinic timezone: {{ unit.timezone || 'Application timezone' }}
                    </p>
                </div>

                <a
                    :href="`/clinic/${unit.id}/finance`"
                    class="inline-flex items-center justify-center rounded-xl border border-slate-700 px-4 py-3 text-sm font-semibold text-slate-200 transition hover:bg-slate-800"
                >
                    ← Back to Finance
                </a>
            </header>

            <section class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5">
                <div class="mb-4">
                    <h2 class="font-semibold text-white">Select closing date</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Choose a clinic date and currency to inspect its physical cash activity.
                    </p>
                </div>

                <form
                    class="grid gap-4 sm:grid-cols-3"
                    @submit.prevent="applyFilters"
                >
                    <label class="block">
                        <span class="mb-2 block text-xs font-medium text-slate-400">
                            Closing date
                        </span>
                        <input
                            v-model="filters.date"
                            type="date"
                            required
                            :max="today"
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white focus:border-cyan-500 focus:outline-none"
                        />
                    </label>

                    <label class="block">
                        <span class="mb-2 block text-xs font-medium text-slate-400">
                            Currency
                        </span>
                        <select
                            v-model="filters.currency"
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white focus:border-cyan-500 focus:outline-none"
                        >
                            <option
                                v-for="item in currencies"
                                :key="item"
                                :value="item"
                            >
                                {{ item }}
                            </option>
                        </select>
                    </label>

                    <div class="flex items-end">
                        <button
                            type="submit"
                            class="w-full rounded-xl bg-cyan-500 px-4 py-3 text-sm font-bold text-slate-950 transition hover:bg-cyan-400"
                        >
                            Load cash activity
                        </button>
                    </div>
                </form>
            </section>

            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <article class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Cash received
                    </p>
                    <p class="mt-3 text-2xl font-bold text-emerald-300">
                        {{ money(cashReceived) }}
                    </p>
                    <p class="mt-2 text-xs text-slate-500">
                        Income payments made in physical cash.
                    </p>
                </article>

                <article class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Cash paid out
                    </p>
                    <p class="mt-3 text-2xl font-bold text-rose-300">
                        {{ money(cashPaidOut) }}
                    </p>
                    <p class="mt-2 text-xs text-slate-500">
                        Expense payments made in physical cash.
                    </p>
                </article>

                <article class="rounded-2xl border border-cyan-900/70 bg-cyan-950/30 p-5 sm:col-span-2 xl:col-span-1">
                    <p class="text-xs font-medium uppercase tracking-wide text-cyan-300">
                        Expected closing cash
                    </p>
                    <p class="mt-3 text-2xl font-bold text-white">
                        {{ money(expectedAmount) }}
                    </p>
                    <p class="mt-2 text-xs text-slate-400">
                        Opening cash + cash received − cash paid out.
                    </p>
                </article>
            </section>

            <section
                v-if="existingClosing"
                class="space-y-5 rounded-2xl border border-emerald-900/70 bg-slate-900/80 p-5"
            >
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <span class="inline-flex rounded-full bg-emerald-500/10 px-3 py-1 text-xs font-semibold text-emerald-300">
                            Closing recorded
                        </span>
                        <h2 class="mt-3 text-xl font-bold text-white">
                            {{ formatDate(date) }} · {{ currency }}
                        </h2>
                        <p class="mt-1 text-sm text-slate-400">
                            Closed by {{ existingClosing.closer || 'Clinic user' }}
                            · {{ formatTimestamp(existingClosing.closed_at) }}
                        </p>
                    </div>

                    <p class="text-sm text-slate-400">
                        This closing is read-only.
                    </p>
                </div>

                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <div class="rounded-xl bg-slate-950 p-4">
                        <p class="text-xs text-slate-500">Opening cash</p>
                        <p class="mt-2 text-lg font-semibold text-white">
                            {{ money(existingClosing.opening_cash) }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-slate-950 p-4">
                        <p class="text-xs text-slate-500">Cash received</p>
                        <p class="mt-2 text-lg font-semibold text-emerald-300">
                            {{ money(existingClosing.cash_received) }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-slate-950 p-4">
                        <p class="text-xs text-slate-500">Cash paid out</p>
                        <p class="mt-2 text-lg font-semibold text-rose-300">
                            {{ money(existingClosing.cash_paid_out) }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-slate-950 p-4">
                        <p class="text-xs text-slate-500">Expected closing cash</p>
                        <p class="mt-2 text-lg font-semibold text-white">
                            {{ money(existingClosing.expected_closing_cash) }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-slate-950 p-4">
                        <p class="text-xs text-slate-500">Counted closing cash</p>
                        <p class="mt-2 text-lg font-semibold text-white">
                            {{ money(existingClosing.counted_closing_cash) }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-slate-950 p-4">
                        <p class="text-xs text-slate-500">Variance</p>
                        <p
                            class="mt-2 text-lg font-semibold"
                            :class="varianceClass(Number(existingClosing.variance))"
                        >
                            {{ money(existingClosing.variance) }}
                        </p>
                    </div>
                </div>

                <div
                    v-if="existingClosing.notes"
                    class="rounded-xl border border-slate-800 bg-slate-950 p-4"
                >
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Closing notes
                    </p>
                    <p class="mt-2 whitespace-pre-wrap text-sm text-slate-300">
                        {{ existingClosing.notes }}
                    </p>
                </div>
            </section>

            <section
                v-else-if="canCloseCash"
                class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5"
            >
                <div class="mb-5">
                    <h2 class="text-lg font-semibold text-white">
                        Count physical cash
                    </h2>
                    <p class="mt-1 text-sm text-slate-400">
                        Enter the opening drawer balance and the actual cash counted.
                        The expected balance is calculated automatically.
                    </p>
                </div>

                <form class="space-y-5" @submit.prevent="submitClosing">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-2 block text-xs font-medium text-slate-400">
                                Opening cash ({{ currency }})
                            </span>
                            <input
                                v-model="form.opening_cash"
                                type="number"
                                min="0"
                                step="0.01"
                                required
                                class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white focus:border-cyan-500 focus:outline-none"
                            />
                            <p v-if="form.errors.opening_cash" class="mt-2 text-xs text-rose-400">
                                {{ form.errors.opening_cash }}
                            </p>
                        </label>

                        <label class="block">
                            <span class="mb-2 block text-xs font-medium text-slate-400">
                                Counted closing cash ({{ currency }})
                            </span>
                            <input
                                v-model="form.counted_closing_cash"
                                type="number"
                                min="0"
                                step="0.01"
                                required
                                placeholder="Enter physical cash counted"
                                class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white focus:border-cyan-500 focus:outline-none"
                            />
                            <p v-if="form.errors.counted_closing_cash" class="mt-2 text-xs text-rose-400">
                                {{ form.errors.counted_closing_cash }}
                            </p>
                        </label>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="rounded-xl border border-slate-800 bg-slate-950 p-4">
                            <p class="text-xs text-slate-500">Expected cash after opening balance</p>
                            <p class="mt-2 text-xl font-bold text-white">
                                {{ money(expectedAmount) }}
                            </p>
                        </div>

                        <div class="rounded-xl border border-slate-800 bg-slate-950 p-4">
                            <p class="text-xs text-slate-500">Counted cash variance</p>
                            <p class="mt-2 text-xl font-bold" :class="varianceClass(variance)">
                                {{ variance === null ? '—' : money(variance) }}
                            </p>
                            <p class="mt-1 text-xs" :class="varianceClass(variance)">
                                {{ varianceLabel(variance) }}
                            </p>
                        </div>
                    </div>

                    <label class="block">
                        <span class="mb-2 block text-xs font-medium text-slate-400">
                            Notes (optional)
                        </span>
                        <textarea
                            v-model="form.notes"
                            rows="3"
                            maxlength="5000"
                            placeholder="Explain any cash shortage, surplus or adjustment..."
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white focus:border-cyan-500 focus:outline-none"
                        ></textarea>
                        <p v-if="form.errors.notes" class="mt-2 text-xs text-rose-400">
                            {{ form.errors.notes }}
                        </p>
                    </label>

                    <p v-if="form.errors.closing_date" class="text-sm text-rose-400">
                        {{ form.errors.closing_date }}
                    </p>

                    <div class="flex flex-col justify-between gap-3 border-t border-slate-800 pt-5 sm:flex-row sm:items-center">
                        <p class="max-w-xl text-xs leading-relaxed text-slate-500">
                            Saving records a permanent closing for this date and currency.
                            A second closing cannot be recorded for the same combination.
                        </p>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-xl bg-cyan-500 px-6 py-3 text-sm font-bold text-slate-950 transition hover:bg-cyan-400 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {{ form.processing ? 'Recording closing...' : 'Record daily closing' }}
                        </button>
                    </div>
                </form>
            </section>

            <section
                v-else-if="!existingClosing"
                class="rounded-2xl border border-amber-900/60 bg-amber-950/20 p-5"
            >
                <h2 class="font-semibold text-amber-200">View-only access</h2>
                <p class="mt-2 text-sm text-slate-400">
                    You can view cash activity and closing history, but you do not have
                    permission to record a daily cash closing.
                </p>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900/80">
                <div class="border-b border-slate-800 px-5 py-4">
                    <h2 class="font-semibold text-white">Recent cash closings</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Latest 30 recorded closings for this clinic, across currencies.
                    </p>
                </div>

                <div v-if="history.length" class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-800 text-sm">
                        <thead class="bg-slate-950/70 text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3 font-medium">Date</th>
                                <th class="px-5 py-3 font-medium">Currency</th>
                                <th class="px-5 py-3 text-right font-medium">Expected</th>
                                <th class="px-5 py-3 text-right font-medium">Counted</th>
                                <th class="px-5 py-3 text-right font-medium">Variance</th>
                                <th class="px-5 py-3 font-medium">Closed by</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-800/80">
                            <tr
                                v-for="item in history"
                                :key="item.id"
                                class="transition hover:bg-slate-800/40"
                            >
                                <td class="whitespace-nowrap px-5 py-4 text-slate-200">
                                    {{ formatDate(item.closing_date) }}
                                </td>
                                <td class="px-5 py-4 font-semibold text-cyan-300">
                                    {{ item.currency }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right text-slate-300">
                                    {{ money(item.expected_closing_cash, item.currency) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right text-slate-300">
                                    {{ money(item.counted_closing_cash, item.currency) }}
                                </td>
                                <td
                                    class="whitespace-nowrap px-5 py-4 text-right font-semibold"
                                    :class="varianceClass(Number(item.variance))"
                                >
                                    {{ money(item.variance, item.currency) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-400">
                                    {{ item.closer || '—' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="px-5 py-10 text-center">
                    <p class="font-semibold text-white">No cash closings recorded</p>
                    <p class="mt-2 text-sm text-slate-500">
                        Recorded daily cash closings will appear here.
                    </p>
                </div>
            </section>

            <p class="text-xs leading-relaxed text-slate-500">
                This workflow reconciles manually counted physical cash against recorded cash
                payments. Card, bank transfer, cheque and other payment methods are excluded.
                It does not connect to a bank or payment gateway.
            </p>
        </div>
    </AuthenticatedLayout>
</template>
