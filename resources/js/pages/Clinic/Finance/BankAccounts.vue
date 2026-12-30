<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps({
    unit: { type: Object, required: true },
    accounts: { type: Array, default: () => [] },
    canManageBankAccounts: { type: Boolean, default: false },
});

const page = usePage();
const showForm = ref(false);
const editingId = ref(null);
const processing = ref(false);

const form = reactive({
    account_name: '',
    bank_name: '',
    account_holder_name: '',
    account_number: '',
    account_type: 'checking',
    currency: 'INR',
    opening_balance: '0.00',
});

const errors = computed(() => page.props.errors ?? {});

const activeAccounts = computed(() =>
    props.accounts.filter(account => account.is_active)
);

const inactiveAccounts = computed(() =>
    props.accounts.filter(account => !account.is_active)
);

const accountTypes = [
    { value: 'checking', label: 'Checking account' },
    { value: 'savings', label: 'Savings account' },
    { value: 'current', label: 'Current account' },
    { value: 'other', label: 'Other' },
];

function resetForm() {
    Object.assign(form, {
        account_name: '',
        bank_name: '',
        account_holder_name: '',
        account_number: '',
        account_type: 'checking',
        currency: 'INR',
        opening_balance: '0.00',
    });
}

function openCreate() {
    editingId.value = null;
    resetForm();
    showForm.value = true;
}

function openEdit(account) {
    editingId.value = account.id;

    Object.assign(form, {
        account_name: account.account_name,
        bank_name: account.bank_name,
        account_holder_name: account.account_holder_name ?? '',
        account_number: '',
        account_type: account.account_type,
        currency: account.currency,
        opening_balance: account.opening_balance,
    });

    showForm.value = true;
}

function saveAccount() {
    if (processing.value) return;

    processing.value = true;

    const payload = {
        account_name: form.account_name,
        bank_name: form.bank_name,
        account_holder_name: form.account_holder_name || null,
        account_type: form.account_type,
        currency: form.currency.toUpperCase(),
        opening_balance: form.opening_balance,
    };

    // An empty account number on edit means keep the existing number.
    if (!editingId.value || form.account_number.trim() !== '') {
        payload.account_number = form.account_number || null;
    }

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            showForm.value = false;
            editingId.value = null;
            resetForm();
        },
        onFinish: () => {
            processing.value = false;
        },
    };

    if (editingId.value) {
        router.put(
            `/clinic/${props.unit.id}/finance/bank-accounts/${editingId.value}`,
            payload,
            options
        );
    } else {
        router.post(
            `/clinic/${props.unit.id}/finance/bank-accounts`,
            payload,
            options
        );
    }
}

