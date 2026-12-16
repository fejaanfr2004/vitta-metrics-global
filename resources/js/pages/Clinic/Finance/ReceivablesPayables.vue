<script setup>
import { computed, reactive } from 'vue'
import { router, Head } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue'

const props = defineProps({
    unit: { type: Object, required: true },
    type: { type: String, default: 'receivable' },
    status: { type: String, default: 'all' },
    search: { type: String, default: '' },
    currency: { type: String, default: '' },
    today: { type: String, required: true },
    entries: { type: Object, required: true },
    currencySummaries: { type: Array, default: () => [] },
})

const filters = reactive({
    search: props.search,
    status: props.status,
    currency: props.currency,
})

const heading = computed(() =>
    props.type === 'receivable' ? 'Accounts receivable' : 'Accounts payable'
)

const description = computed(() =>
    props.type === 'receivable'
        ? 'Income recorded by the clinic that has not yet been fully collected.'
        : 'Expenses recorded by the clinic that have not yet been fully paid.'
)

function visit(next = {}) {
    router.get(
        `/clinic/${props.unit.id}/finance/receivables-payables`,
        {
            type: next.type ?? props.type,
            status: next.status ?? filters.status,
            currency: next.currency ?? filters.currency,
            search: next.search ?? filters.search,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    )
}

function submitFilters() {
    visit()
}

function changeType(value) {
    filters.status = 'all'
    filters.currency = ''
    filters.search = ''
    visit({
        type: value,
        status: 'all',
        currency: '',
        search: '',
    })
}

function clearFilters() {
    filters.search = ''
    filters.status = 'all'
    filters.currency = ''
    visit({
        search: '',
        status: 'all',
        currency: '',
    })
}

function formatMoney(value, currency) {
    const amount = Number(value ?? 0)

    return new Intl.NumberFormat(undefined, {
        style: 'currency',
        currency: currency || 'INR',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(amount)
}

function formatDate(value) {
    if (!value) return 'No due date'

    const date = String(value).slice(0, 10)
    const [year, month, day] = date.split('-')

    return `${day}/${month}/${year}`
}

function paymentLabel(entry) {
    if (entry.payment_status === 'unpaid') return 'Unpaid'
    return 'Partially paid'
}
</script>

<template>
    <Head :title="`${heading} - ${unit.name}`" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-slate-950 px-4 py-6 text-slate-100 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-7xl space-y-6">
                <header class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <p class="text-sm font-medium text-cyan-400">Finance / Working capital</p>
                        <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                            {{ heading }}
                        </h1>
                        <p class="mt-2 max-w-2xl text-sm text-slate-400">
                            {{ description }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ unit.name }} · Clinic date: {{ formatDate(today) }}
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <a
                            :href="`/clinic/${unit.id}/finance`"
                            class="rounded-xl border border-slate-700 px-4 py-2.5 text-sm font-semibold text-slate-200 transition hover:bg-slate-800"
                        >
                            Finance dashboard
                        </a>
                        <a
                            :href="`/clinic/${unit.id}/finance/entries`"
                            class="rounded-xl border border-slate-700 px-4 py-2.5 text-sm font-semibold text-slate-200 transition hover:bg-slate-800"
                        >
                            All transactions
                        </a>
                    </div>
                </header>

                <section class="grid gap-3 sm:grid-cols-2">
                    <button
                        type="button"
                        @click="changeType('receivable')"
                        class="rounded-2xl border p-5 text-left transition"
                        :class="type === 'receivable'
                            ? 'border-cyan-400 bg-cyan-500/10'
                            : 'border-slate-800 bg-slate-900 hover:border-slate-600'"
                    >
                        <span class="text-sm font-medium text-slate-400">Money owed to the clinic</span>
                        <span class="mt-2 block text-xl font-bold text-white">Accounts receivable</span>
                        <span class="mt-1 block text-xs text-slate-500">Outstanding income</span>
                    </button>

                    <button
                        type="button"
                        @click="changeType('payable')"
                        class="rounded-2xl border p-5 text-left transition"
                        :class="type === 'payable'
                            ? 'border-amber-400 bg-amber-500/10'
                            : 'border-slate-800 bg-slate-900 hover:border-slate-600'"
                    >
                        <span class="text-sm font-medium text-slate-400">Money the clinic owes</span>
                        <span class="mt-2 block text-xl font-bold text-white">Accounts payable</span>
                        <span class="mt-1 block text-xs text-slate-500">Outstanding expenses</span>
                    </button>
                </section>

                <section class="space-y-3">
                    <div>
                        <h2 class="text-lg font-semibold text-white">Outstanding position by currency</h2>
                        <p class="mt-1 text-xs text-slate-500">
                            Summary includes all open items of this type, regardless of the table filters.
                        </p>
                    </div>

                    <div v-if="currencySummaries.length" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        <article
                            v-for="summary in currencySummaries"
                            :key="summary.currency"
                            class="rounded-2xl border border-slate-800 bg-slate-900 p-5"
                        >
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-semibold text-slate-300">
                                    {{ summary.currency }}
                                </span>
                                <span class="rounded-full bg-slate-800 px-2.5 py-1 text-xs text-slate-400">
                                    {{ summary.open_count }} open
                                </span>
                            </div>

                            <p class="mt-3 text-2xl font-bold text-white">
                                {{ formatMoney(summary.outstanding, summary.currency) }}
                            </p>
                            <p class="mt-1 text-xs text-slate-500">Total outstanding</p>

                            <div class="mt-4 flex items-center justify-between border-t border-slate-800 pt-3">
                                <span class="text-sm text-slate-400">Overdue</span>
                                <span class="text-sm font-semibold text-rose-400">
                                    {{ formatMoney(summary.overdue, summary.currency) }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ summary.overdue_count }} overdue item(s)
                            </p>
                        </article>
                    </div>

                    <div
                        v-else
                        class="rounded-2xl border border-slate-800 bg-slate-900 px-5 py-8 text-center"
                    >
                        <p class="font-semibold text-white">No outstanding balances</p>
                        <p class="mt-1 text-sm text-slate-400">
                            There are currently no open {{ type === 'receivable' ? 'receivables' : 'payables' }}.
                        </p>
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-800 bg-slate-900 p-5">
                    <div class="flex flex-col gap-4">
                        <div>
                            <h2 class="text-lg font-semibold text-white">Filter outstanding items</h2>
                            <p class="mt-1 text-sm text-slate-400">
                                Search by description, counterparty, or reference.
                            </p>
                        </div>

                        <form
                            class="grid gap-3 md:grid-cols-2 xl:grid-cols-4"
                            @submit.prevent="submitFilters"
                        >
                            <input
                                v-model="filters.search"
                                type="search"
                                placeholder="Search transactions..."
                                class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white placeholder:text-slate-500 focus:border-cyan-400 focus:outline-none"
                            />

                            <select
                                v-model="filters.status"
                                class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white focus:border-cyan-400 focus:outline-none"
                            >
                                <option value="all">All outstanding</option>
                                <option value="unpaid">Unpaid</option>
                                <option value="partially_paid">Partially paid</option>
                                <option value="overdue">Overdue</option>
                            </select>

                            <select
                                v-model="filters.currency"
                                class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white focus:border-cyan-400 focus:outline-none"
                            >
                                <option value="">All currencies</option>
                                <option
                                    v-for="summary in currencySummaries"
                                    :key="summary.currency"
                                    :value="summary.currency"
                                >
                                    {{ summary.currency }}
                                </option>
                            </select>

                            <div class="flex gap-2">
                                <button
                                    type="submit"
                                    class="flex-1 rounded-xl bg-cyan-500 px-4 py-3 text-sm font-bold text-slate-950 transition hover:bg-cyan-400"
                                >
                                    Apply filters
                                </button>
                                <button
                                    type="button"
                                    @click="clearFilters"
                                    class="rounded-xl border border-slate-700 px-4 py-3 text-sm font-semibold text-slate-300 transition hover:bg-slate-800"
                                >
                                    Clear
                                </button>
                            </div>
                        </form>
                    </div>
                </section>

                <section class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900">
                    <div class="flex flex-col gap-1 border-b border-slate-800 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="font-semibold text-white">Outstanding transactions</h2>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ entries.total }} open transaction(s) · Sorted by due date
                            </p>
                        </div>
                    </div>

                    <div v-if="entries.data.length" class="overflow-x-auto">
                        <table class="w-full min-w-[1050px] text-left text-sm">
                            <thead class="bg-slate-950/70 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-5 py-4 font-semibold">Transaction</th>
                                    <th class="px-5 py-4 font-semibold">Category</th>
                                    <th class="px-5 py-4 font-semibold">Due date</th>
                                    <th class="px-5 py-4 text-right font-semibold">Amount</th>
                                    <th class="px-5 py-4 text-right font-semibold">Paid</th>
                                    <th class="px-5 py-4 text-right font-semibold">Outstanding</th>
                                    <th class="px-5 py-4 font-semibold">Status</th>
                                    <th class="px-5 py-4 text-right font-semibold">Action</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-800">
                                <tr
                                    v-for="entry in entries.data"
                                    :key="entry.id"
                                    class="transition hover:bg-slate-800/40"
                                >
                                    <td class="px-5 py-4">
                                        <p class="font-semibold text-white">{{ entry.description }}</p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            {{ entry.counterparty || 'No counterparty' }}
                                            <span v-if="entry.reference"> · {{ entry.reference }}</span>
                                        </p>
                                    </td>
                                    <td class="px-5 py-4 text-slate-300">
                                        {{ entry.category?.name || 'Uncategorised' }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <span :class="entry.is_overdue ? 'text-rose-400' : 'text-slate-300'">
                                            {{ formatDate(entry.due_date) }}
                                        </span>
                                        <p v-if="entry.is_overdue" class="mt-1 text-xs text-rose-400">
                                            {{ entry.days_overdue }} day(s) overdue
                                        </p>
                                        <p v-else class="mt-1 text-xs text-slate-500">
                                            {{ entry.due_date ? 'Not overdue' : 'No due date set' }}
                                        </p>
                                    </td>
                                    <td class="px-5 py-4 text-right tabular-nums text-slate-300">
                                        {{ formatMoney(entry.amount, entry.currency) }}
                                    </td>
                                    <td class="px-5 py-4 text-right tabular-nums text-slate-300">
                                        {{ formatMoney(entry.total_paid, entry.currency) }}
                                    </td>
                                    <td class="px-5 py-4 text-right font-semibold tabular-nums text-white">
                                        {{ formatMoney(entry.outstanding, entry.currency) }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <span
                                            v-if="entry.is_overdue"
                                            class="rounded-full bg-rose-500/10 px-2.5 py-1 text-xs font-semibold text-rose-400"
                                        >
                                            Overdue
                                        </span>
                                        <span
                                            v-else
                                            class="rounded-full bg-amber-500/10 px-2.5 py-1 text-xs font-semibold text-amber-300"
                                        >
                                            {{ paymentLabel(entry) }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-right">
                                        <a
                                            :href="`/clinic/${unit.id}/finance/entries/${entry.id}`"
                                            class="inline-flex rounded-lg border border-cyan-500/40 px-3 py-2 text-xs font-semibold text-cyan-300 transition hover:bg-cyan-500/10"
                                        >
                                            View / Pay
                                        </a>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-else class="px-5 py-12 text-center">
                        <p class="font-semibold text-white">No matching outstanding transactions</p>
                        <p class="mt-1 text-sm text-slate-400">
                            Try changing the filters, or record a transaction with an outstanding balance.
                        </p>
                    </div>

                    <div
                        v-if="entries.links?.length > 3"
                        class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-800 px-5 py-4"
                    >
                        <p class="text-xs text-slate-500">
                            Showing {{ entries.from || 0 }}–{{ entries.to || 0 }} of {{ entries.total }}
                        </p>

                        <div class="flex flex-wrap gap-1">
                            <template v-for="(link, index) in entries.links" :key="index">
                                <span
                                    v-if="!link.url"
                                    class="rounded-lg border border-slate-800 px-3 py-2 text-xs text-slate-600"
                                    v-html="link.label"
                                />
                                <button
                                    v-else
                                    type="button"
                                    @click="router.get(link.url, {}, { preserveState: true, preserveScroll: true })"
                                    class="rounded-lg border px-3 py-2 text-xs transition"
                                    :class="link.active
                                        ? 'border-cyan-500 bg-cyan-500/10 text-cyan-300'
                                        : 'border-slate-700 text-slate-300 hover:bg-slate-800'"
                                    v-html="link.label"
                                />
                            </template>
                        </div>
                    </div>
                </section>

                <p class="text-xs leading-relaxed text-slate-500">
                    Balances are calculated from transactions and payments recorded in this clinic.
                    Overdue status uses the clinic's configured timezone. This screen does not connect
                    to banks, payment gateways, or external accounting systems.
                </p>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
