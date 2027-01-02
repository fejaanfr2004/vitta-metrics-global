<script setup>
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

const props = defineProps({
    unit: {
        type: Object,
        required: true,
    },
    entry: {
        type: Object,
        required: true,
    },
    payments: {
        type: Array,
        default: () => [],
    },
    canRecordPayments: {
        type: Boolean,
        default: false,
    },
    canEditPayments: {
        type: Boolean,
        default: false,
    },
    today: {
        type: String,
        required: true,
    },
})

const form = useForm({
    amount: '',
    paid_on: props.today,
    payment_method: 'cash',
    reference: '',
    notes: '',
})

const paymentUrl = computed(
    () => `/clinic/${props.unit.id}/finance/entries/${props.entry.id}/payments`
)

const indexUrl = computed(
    () => `/clinic/${props.unit.id}/finance/entries`
)

const editingPayment = ref(null)

const editForm = useForm({
    paid_on: '',
    payment_method: 'cash',
    reference: '',
    notes: '',
})

const startEditingPayment = (payment) => {
    if (payment.is_reconciled) return

    editingPayment.value = payment.id
    editForm.clearErrors()
    editForm.paid_on = payment.paid_on || ''
    editForm.payment_method = payment.payment_method || 'cash'
    editForm.reference = payment.reference || ''
    editForm.notes = payment.notes || ''
}

const cancelEditingPayment = () => {
    editingPayment.value = null
    editForm.reset()
    editForm.clearErrors()
}

const submitPaymentUpdate = (payment) => {
    editForm.put(
        `${paymentUrl.value}/${payment.id}`,
        {
            preserveScroll: true,
            onSuccess: () => cancelEditingPayment(),
        }
    )
}