function toggleStatus(account) {
    const action = account.is_active ? 'deactivate' : 'activate';

    if (!window.confirm(
        `${action.charAt(0).toUpperCase() + action.slice(1)} "${account.account_name}"?`
    )) {
        return;
    }

    router.patch(
        `/clinic/${props.unit.id}/finance/bank-accounts/${account.id}/status`,
        {},
        { preserveScroll: true }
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

function accountTypeLabel(type) {
    return accountTypes.find(item => item.value === type)?.label ?? type;
}
</script>

<template>
    <Head title="Bank Accounts" />

    <div class="min-h-full space-y-6 bg-slate-950 p-4 text-slate-100 sm:p-6 lg:p-8">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.22em] text-cyan-400">
                    Financial management
                </p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                    Bank accounts
                </h1>
                <p class="mt-1 text-sm text-slate-400">
                    Manage bank account records for {{ unit.name }}.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <Link
                    :href="`/clinic/${unit.id}/finance`"
                    class="rounded-xl border border-slate-700 px-4 py-2.5 text-sm font-medium text-slate-300 transition hover:bg-slate-800"
                >
                    Back to Finance
                </Link>

                <button
                    v-if="canManageBankAccounts"
                    type="button"
                    @click="openCreate"
                    class="rounded-xl bg-cyan-500 px-4 py-2.5 text-sm font-semibold text-slate-950 transition hover:bg-cyan-400"
                >
                    + Add bank account
                </button>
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
            v-if="showForm && canManageBankAccounts"
            class="rounded-2xl border border-cyan-500/30 bg-slate-900 p-5 shadow-xl"
        >
            <div class="mb-5 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-white">
                        {{ editingId ? 'Edit bank account' : 'Add bank account' }}
                    </h2>
                    <p class="mt-1 text-xs text-slate-400">
                        Account numbers are encrypted and only their last four characters are displayed.
                    </p>
                </div>

                <button
                    type="button"
                    @click="showForm = false"
                    class="rounded-lg px-3 py-2 text-sm text-slate-400 hover:bg-slate-800 hover:text-white"
                >
                    Close
                </button>
            </div>

            <form @submit.prevent="saveAccount" class="space-y-4">
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-300">
                            Account display name *
                        </label>
                        <input
                            v-model="form.account_name"
                            required
                            maxlength="120"
                            placeholder="e.g. Main Operating Account"
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white outline-none focus:border-cyan-400"
                        />
                        <p v-if="errors.account_name" class="mt-1 text-xs text-rose-400">
                            {{ errors.account_name }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-300">
                            Bank name *
                        </label>
                        <input
                            v-model="form.bank_name"
                            required
                            maxlength="120"
                            placeholder="e.g. State Bank of India"
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white outline-none focus:border-cyan-400"
                        />
                        <p v-if="errors.bank_name" class="mt-1 text-xs text-rose-400">
                            {{ errors.bank_name }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-300">
                            Account holder
                        </label>
                        <input
                            v-model="form.account_holder_name"
                            maxlength="160"
                            placeholder="Account holder name"
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white outline-none focus:border-cyan-400"
                        />
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-300">
                            Account number
                        </label>
                        <input
                            v-model="form.account_number"
                            maxlength="40"
                            autocomplete="off"
                            placeholder="Enter account number"
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white outline-none focus:border-cyan-400"
                        />
                        <p v-if="errors.account_number" class="mt-1 text-xs text-rose-400">
                            {{ errors.account_number }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            <template v-if="editingId">
                                Leave blank to keep the existing account number.
                            </template>
                            <template v-else>
                                Optional. Stored encrypted.
                            </template>
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-300">
                            Account type *
                        </label>
                        <select
                            v-model="form.account_type"
                            required
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white outline-none focus:border-cyan-400"
                        >
                            <option
                                v-for="type in accountTypes"
                                :key="type.value"
                                :value="type.value"
                            >
                                {{ type.label }}
                            </option>
                        </select>
                        <p v-if="errors.account_type" class="mt-1 text-xs text-rose-400">
                            {{ errors.account_type }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-300">
                            Currency *
                        </label>
                        <input
                            v-model="form.currency"
                            required
                            minlength="3"
                            maxlength="3"
                            placeholder="INR"
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm uppercase text-white outline-none focus:border-cyan-400"
                        />
                        <p v-if="errors.currency" class="mt-1 text-xs text-rose-400">
                            {{ errors.currency }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            Use a three-letter currency code, such as INR, USD or EUR.
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-300">
                            Opening balance *
                        </label>
                        <input
                            v-model="form.opening_balance"
                            type="number"
                            step="0.01"
                            required
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white outline-none focus:border-cyan-400"
                        />
                        <p v-if="errors.opening_balance" class="mt-1 text-xs text-rose-400">
                            {{ errors.opening_balance }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            Enter a negative amount if the account starts overdrawn.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap justify-end gap-3 border-t border-slate-800 pt-4">
                    <button
                        type="button"
                        @click="showForm = false"
                        class="rounded-xl border border-slate-700 px-5 py-2.5 text-sm font-medium text-slate-300 hover:bg-slate-800"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        :disabled="processing"
                        class="rounded-xl bg-cyan-500 px-5 py-2.5 text-sm font-semibold text-slate-950 transition hover:bg-cyan-400 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ processing ? 'Saving...' : (editingId ? 'Save changes' : 'Create account') }}
                    </button>
                </div>
            </form>
        </section>

        <section class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Active accounts
                </p>
                <p class="mt-2 text-3xl font-bold text-emerald-300">
                    {{ activeAccounts.length }}
                </p>
            </div>

            <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Inactive accounts
                </p>
                <p class="mt-2 text-3xl font-bold text-slate-400">
                    {{ inactiveAccounts.length }}
                </p>
            </div>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-white">Active bank accounts</h2>
                <p class="mt-1 text-sm text-slate-400">
                    Opening balances are displayed in each account's own currency.
                </p>
            </div>

            <div
                v-if="activeAccounts.length"
                class="grid gap-4 xl:grid-cols-2"
            >
                <article
                    v-for="account in activeAccounts"
                    :key="account.id"
                    class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5 shadow-lg"
                >
                    <div class="flex flex-col justify-between gap-3 sm:flex-row">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-semibold text-white">
                                    {{ account.account_name }}
                                </h3>
                                <span class="rounded-full bg-emerald-500/10 px-2.5 py-1 text-[10px] font-semibold uppercase text-emerald-300">
                                    Active
                                </span>
                            </div>
                            <p class="mt-1 text-sm text-slate-400">
                                {{ account.bank_name }}
                            </p>
                        </div>

                        <p class="text-xs font-semibold uppercase tracking-wide text-cyan-300">
                            {{ account.currency }}
                        </p>
                    </div>

                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div>
                            <p class="text-xs text-slate-500">Account number</p>
                            <p class="mt-1 font-mono text-sm text-slate-200">
                                {{ account.masked_account_number }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">Account type</p>
                            <p class="mt-1 text-sm text-slate-200">
                                {{ accountTypeLabel(account.account_type) }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">Account holder</p>
                            <p class="mt-1 text-sm text-slate-200">
                                {{ account.account_holder_name || 'Not specified' }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">Opening balance</p>
                            <p class="mt-1 text-lg font-semibold text-white">
                                {{ money(account.opening_balance, account.currency) }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-800 pt-4">
                        <Link
                            :href="`/clinic/${unit.id}/finance/bank-accounts/${account.id}/statements`"
                            class="rounded-lg border border-cyan-500/40 px-3 py-2 text-xs font-semibold text-cyan-300 transition hover:bg-cyan-500/10"
                        >
                            View statements
                        </Link>
                        <template v-if="canManageBankAccounts">
                        <button
                            type="button"
                            @click="openEdit(account)"
                            class="rounded-lg border border-slate-700 px-3 py-2 text-xs font-semibold text-slate-300 transition hover:border-cyan-500 hover:text-cyan-300"
                        >
                            Edit account
                        </button>
                        <button
                            type="button"
                            @click="toggleStatus(account)"
                            class="rounded-lg border border-rose-900/60 px-3 py-2 text-xs font-semibold text-rose-300 transition hover:bg-rose-500/10"
                        >
                            Deactivate
                        </button>
                        </template>
                    </div>
                </article>
            </div>

            <div
                v-else
                class="rounded-2xl border border-dashed border-slate-700 bg-slate-900/50 px-5 py-12 text-center"
            >
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-slate-800 text-2xl text-cyan-300">
                    $
                </div>
                <h3 class="mt-4 font-semibold text-white">No active bank accounts</h3>
                <p class="mx-auto mt-1 max-w-md text-sm text-slate-400">
                    Add a bank account to begin organising your clinic's bank records.
                </p>
            </div>
        </section>

        <section v-if="inactiveAccounts.length" class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-300">Inactive accounts</h2>
                <p class="mt-1 text-sm text-slate-500">
                    These accounts are retained for historical records.
                </p>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900/60">
                <div
                    v-for="account in inactiveAccounts"
                    :key="account.id"
                    class="flex flex-col justify-between gap-3 border-b border-slate-800 p-4 last:border-b-0 sm:flex-row sm:items-center"
                >
                    <div>
                        <p class="font-medium text-slate-300">{{ account.account_name }}</p>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ account.bank_name }} · {{ account.masked_account_number }} · {{ account.currency }}
                        </p>
                    </div>

                    <button
                        v-if="canManageBankAccounts"
                        type="button"
                        @click="toggleStatus(account)"
                        class="rounded-lg border border-emerald-900/60 px-3 py-2 text-xs font-semibold text-emerald-300 transition hover:bg-emerald-500/10"
                    >
                        Reactivate
                    </button>
                </div>
            </div>
        </section>

        <p class="text-xs leading-relaxed text-slate-500">
            Bank accounts are currently managed as manual records. This feature does not connect
            to banks, retrieve live balances, or initiate transfers.
        </p>
    </div>
</template>
