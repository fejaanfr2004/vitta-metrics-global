<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps({
    unit: { type: Object, required: true },
    account: { type: Object, required: true },
    imports: { type: Array, default: () => [] },
    transactions: { type: Array, default: () => [] },
    canImportStatements: { type: Boolean, default: false },
    canReconcileStatements: { type: Boolean, default: false },
});

const page = usePage();
const selectedFile = ref(null);
const processing = ref(false);
const errors = computed(() => page.props.errors ?? {});

const unmatchedCount = computed(() =>
    props.transactions.filter(item => item.match_status === 'unmatched').length
);

const matchedCount = computed(() =>
    props.transactions.filter(item => item.match_status === 'matched').length
);

function uploadStatement() {
    if (!selectedFile.value || processing.value) return;

    const data = new FormData();
    data.append('statement', selectedFile.value);

    processing.value = true;

    router.post(
        `/clinic/${props.unit.id}/finance/bank-accounts/${props.account.id}/statements`,
        data,
        {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                selectedFile.value = null;
                const input = document.getElementById('statement-file');
                if (input) input.value = '';
            },
            onFinish: () => {
                processing.value = false;
            },
        }
    );
}

const matchingTransactionId = ref(null);

function confirmMatch(item, candidate) {
    if (matchingTransactionId.value !== null) return;

    const approved = window.confirm(
        `Match statement transaction #${item.id} with payment #${candidate.id}?`
    );

    if (!approved) return;

    matchingTransactionId.value = item.id;

    router.post(
        `/clinic/${props.unit.id}/finance/bank-accounts/${props.account.id}/statements/${item.id}/match`,
        { payment_id: candidate.id },
        {
            preserveScroll: true,
            onFinish: () => {
                matchingTransactionId.value = null;
            },
        }
    );
}

function undoMatch(item) {
    if (matchingTransactionId.value !== null) return;

    const approved = window.confirm(
        `Remove the reconciliation link for statement transaction #${item.id}? The payment itself will not be changed.`
    );

    if (!approved) return;

    matchingTransactionId.value = item.id;

    router.delete(
        `/clinic/${props.unit.id}/finance/bank-accounts/${props.account.id}/statements/${item.id}/match`,
        {
            preserveScroll: true,
            onFinish: () => {
                matchingTransactionId.value = null;
            },
        }
    );
}

