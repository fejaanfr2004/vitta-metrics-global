<script setup>
import { Head, router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import AuthenticatedLayout from '../../../layouts/AuthenticatedLayout.vue';

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps({
    unit: Object,
    campaigns: Array,
    performance: Array,
    expenses: Array,
    revenues: Array,
    canManageSpend: Boolean,
});

const expenseOpen = ref(false);
const revenueOpen = ref(false);
const processing = ref(false);

const expenseForm = reactive({
    crm_campaign_id: '',
    source: '',
    amount: '',
    currency: 'INR',
    spent_on: new Date().toISOString().slice(0, 10),
    notes: '',
});

const revenueForm = reactive({
    crm_campaign_id: '',
    amount: '',
    currency: 'INR',
    received_on: new Date().toISOString().slice(0, 10),
    notes: '',
});

function saveExpense() {
    if (processing.value) return;
    processing.value = true;

    router.post(`/clinic/${props.unit.id}/crm/marketing/performance/expenses`, {
        ...expenseForm,
        crm_campaign_id: expenseForm.crm_campaign_id || null,
        source: expenseForm.source || null,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            expenseOpen.value = false;
            Object.assign(expenseForm, {
                crm_campaign_id: '', source: '', amount: '',
                currency: 'INR', notes: '',
                spent_on: new Date().toISOString().slice(0, 10),
            });
        },
        onFinish: () => processing.value = false,
    });
}

function saveRevenue() {
    if (processing.value) return;
    processing.value = true;

    router.post(`/clinic/${props.unit.id}/crm/marketing/performance/revenues`, revenueForm, {
        preserveScroll: true,
        onSuccess: () => {
            revenueOpen.value = false;
            Object.assign(revenueForm, {
                crm_campaign_id: '', amount: '', currency: 'INR',
                notes: '', received_on: new Date().toISOString().slice(0, 10),
            });
        },
        onFinish: () => processing.value = false,
    });
}

function money(value, currency) {
    return new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: currency || 'INR',
        maximumFractionDigits: 2,
    }).format(Number(value || 0));
}

function date(value) {
    if (!value) return '—';
    return new Intl.DateTimeFormat('en-IN', { dateStyle: 'medium' }).format(new Date(value));
}
</script>