const formatMoney = (amount) => {
    const value = Number(amount || 0)

    try {
        return new Intl.NumberFormat(undefined, {
            style: 'currency',
            currency: props.entry.currency,
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(value)
    } catch {
        return `${props.entry.currency} ${value.toFixed(2)}`
    }
}

const formatDate = (date) => {
    if (!date) return '—'

    return new Intl.DateTimeFormat(undefined, {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        timeZone: 'UTC',
    }).format(new Date(`${date}T00:00:00Z`))
}

const statusLabel = computed(() => {
    if (props.entry.payment_status === 'paid') return 'Fully paid'
    if (props.entry.payment_status === 'partially_paid') return 'Partially paid'
    return 'Unpaid'
})

const submitPayment = () => {
    form.post(paymentUrl.value, {
        preserveScroll: true,
        onSuccess: () => form.reset(
            'amount',
            'payment_method',
            'reference',
            'notes'
        ),
    })
}
</script>

<template>
    <Head title="Transaction details" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-slate-950 px-4 py-8 text-slate-100 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-7xl space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <Link
                            :href="indexUrl"
                            class="text-sm font-medium text-amber-400 hover:text-amber-300"
                        >
                            ← Back to transactions
                        </Link>

                        <h1 class="mt-3 text-2xl font-bold tracking-tight">
                            Transaction details
                        </h1>

                        <p class="mt-1 text-sm text-slate-400">
                            {{ unit.name }}
                        </p>
                    </div>

                    <span
                        class="rounded-full px-3 py-1.5 text-xs font-semibold"
                        :class="entry.entry_type === 'income'
                            ? 'bg-emerald-500/10 text-emerald-400'
                            : 'bg-rose-500/10 text-rose-400'"
                    >
                        {{ entry.entry_type === 'income' ? 'Income' : 'Expense' }}
                    </span>
                </div>

                <section class="rounded-2xl border border-slate-800 bg-slate-900 p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <p class="text-sm text-slate-400">Description</p>
                            <h2 class="mt-1 text-xl font-semibold text-white">
                                {{ entry.description }}
                            </h2>
                            <p class="mt-2 text-sm text-slate-400">
                                {{ entry.counterparty || 'No counterparty recorded' }}
                            </p>
                        </div>

                        <span
                            class="rounded-full px-3 py-1 text-xs font-semibold"
                            :class="entry.payment_status === 'paid'
                                ? 'bg-emerald-500/10 text-emerald-400'
                                : entry.payment_status === 'partially_paid'
                                    ? 'bg-amber-500/10 text-amber-400'
                                    : 'bg-rose-500/10 text-rose-400'"
                        >
                            {{ statusLabel }}
                        </span>
                    </div>

                    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="rounded-xl border border-slate-800 bg-slate-950 p-4">
                            <p class="text-xs text-slate-400">Original amount</p>
                            <p class="mt-2 text-xl font-bold text-white">
                                {{ formatMoney(entry.amount) }}
                            </p>
                        </div>

                        <div class="rounded-xl border border-slate-800 bg-slate-950 p-4">
                            <p class="text-xs text-slate-400">Total paid</p>
                            <p class="mt-2 text-xl font-bold text-emerald-400">
                                {{ formatMoney(entry.total_paid) }}
                            </p>
                        </div>

                        <div class="rounded-xl border border-slate-800 bg-slate-950 p-4">
                            <p class="text-xs text-slate-400">Outstanding balance</p>
                            <p class="mt-2 text-xl font-bold text-amber-400">
                                {{ formatMoney(entry.outstanding) }}
                            </p>
                        </div>

                        <div class="rounded-xl border border-slate-800 bg-slate-950 p-4">
                            <p class="text-xs text-slate-400">Category</p>
                            <p class="mt-2 text-base font-semibold text-white">
                                {{ entry.category || 'Uncategorised' }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-6 grid gap-4 border-t border-slate-800 pt-5 text-sm sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <p class="text-slate-500">Transaction date</p>
                            <p class="mt-1 text-slate-200">{{ formatDate(entry.entry_date) }}</p>
                        </div>
                        <div>
                            <p class="text-slate-500">Due date</p>
                            <p class="mt-1 text-slate-200">{{ formatDate(entry.due_date) }}</p>
                        </div>
                        <div>
                            <p class="text-slate-500">Reference</p>
                            <p class="mt-1 text-slate-200">{{ entry.reference || '—' }}</p>
                        </div>
                        <div>
                            <p class="text-slate-500">Created by</p>
                            <p class="mt-1 text-slate-200">{{ entry.creator || '—' }}</p>
                        </div>
                    </div>
                </section>

                <div class="grid items-start gap-6 lg:grid-cols-5">
                    <section class="rounded-2xl border border-slate-800 bg-slate-900 p-6 lg:col-span-3">
                        <h2 class="text-lg font-semibold text-white">
                            Payment history
                        </h2>
                        <p class="mt-1 text-sm text-slate-400">
                            Recorded payments for this transaction.
                        </p>

                        <div v-if="payments.length" class="mt-5 space-y-3">
                            <article
                                v-for="payment in payments"
                                :key="payment.id"
                                class="rounded-xl border border-slate-800 bg-slate-950 p-4"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p class="font-semibold text-emerald-400">
                                            {{ formatMoney(payment.amount) }}
                                        </p>
                                        <p class="mt-1 text-xs text-slate-400">
                                            {{ formatDate(payment.paid_on) }}
                                            <span v-if="payment.payment_method">
                                                · {{ payment.payment_method.replace('_', ' ') }}
                                            </span>
                                        </p>
                                    </div>
                                    <span class="text-xs text-slate-500">
                                        {{ payment.recorder || 'Unknown user' }}
                                    </span>
                                </div>

                                <p v-if="payment.reference" class="mt-3 text-xs text-slate-400">
                                    Reference: {{ payment.reference }}
                                </p>
                                <p v-if="payment.notes" class="mt-2 whitespace-pre-wrap text-sm text-slate-300">
                                    {{ payment.notes }}
                                </p>

                                <div class="mt-4 flex flex-wrap items-center gap-3">
                                    <button
                                        v-if="canEditPayments && !payment.is_reconciled && editingPayment !== payment.id"
                                        type="button"
                                        @click="startEditingPayment(payment)"
                                        class="rounded-lg border border-amber-400/40 px-3 py-2 text-xs font-semibold text-amber-300 hover:bg-amber-400/10"
                                    >
                                        Edit payment details
                                    </button>

                                    <span
                                        v-if="payment.is_reconciled"
                                        class="text-xs text-emerald-400"
                                    >
                                        Reconciled — editing locked
                                    </span>
                                </div>

                                <form
                                    v-if="editingPayment === payment.id"
                                    class="mt-4 space-y-3 rounded-xl border border-amber-400/30 bg-slate-900 p-4"
                                    @submit.prevent="submitPaymentUpdate(payment)"
                                >
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-300">
                                            Payment amount (unchangeable)
                                        </label>
                                        <input
                                            :value="formatMoney(payment.amount)"
                                            type="text"
                                            disabled
                                            class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-400"
                                        />
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-300">Payment date</label>
                                        <input
                                            v-model="editForm.paid_on"
                                            type="date"
                                            required
                                            :max="today"
                                            class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-white"
                                        />
                                        <p v-if="editForm.errors.paid_on" class="text-xs text-rose-400">
                                            {{ editForm.errors.paid_on }}
                                        </p>
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-300">Payment method</label>
                                        <select
                                            v-model="editForm.payment_method"
                                            class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-white"
                                        >
                                            <option value="cash">Cash</option>
                                            <option value="card">Card</option>
                                            <option value="bank_transfer">Bank transfer</option>
                                            <option value="cheque">Cheque</option>
                                            <option value="other">Other</option>
                                        </select>
                                        <p v-if="editForm.errors.payment_method" class="text-xs text-rose-400">
                                            {{ editForm.errors.payment_method }}
                                        </p>
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-300">Payment reference</label>
                                        <input
                                            v-model="editForm.reference"
                                            type="text"
                                            maxlength="100"
                                            class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-white"
                                        />
                                        <p v-if="editForm.errors.reference" class="text-xs text-rose-400">
                                            {{ editForm.errors.reference }}
                                        </p>
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-300">Notes</label>
                                        <textarea
                                            v-model="editForm.notes"
                                            rows="2"
                                            maxlength="5000"
                                            class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-white"
                                        />
                                        <p v-if="editForm.errors.notes" class="text-xs text-rose-400">
                                            {{ editForm.errors.notes }}
                                        </p>
                                    </div>

                                    <p v-if="editForm.errors.payment" class="text-sm text-rose-400">
                                        {{ editForm.errors.payment }}
                                    </p>

                                    <div class="flex flex-wrap gap-2">
                                        <button
                                            type="submit"
                                            :disabled="editForm.processing"
                                            class="rounded-lg bg-amber-400 px-4 py-2 text-sm font-semibold text-slate-950 disabled:opacity-50"
                                        >
                                            {{ editForm.processing ? 'Saving...' : 'Save changes' }}
                                        </button>
                                        <button
                                            type="button"
                                            @click="cancelEditingPayment"
                                            class="rounded-lg border border-slate-700 px-4 py-2 text-sm text-slate-300"
                                        >
                                            Cancel
                                        </button>
                                    </div>
                                </form>
                            </article>
                        </div>

                        <div
                            v-else
                            class="mt-5 rounded-xl border border-dashed border-slate-700 p-8 text-center"
                        >
                            <p class="font-medium text-slate-300">No payments recorded yet</p>
                            <p class="mt-1 text-sm text-slate-500">
                                Payments will appear here after they are recorded.
                            </p>
                        </div>
                    </section>

                    <section
                        v-if="canRecordPayments"
                        class="rounded-2xl border border-slate-800 bg-slate-900 p-6 lg:col-span-2"
                    >
                        <h2 class="text-lg font-semibold text-white">
                            Record a payment
                        </h2>
                        <p class="mt-1 text-sm text-slate-400">
                            Remaining balance:
                            <span class="font-semibold text-amber-400">
                                {{ formatMoney(entry.outstanding) }}
                            </span>
                        </p>

                        <form class="mt-5 space-y-4" @submit.prevent="submitPayment">
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-slate-300">
                                    Payment amount ({{ entry.currency }})
                                </label>
                                <input
                                    v-model="form.amount"
                                    type="number"
                                    min="0.01"
                                    step="0.01"
                                    :max="entry.outstanding"
                                    placeholder="Enter payment amount"
                                    class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-white outline-none focus:border-amber-400"
                                />
                                <p v-if="form.errors.amount" class="mt-1 text-xs text-rose-400">
                                    {{ form.errors.amount }}
                                </p>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-slate-300">
                                    Payment date
                                </label>
                                <input
                                    v-model="form.paid_on"
                                    type="date"
                                    :max="today"
                                    class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-white outline-none focus:border-amber-400"
                                />
                                <p v-if="form.errors.paid_on" class="mt-1 text-xs text-rose-400">
                                    {{ form.errors.paid_on }}
                                </p>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-slate-300">
                                    Payment method
                                </label>
                                <select
                                    v-model="form.payment_method"
                                    class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-white outline-none focus:border-amber-400"
                                >
                                    <option value="cash">Cash</option>
                                    <option value="card">Card</option>
                                    <option value="bank_transfer">Bank transfer</option>
                                    <option value="cheque">Cheque</option>
                                    <option value="other">Other</option>
                                </select>
                                <p v-if="form.errors.payment_method" class="mt-1 text-xs text-rose-400">
                                    {{ form.errors.payment_method }}
                                </p>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-slate-300">
                                    Payment reference (optional)
                                </label>
                                <input
                                    v-model="form.reference"
                                    type="text"
                                    maxlength="100"
                                    placeholder="Receipt or reference number"
                                    class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-white outline-none focus:border-amber-400"
                                />
                                <p v-if="form.errors.reference" class="mt-1 text-xs text-rose-400">
                                    {{ form.errors.reference }}
                                </p>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-slate-300">
                                    Notes (optional)
                                </label>
                                <textarea
                                    v-model="form.notes"
                                    rows="3"
                                    maxlength="5000"
                                    placeholder="Additional payment details"
                                    class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-white outline-none focus:border-amber-400"
                                />
                                <p v-if="form.errors.notes" class="mt-1 text-xs text-rose-400">
                                    {{ form.errors.notes }}
                                </p>
                            </div>

                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="w-full rounded-lg bg-amber-400 px-4 py-3 font-semibold text-slate-950 transition hover:bg-amber-300 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {{ form.processing ? 'Recording payment...' : 'Record payment' }}
                            </button>
                        </form>
                    </section>

                    <section
                        v-else
                        class="rounded-2xl border border-slate-800 bg-slate-900 p-6 lg:col-span-2"
                    >
                        <h2 class="text-lg font-semibold text-white">Payment recording</h2>
                        <p class="mt-2 text-sm text-slate-400">
                            <template v-if="Number(entry.outstanding) <= 0">
                                This transaction has been fully paid.
                            </template>
                            <template v-else>
                                You do not have permission to record payments for this clinic.
                            </template>
                        </p>
                    </section>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