function money(amount) {
    const value = Number.parseFloat(amount ?? '0');

    try {
        return new Intl.NumberFormat(undefined, {
            style: 'currency',
            currency: props.account.currency,
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(Number.isFinite(value) ? value : 0);
    } catch {
        return `${props.account.currency} ${(Number.isFinite(value) ? value : 0).toFixed(2)}`;
    }
}

function statusLabel(status) {
    return status.replaceAll('_', ' ');
}

function statusClass(status) {
    if (status === 'matched' || status === 'completed') {
        return 'bg-emerald-500/10 text-emerald-300';
    }

    if (status === 'completed_with_errors') {
        return 'bg-amber-500/10 text-amber-300';
    }

    return 'bg-slate-700/70 text-slate-300';
}

function downloadTemplate() {
    const csv = [
        'date,description,reference,debit,credit',
        '2026-12-29,Clinic rent payment,RENT-001,15000.00,',
        '2026-12-29,Patient payment,INV-1001,,2500.00',
    ].join('\n');

    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const anchor = document.createElement('a');

    anchor.href = url;
    anchor.download = 'bank-statement-template.csv';
    anchor.click();

    URL.revokeObjectURL(url);
}
</script>

<template>
    <Head :title="`Statements - ${account.account_name}`" />

    <div class="min-h-full space-y-6 bg-slate-950 p-4 text-slate-100 sm:p-6 lg:p-8">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.22em] text-cyan-400">
                    Financial management
                </p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                    Bank statements
                </h1>
                <p class="mt-1 text-sm text-slate-400">
                    {{ account.account_name }} · {{ account.bank_name }} · {{ account.currency }}
                </p>
                <p class="mt-1 font-mono text-xs text-slate-500">
                    {{ account.masked_account_number }}
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <Link
                    :href="`/clinic/${unit.id}/finance/bank-accounts`"
                    class="rounded-xl border border-slate-700 px-4 py-2.5 text-sm font-medium text-slate-300 transition hover:bg-slate-800"
                >
                    Back to bank accounts
                </Link>
                <Link
                    :href="`/clinic/${unit.id}/finance`"
                    class="rounded-xl border border-slate-700 px-4 py-2.5 text-sm font-medium text-slate-300 transition hover:bg-slate-800"
                >
                    Finance dashboard
                </Link>
            </div>
        </div>

        <div
            v-if="page.props.flash?.success"
            class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300"
        >
            {{ page.props.flash.success }}
        </div>

        <div
            v-if="page.props.flash?.error"
            class="rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-300"
        >
            {{ page.props.flash.error }}
        </div>

        <section
            v-if="canImportStatements && account.is_active"
            class="rounded-2xl border border-cyan-500/30 bg-slate-900 p-5 shadow-xl"
        >
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                <div>
                    <h2 class="text-lg font-semibold text-white">Import a bank statement</h2>
                    <p class="mt-1 text-sm text-slate-400">
                        Upload a CSV file exported from your bank.
                    </p>
                </div>

                <button
                    type="button"
                    @click="downloadTemplate"
                    class="self-start rounded-lg border border-slate-700 px-3 py-2 text-xs font-semibold text-cyan-300 transition hover:bg-slate-800"
                >
                    Download CSV template
                </button>
            </div>

            <form @submit.prevent="uploadStatement" class="mt-5 space-y-4">
                <div>
                    <label for="statement-file" class="mb-2 block text-sm font-medium text-slate-300">
                        CSV statement file
                    </label>
                    <input
                        id="statement-file"
                        type="file"
                        accept=".csv,.txt,text/csv"
                        required
                        @change="selectedFile = $event.target.files?.[0] ?? null"
                        class="block w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-slate-300 file:mr-4 file:rounded-lg file:border-0 file:bg-cyan-500 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-slate-950 hover:file:bg-cyan-400"
                    />
                    <p v-if="errors.statement" class="mt-2 text-xs text-rose-400">
                        {{ errors.statement }}
                    </p>
                    <p class="mt-2 text-xs text-slate-500">
                        CSV or TXT · Maximum 5 MB · Maximum 5,000 transaction rows.
                    </p>
                </div>

                <div class="rounded-xl border border-slate-800 bg-slate-950/70 p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">
                        Required CSV columns
                    </p>
                    <code class="mt-2 block overflow-x-auto text-xs text-cyan-300">
                        date,description,reference,debit,credit
                    </code>
                    <p class="mt-2 text-xs leading-relaxed text-slate-500">
                        Dates must use YYYY-MM-DD. Enter a positive amount in either debit
                        or credit, not both. Leave the other amount blank.
                    </p>
                </div>

                <button
                    type="submit"
                    :disabled="!selectedFile || processing"
                    class="rounded-xl bg-cyan-500 px-5 py-2.5 text-sm font-semibold text-slate-950 transition hover:bg-cyan-400 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {{ processing ? 'Importing statement...' : 'Upload and import CSV' }}
                </button>
            </form>
        </section>

        <section
            v-else-if="!account.is_active"
            class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm text-amber-300"
        >
            This bank account is inactive. Statement uploads are disabled.
        </section>

        <section
            v-else
            class="rounded-xl border border-slate-800 bg-slate-900 p-4 text-sm text-slate-400"
        >
            You have view-only access. A user with bank statement import permission must upload statements.
        </section>

        <section class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Imported files
                </p>
                <p class="mt-2 text-3xl font-bold text-white">{{ imports.length }}</p>
            </div>

            <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Unmatched transactions
                </p>
                <p class="mt-2 text-3xl font-bold text-amber-300">{{ unmatchedCount }}</p>
                <p class="mt-1 text-xs text-slate-500">Among the latest 100 transactions</p>
            </div>

            <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Matched transactions
                </p>
                <p class="mt-2 text-3xl font-bold text-emerald-300">{{ matchedCount }}</p>
                <p class="mt-1 text-xs text-slate-500">Among the latest 100 transactions</p>
            </div>
        </section>

        <section class="space-y-3">
            <div>
                <h2 class="text-lg font-semibold text-white">Import history</h2>
                <p class="mt-1 text-sm text-slate-400">
                    The latest 30 statement imports for this account.
                </p>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-slate-800 bg-slate-900">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="bg-slate-950/70 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">File</th>
                            <th class="px-4 py-3">Imported</th>
                            <th class="px-4 py-3">Duplicates</th>
                            <th class="px-4 py-3">Invalid</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Imported by</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        <tr v-for="item in imports" :key="item.id">
                            <td class="px-4 py-3 font-medium text-slate-200">{{ item.filename }}</td>
                            <td class="px-4 py-3 text-emerald-300">{{ item.imported_rows }}</td>
                            <td class="px-4 py-3 text-amber-300">{{ item.duplicate_rows }}</td>
                            <td class="px-4 py-3 text-rose-300">{{ item.failed_rows }}</td>
                            <td class="px-4 py-3">
                                <span :class="['rounded-full px-2.5 py-1 text-xs font-semibold capitalize', statusClass(item.status)]">
                                    {{ statusLabel(item.status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-400">{{ item.imported_by || '—' }}</td>
                        </tr>
                        <tr v-if="imports.length === 0">
                            <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                                No statements have been imported for this account.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="space-y-3">
            <div>
                <h2 class="text-lg font-semibold text-white">Statement transactions</h2>
                <p class="mt-1 text-sm text-slate-400">
                    Review suggested bank-transfer payments and confirm each reconciliation manually.
                </p>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-slate-800 bg-slate-900">
                <table class="w-full min-w-[1250px] text-left text-sm">
                    <thead class="bg-slate-950/70 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Description</th>
                            <th class="px-4 py-3">Reference</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3 text-right">Amount</th>
                            <th class="px-4 py-3">Match status</th>
                            <th class="px-4 py-3">Reconciliation review</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        <tr v-for="item in transactions" :key="item.id">
                            <td class="whitespace-nowrap px-4 py-3 text-slate-300">
                                {{ item.transaction_date }}
                            </td>
                            <td class="max-w-sm px-4 py-3 text-slate-200">
                                {{ item.description }}
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-400">
                                {{ item.reference || '—' }}
                            </td>
                            <td class="px-4 py-3">
                                <span :class="item.transaction_type === 'credit' ? 'text-emerald-300' : 'text-rose-300'">
                                    {{ item.transaction_type }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-white">
                                {{ money(item.amount) }}
                            </td>
                            <td class="px-4 py-3">
                                <span :class="['rounded-full px-2.5 py-1 text-xs font-semibold capitalize', statusClass(item.match_status)]">
                                    {{ statusLabel(item.match_status) }}
                                </span>
                            </td>
                            <td class="min-w-[300px] px-4 py-3">
                                <div v-if="item.match_status === 'matched' && item.matched_payment">
                                    <p class="font-semibold text-emerald-300">
                                        Payment #{{ item.matched_payment.id }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ item.matched_payment.entry_description || 'Financial payment' }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ item.matched_payment.paid_on }} · {{ money(item.matched_payment.amount) }}
                                    </p>
                                    <p v-if="item.matched_by" class="mt-1 text-xs text-slate-500">
                                        Matched by {{ item.matched_by }}
                                        <span v-if="item.matched_at"> · {{ item.matched_at }}</span>
                                    </p>
                                    <button
                                        v-if="canReconcileStatements"
                                        type="button"
                                        :disabled="matchingTransactionId !== null"
                                        class="mt-3 rounded-lg border border-rose-500/30 px-3 py-2 text-xs font-semibold text-rose-300 hover:bg-rose-500/10 disabled:opacity-50"
                                        @click="undoMatch(item)"
                                    >
                                        {{ matchingTransactionId === item.id ? 'Processing...' : 'Undo match' }}
                                    </button>
                                </div>

                                <div v-else-if="item.candidates?.length">
                                    <p class="mb-2 text-xs font-semibold text-cyan-300">
                                        {{ item.candidates.length }} possible payment(s)
                                    </p>
                                    <div
                                        v-for="candidate in item.candidates"
                                        :key="candidate.id"
                                        class="mb-2 rounded-lg border border-slate-700 bg-slate-950/60 p-3"
                                    >
                                        <p class="font-medium text-slate-200">
                                            Payment #{{ candidate.id }}
                                            <span class="text-cyan-300">{{ money(candidate.amount) }}</span>
                                        </p>
                                        <p class="mt-1 text-xs text-slate-400">
                                            {{ candidate.entry_description || 'Financial entry' }}
                                        </p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            {{ candidate.paid_on }}
                                            <span v-if="candidate.reference"> · Ref: {{ candidate.reference }}</span>
                                        </p>
                                        <button
                                            v-if="canReconcileStatements"
                                            type="button"
                                            :disabled="matchingTransactionId !== null"
                                            class="mt-2 rounded-lg bg-cyan-500/10 px-3 py-2 text-xs font-semibold text-cyan-300 hover:bg-cyan-500/20 disabled:opacity-50"
                                            @click="confirmMatch(item, candidate)"
                                        >
                                            {{ matchingTransactionId === item.id ? 'Processing...' : 'Confirm match' }}
                                        </button>
                                    </div>
                                </div>

                                <div v-else>
                                    <p class="text-xs text-slate-500">
                                        {{ item.match_status === 'matched'
                                            ? 'Matched payment details unavailable.'
                                            : 'No exact payment candidates found.' }}
                                    </p>
                                    <p
                                        v-if="item.match_status === 'unmatched' && !canReconcileStatements"
                                        class="mt-1 text-xs text-slate-600"
                                    >
                                        Reconciliation permission required to confirm a match.
                                    </p>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="transactions.length === 0">
                            <td colspan="7" class="px-4 py-10 text-center text-slate-500">
                                No statement transactions yet. Import a CSV to get started.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <p class="text-xs leading-relaxed text-slate-500">
            Statement imports are records for reconciliation. They do not create payments,
            change financial entries, initiate transfers, or connect to your bank.
        </p>
    </div>
</template>