<template>
    <Head title="Marketing Performance & ROI" />

    <main class="min-h-screen bg-slate-100 px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-7">
            <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-teal-700">
                        Patient relationship management
                    </p>
                    <h1 class="mt-2 text-3xl font-bold text-slate-900">
                        Marketing Performance
                    </h1>
                    <p class="mt-2 text-sm text-slate-500">
                        {{ unit.name }} · Campaign acquisition cost and return tracking
                    </p>
                </div>
                <a :href="`/clinic/${unit.id}/crm`"
                   class="rounded-xl border border-slate-300 bg-white px-4 py-3 text-center text-sm font-semibold text-slate-700">
                    Back to Patient CRM
                </a>
            </header>

            <section class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <p class="font-bold">Revenue and ROI data limitation</p>
                <p class="mt-1">
                    Revenue entered here is a manual campaign attribution, not verified billing data.
                    Actual invoice and payment integration will be required for automated financial ROI.
                    Expenses and revenue are compared only within the same currency.
                </p>
            </section>

            <section class="grid gap-4 sm:grid-cols-3">
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Acquisition campaigns</p>
                    <p class="mt-2 text-3xl font-bold text-slate-900">{{ campaigns.length }}</p>
                </article>
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Attributed leads</p>
                    <p class="mt-2 text-3xl font-bold text-slate-900">
                        {{ performance.reduce((total, item) => total + item.lead_count, 0) }}
                    </p>
                </article>
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Converted patients</p>
                    <p class="mt-2 text-3xl font-bold text-slate-900">
                        {{ performance.reduce((total, item) => total + item.converted_count, 0) }}
                    </p>
                </article>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col justify-between gap-3 border-b border-slate-200 p-5 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="font-bold text-slate-900">Campaign performance</h2>
                        <p class="mt-1 text-sm text-slate-500">Lead attribution, conversion and campaign financials.</p>
                    </div>
                    <div v-if="canManageSpend" class="flex flex-wrap gap-2">
                        <button @click="expenseOpen = true" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">
                            Record expense
                        </button>
                        <button @click="revenueOpen = true" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">
                            Record revenue
                        </button>
                    </div>
                </div>

                <div v-if="performance.length" class="divide-y divide-slate-100">
                    <article v-for="campaign in performance" :key="campaign.id" class="space-y-3 p-5">
                        <div class="flex flex-col justify-between gap-2 sm:flex-row">
                            <div>
                                <h3 class="font-bold text-slate-900">{{ campaign.name }}</h3>
                                <p class="text-xs text-slate-500">{{ campaign.channel }} · {{ campaign.status }}</p>
                            </div>
                            <div class="flex gap-5 text-sm">
                                <div><span class="text-slate-500">Leads</span><p class="font-bold">{{ campaign.lead_count }}</p></div>
                                <div><span class="text-slate-500">Converted</span><p class="font-bold">{{ campaign.converted_count }}</p></div>
                            </div>
                        </div>

                        <div v-if="campaign.financials.length" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div v-for="financial in campaign.financials" :key="financial.currency" class="rounded-xl bg-slate-50 p-3">
                                <p class="text-xs font-semibold text-slate-500">{{ financial.currency }} · Spend</p>
                                <p class="mt-1 font-bold text-slate-900">{{ money(financial.spend, financial.currency) }}</p>
                                <p class="mt-2 text-xs text-slate-500">CAC</p>
                                <p class="font-semibold">{{ financial.cac === null ? 'Not available' : money(financial.cac, financial.currency) }}</p>
                                <p class="mt-2 text-xs text-slate-500">Recorded revenue</p>
                                <p class="font-semibold">{{ money(financial.revenue, financial.currency) }}</p>
                                <p class="mt-2 text-xs text-slate-500">ROI</p>
                                <p class="font-semibold">{{ financial.roi === null ? 'Not available' : `${financial.roi}%` }}</p>
                            </div>
                        </div>
                        <p v-else class="text-sm text-slate-400">No campaign expenses or revenue recorded yet.</p>
                    </article>
                </div>
                <div v-else class="p-10 text-center text-sm text-slate-500">
                    No campaigns found. Create an acquisition campaign and link leads to it.
                </div>
            </section>

            <section class="grid gap-6 lg:grid-cols-2">
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 p-5">
                        <h2 class="font-bold text-slate-900">Recent marketing expenses</h2>
                    </div>
                    <div v-if="expenses.length" class="divide-y divide-slate-100">
                        <div v-for="expense in expenses" :key="expense.id" class="p-4">
                            <div class="flex justify-between gap-3">
                                <div>
                                    <p class="font-semibold text-slate-800">{{ expense.campaign?.name || expense.source || 'Unspecified source' }}</p>
                                    <p class="text-xs text-slate-500">{{ date(expense.spent_on) }}</p>
                                </div>
                                <p class="font-bold text-slate-900">{{ money(expense.amount, expense.currency) }}</p>
                            </div>
                            <p v-if="expense.notes" class="mt-1 text-xs text-slate-500">{{ expense.notes }}</p>
                        </div>
                    </div>
                    <p v-else class="p-6 text-sm text-slate-500">No expenses recorded.</p>
                </div>

                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 p-5">
                        <h2 class="font-bold text-slate-900">Recent revenue attribution</h2>
                    </div>
                    <div v-if="revenues.length" class="divide-y divide-slate-100">
                        <div v-for="revenue in revenues" :key="revenue.id" class="p-4">
                            <div class="flex justify-between gap-3">
                                <div>
                                    <p class="font-semibold text-slate-800">{{ revenue.campaign?.name }}</p>
                                    <p class="text-xs text-slate-500">{{ date(revenue.received_on) }}</p>
                                </div>
                                <p class="font-bold text-slate-900">{{ money(revenue.amount, revenue.currency) }}</p>
                            </div>
                            <p v-if="revenue.notes" class="mt-1 text-xs text-slate-500">{{ revenue.notes }}</p>
                        </div>
                    </div>
                    <p v-else class="p-6 text-sm text-slate-500">No revenue attribution recorded.</p>
                </div>
            </section>
        </div>

        <div v-if="expenseOpen" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4">
            <form @submit.prevent="saveExpense" class="my-8 w-full max-w-lg space-y-4 rounded-2xl bg-white p-6 shadow-2xl">
                <h2 class="text-xl font-bold text-slate-900">Record marketing expense</h2>
                <div>
                    <label class="mb-1 block text-sm font-semibold">Campaign (optional)</label>
                    <select v-model="expenseForm.crm_campaign_id" class="w-full rounded-lg border p-2">
                        <option value="">General source expense</option>
                        <option v-for="campaign in campaigns" :key="campaign.id" :value="String(campaign.id)">{{ campaign.name }}</option>
                    </select>
                </div>
                <div v-if="!expenseForm.crm_campaign_id">
                    <label class="mb-1 block text-sm font-semibold">Marketing source *</label>
                    <input v-model="expenseForm.source" required maxlength="100" placeholder="Google Ads, newspaper, etc." class="w-full rounded-lg border p-2" />
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="mb-1 block text-sm font-semibold">Amount *</label><input v-model="expenseForm.amount" type="number" min="0.01" step="0.01" required class="w-full rounded-lg border p-2" /></div>
                    <div><label class="mb-1 block text-sm font-semibold">Currency *</label><input v-model="expenseForm.currency" maxlength="3" minlength="3" required class="w-full rounded-lg border p-2 uppercase" /></div>
                    <div><label class="mb-1 block text-sm font-semibold">Date *</label><input v-model="expenseForm.spent_on" type="date" required class="w-full rounded-lg border p-2" /></div>
                </div>
                <div><label class="mb-1 block text-sm font-semibold">Notes</label><textarea v-model="expenseForm.notes" rows="2" maxlength="2000" class="w-full rounded-lg border p-2"></textarea></div>
                <div class="flex justify-end gap-2"><button type="button" @click="expenseOpen = false" class="rounded-lg border px-4 py-2">Cancel</button><button :disabled="processing" class="rounded-lg bg-teal-700 px-4 py-2 font-semibold text-white disabled:opacity-50">Save expense</button></div>
            </form>
        </div>

        <div v-if="revenueOpen" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4">
            <form @submit.prevent="saveRevenue" class="my-8 w-full max-w-lg space-y-4 rounded-2xl bg-white p-6 shadow-2xl">
                <h2 class="text-xl font-bold text-slate-900">Record campaign revenue</h2>
                <p class="text-xs text-amber-700">Enter only revenue you can attribute to this campaign. This is a manual record, not an invoice or payment import.</p>
                <div><label class="mb-1 block text-sm font-semibold">Campaign *</label><select v-model="revenueForm.crm_campaign_id" required class="w-full rounded-lg border p-2"><option value="">Select campaign</option><option v-for="campaign in campaigns" :key="campaign.id" :value="String(campaign.id)">{{ campaign.name }}</option></select></div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="mb-1 block text-sm font-semibold">Amount *</label><input v-model="revenueForm.amount" type="number" min="0.01" step="0.01" required class="w-full rounded-lg border p-2" /></div>
                    <div><label class="mb-1 block text-sm font-semibold">Currency *</label><input v-model="revenueForm.currency" maxlength="3" minlength="3" required class="w-full rounded-lg border p-2 uppercase" /></div>
                    <div><label class="mb-1 block text-sm font-semibold">Date received *</label><input v-model="revenueForm.received_on" type="date" required class="w-full rounded-lg border p-2" /></div>
                </div>
                <div><label class="mb-1 block text-sm font-semibold">Attribution notes</label><textarea v-model="revenueForm.notes" rows="2" maxlength="2000" class="w-full rounded-lg border p-2"></textarea></div>
                <div class="flex justify-end gap-2"><button type="button" @click="revenueOpen = false" class="rounded-lg border px-4 py-2">Cancel</button><button :disabled="processing" class="rounded-lg bg-slate-900 px-4 py-2 font-semibold text-white disabled:opacity-50">Save revenue</button></div>
            </form>
        </div>
    </main>
</template>
