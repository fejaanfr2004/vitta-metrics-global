<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps({
    unit: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    today: { type: String, required: true },
});

const form = useForm({
    entry_type: 'income',
    category_id: '',
    description: '',
    counterparty: '',
    reference: '',
    amount: '',
    currency: 'INR',
    entry_date: props.today,
    due_date: '',
    notes: '',
});

const availableCategories = computed(() =>
    props.categories.filter(category => category.entry_type === form.entry_type)
);

function submit() {
    form.post(`/clinic/${props.unit.id}/finance/entries`, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Record Financial Transaction" />

    <div class="min-h-full space-y-6 bg-slate-950 p-4 text-slate-100 sm:p-6 lg:p-8">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.22em] text-cyan-400">
                    Financial management
                </p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                    Record transaction
                </h1>
                <p class="mt-1 text-sm text-slate-400">
                    Add an income or expense entry for {{ unit.name }}.
                </p>
            </div>

            <Link
                :href="`/clinic/${unit.id}/finance/entries`"
                class="rounded-xl border border-slate-700 px-4 py-2.5 text-sm font-medium text-slate-300 hover:bg-slate-800"
            >
                Back to transactions
            </Link>
        </div>

        <div
            v-if="!categories.length"
            class="rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-300"
        >
            No active financial categories are available. Create an income or expense category before recording a transaction.
            <Link
                :href="`/clinic/${unit.id}/finance/categories`"
                class="ml-1 font-semibold underline"
            >
                Manage categories
            </Link>
        </div>

        <form
            v-else
            @submit.prevent="submit"
            class="max-w-4xl space-y-6 rounded-2xl border border-slate-800 bg-slate-900/80 p-5 shadow-xl sm:p-7"
        >
            <section>
                <h2 class="font-semibold text-white">Transaction details</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Select the type first. Only matching active categories will be available.
                </p>

                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-300">
                            Transaction type *
                        </label>
                        <select
                            v-model="form.entry_type"
                            required
                            @change="form.category_id = ''"
                            class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white focus:border-cyan-500 focus:outline-none"
                        >
                            <option value="income">Income</option>
                            <option value="expense">Expense</option>
                        </select>
                        <p v-if="form.errors.entry_type" class="mt-1 text-xs text-rose-400">
                            {{ form.errors.entry_type }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-300">
                            Category *
                        </label>
                        <select
                            v-model="form.category_id"
                            required
                            class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white focus:border-cyan-500 focus:outline-none"
                        >
                            <option value="">Select a category</option>
                            <option
                                v-for="category in availableCategories"
                                :key="category.id"
                                :value="String(category.id)"
                            >
                                {{ category.parent ? `${category.parent.name} / ` : '' }}{{ category.name }}
                            </option>
                        </select>
                        <p v-if="form.errors.category_id" class="mt-1 text-xs text-rose-400">
                            {{ form.errors.category_id }}
                        </p>
                        <p v-if="!availableCategories.length" class="mt-1 text-xs text-amber-400">
                            No active {{ form.entry_type }} categories available.
                        </p>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-slate-300">
                            Description *
                        </label>
                        <input
                            v-model="form.description"
                            required
                            maxlength="500"
                            placeholder="e.g. Consultation payment or medical supplies"
                            class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white placeholder:text-slate-600 focus:border-cyan-500 focus:outline-none"
                        />
                        <p v-if="form.errors.description" class="mt-1 text-xs text-rose-400">
                            {{ form.errors.description }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-300">
                            Patient / Vendor / Counterparty
                        </label>
                        <input
                            v-model="form.counterparty"
                            maxlength="180"
                            placeholder="Optional"
                            class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white placeholder:text-slate-600 focus:border-cyan-500 focus:outline-none"
                        />
                        <p v-if="form.errors.counterparty" class="mt-1 text-xs text-rose-400">
                            {{ form.errors.counterparty }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-300">
                            Reference number
                        </label>
                        <input
                            v-model="form.reference"
                            maxlength="100"
                            placeholder="Invoice, receipt or internal reference"
                            class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white placeholder:text-slate-600 focus:border-cyan-500 focus:outline-none"
                        />
                        <p v-if="form.errors.reference" class="mt-1 text-xs text-rose-400">
                            {{ form.errors.reference }}
                        </p>
                    </div>
                </div>
            </section>

            <div class="border-t border-slate-800"></div>

            <section>
                <h2 class="font-semibold text-white">Amount and dates</h2>

                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-300">
                            Amount *
                        </label>
                        <input
                            v-model="form.amount"
                            type="number"
                            min="0.01"
                            max="999999999999.99"
                            step="0.01"
                            required
                            placeholder="0.00"
                            class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white placeholder:text-slate-600 focus:border-cyan-500 focus:outline-none"
                        />
                        <p v-if="form.errors.amount" class="mt-1 text-xs text-rose-400">
                            {{ form.errors.amount }}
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
                            pattern="[A-Z]{3}"
                            placeholder="INR"
                            class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-3 text-sm uppercase text-white placeholder:text-slate-600 focus:border-cyan-500 focus:outline-none"
                        />
                        <p class="mt-1 text-xs text-slate-500">
                            Enter a three-letter currency code, e.g. INR, USD, EUR.
                        </p>
                        <p v-if="form.errors.currency" class="mt-1 text-xs text-rose-400">
                            {{ form.errors.currency }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-300">
                            Transaction date *
                        </label>
                        <input
                            v-model="form.entry_date"
                            type="date"
                            required
                            class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white focus:border-cyan-500 focus:outline-none"
                        />
                        <p v-if="form.errors.entry_date" class="mt-1 text-xs text-rose-400">
                            {{ form.errors.entry_date }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-300">
                            Due date
                        </label>
                        <input
                            v-model="form.due_date"
                            type="date"
                            :min="form.entry_date"
                            class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white focus:border-cyan-500 focus:outline-none"
                        />
                        <p v-if="form.errors.due_date" class="mt-1 text-xs text-rose-400">
                            {{ form.errors.due_date }}
                        </p>
                    </div>
                </div>
            </section>

            <div class="border-t border-slate-800"></div>

            <section>
                <label class="mb-2 block text-sm font-medium text-slate-300">
                    Internal notes
                </label>
                <textarea
                    v-model="form.notes"
                    rows="4"
                    maxlength="5000"
                    placeholder="Optional internal notes..."
                    class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-3 text-sm text-white placeholder:text-slate-600 focus:border-cyan-500 focus:outline-none"
                ></textarea>
                <p v-if="form.errors.notes" class="mt-1 text-xs text-rose-400">
                    {{ form.errors.notes }}
                </p>
                <p class="mt-2 text-xs text-slate-500">
                    Notes are stored encrypted. The original transaction amount will remain unchanged when payments are recorded.
                </p>
            </section>

            <div class="flex flex-wrap justify-end gap-3 border-t border-slate-800 pt-5">
                <Link
                    :href="`/clinic/${unit.id}/finance/entries`"
                    class="rounded-xl border border-slate-700 px-5 py-3 text-sm font-medium text-slate-300 hover:bg-slate-800"
                >
                    Cancel
                </Link>

                <button
                    type="submit"
                    :disabled="form.processing || !availableCategories.length"
                    class="rounded-xl bg-cyan-500 px-6 py-3 text-sm font-semibold text-slate-950 transition hover:bg-cyan-400 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {{ form.processing ? 'Saving...' : 'Save transaction' }}
                </button>
            </div>
        </form>
    </div>
</template>
