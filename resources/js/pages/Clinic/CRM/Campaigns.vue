<script setup>
import { Head, router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import AuthenticatedLayout from '../../../layouts/AuthenticatedLayout.vue';

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps({
    unit: Object,
    birthdays: Array,
    campaigns: Object,
    canManageCampaigns: Boolean,
});

const showForm = ref(false);
const processing = ref(false);

const campaignForm = reactive({
    name: '',
    audience: 'upcoming_birthdays',
    channel: 'email',
    subject: '',
    message: '',
});

function resetForm() {
    campaignForm.name = '';
    campaignForm.audience = 'upcoming_birthdays';
    campaignForm.channel = 'email';
    campaignForm.subject = '';
    campaignForm.message = '';
}

function createCampaign() {
    if (processing.value) return;

    processing.value = true;

    router.post(
        `/clinic/${props.unit.id}/crm/marketing/campaigns`,
        campaignForm,
        {
            preserveScroll: true,
            onSuccess: () => {
                showForm.value = false;
                resetForm();
            },
            onFinish: () => {
                processing.value = false;
            },
        }
    );
}

function formatDate(value) {
    if (!value) return '—';

    return new Intl.DateTimeFormat('en-IN', {
        dateStyle: 'medium',
    }).format(new Date(value));
}

function visitPage(url) {
    if (url) router.visit(url, { preserveScroll: true });
}
</script>

<template>
    <Head title="Birthday Reminders & Campaigns" />

    <div class="min-h-screen bg-slate-100 px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-7">

            <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-teal-700">
                        Patient relationship management
                    </p>

                    <h1 class="mt-2 text-3xl font-bold text-slate-900">
                        Birthday Reminders & Campaigns
                    </h1>

                    <p class="mt-2 text-sm text-slate-500">
                        {{ unit.name }} · Patient marketing and engagement
                    </p>
                </div>

                <a
                    :href="`/clinic/${unit.id}/crm`"
                    class="rounded-xl border border-slate-300 bg-white px-4 py-3 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50"
                >
                    Back to Patient CRM
                </a>
            </header>

            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <p class="font-bold">Campaign delivery is not connected yet.</p>
                <p class="mt-1">
                    Campaigns are saved as drafts with a snapshot of eligible recipients.
                    No email, SMS, or WhatsApp messages are sent by this module.
                    Current marketing consent is checked when recipients are selected.
                </p>
            </div>

            <section class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Upcoming birthdays</p>
                    <p class="mt-2 text-3xl font-bold text-slate-900">
                        {{ birthdays.length }}
                    </p>
                    <p class="mt-1 text-xs text-slate-400">Next 30 days · Marketing consent granted</p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Saved campaigns</p>
                    <p class="mt-2 text-3xl font-bold text-slate-900">
                        {{ campaigns.total ?? 0 }}
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Clinic</p>
                    <p class="mt-2 truncate text-xl font-bold text-slate-900">
                        {{ unit.name }}
                    </p>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col justify-between gap-3 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="font-bold text-slate-900">Upcoming patient birthdays</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Only active patients with current marketing consent are shown.
                        </p>
                    </div>
                </div>

                <div v-if="birthdays.length" class="divide-y divide-slate-100">
                    <article
                        v-for="patient in birthdays"
                        :key="patient.id"
                        class="flex flex-col justify-between gap-3 p-5 sm:flex-row sm:items-center"
                    >
                        <div>
                            <h3 class="font-bold text-slate-900">
                                {{ patient.first_name }} {{ patient.last_name }}
                            </h3>
                            <p class="mt-1 text-sm text-slate-500">
                                {{ patient.email || 'No email' }}
                                <span class="mx-1">·</span>
                                {{ patient.phone || 'No phone' }}
                            </p>
                        </div>

                        <div class="sm:text-right">
                            <p class="text-sm font-semibold text-slate-800">
                                {{ formatDate(patient.next_birthday) }}
                            </p>
                            <p class="mt-1 text-xs text-teal-700">
                                {{ patient.days_until === 0 ? 'Birthday today' : `In ${patient.days_until} days` }}
                            </p>
                        </div>
                    </article>
                </div>

                <div v-else class="px-5 py-12 text-center">
                    <h3 class="font-semibold text-slate-800">No upcoming eligible birthdays</h3>
                    <p class="mt-2 text-sm text-slate-500">
                        Patients need a date of birth and current marketing consent to appear here.
                    </p>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col justify-between gap-3 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="font-bold text-slate-900">Marketing campaigns</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Draft campaigns and their consent-eligible recipient counts.
                        </p>
                    </div>

                    <button
                        v-if="canManageCampaigns"
                        type="button"
                        @click="showForm = true"
                        class="rounded-xl bg-teal-600 px-5 py-3 text-sm font-bold text-white hover:bg-teal-700"
                    >
                        + Create campaign
                    </button>
                </div>

                <div v-if="campaigns.data?.length" class="overflow-x-auto">
                    <table class="w-full min-w-[700px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Campaign</th>
                                <th class="px-5 py-3">Audience</th>
                                <th class="px-5 py-3">Channel</th>
                                <th class="px-5 py-3">Recipients</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Created</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="campaign in campaigns.data" :key="campaign.id">
                                <td class="px-5 py-4 font-semibold text-slate-900">
                                    {{ campaign.name }}
                                    <p v-if="campaign.subject" class="mt-1 text-xs font-normal text-slate-500">
                                        {{ campaign.subject }}
                                    </p>
                                </td>
                                <td class="px-5 py-4 text-slate-600">
                                    {{ campaign.audience === 'upcoming_birthdays' ? 'Upcoming birthdays' : 'All opted-in patients' }}
                                </td>
                                <td class="px-5 py-4 capitalize text-slate-600">
                                    {{ campaign.channel }}
                                </td>
                                <td class="px-5 py-4 font-semibold text-slate-700">
                                    {{ campaign.recipient_count }}
                                </td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                                        {{ campaign.status }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-slate-500">
                                    {{ formatDate(campaign.created_at) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="px-5 py-12 text-center">
                    <h3 class="font-semibold text-slate-800">No campaigns created yet</h3>
                    <p class="mt-2 text-sm text-slate-500">
                        Create a campaign using patients who have granted marketing consent.
                    </p>
                </div>

                <div
                    v-if="campaigns.last_page > 1"
                    class="flex flex-wrap justify-center gap-2 border-t border-slate-200 p-4"
                >
                    <button
                        v-for="link in campaigns.links"
                        :key="link.label"
                        type="button"
                        :disabled="!link.url"
                        @click="visitPage(link.url)"
                        class="rounded-lg border px-3 py-2 text-xs font-semibold disabled:opacity-40"
                        :class="link.active ? 'border-teal-600 bg-teal-600 text-white' : 'border-slate-200 bg-white text-slate-700'"
                    >
                        {{ link.label.replace('&laquo;', '«').replace('&raquo;', '»') }}
                    </button>
                </div>
            </section>
        </div>
    </div>

    <!-- Campaign creation form -->
    <div
        v-if="showForm"
        class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4"
    >
        <div class="my-6 w-full max-w-xl rounded-2xl bg-white p-6 shadow-2xl">
            <h2 class="text-xl font-bold text-slate-900">Create marketing campaign</h2>
            <p class="mt-1 text-sm text-slate-500">
                This creates a draft and recipient list only. It does not send messages.
            </p>

            <form @submit.prevent="createCampaign" class="mt-5 space-y-4">
                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">
                        Campaign name
                    </label>
                    <input
                        v-model="campaignForm.name"
                        required
                        maxlength="150"
                        placeholder="Example: December Birthday Greetings"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"
                    />
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">
                        Patient audience
                    </label>
                    <select
                        v-model="campaignForm.audience"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"
                    >
                        <option value="upcoming_birthdays">
                            Upcoming birthdays — next 30 days
                        </option>
                        <option value="all_marketing_opted_in">
                            All active patients with marketing consent
                        </option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">
                        Communication channel
                    </label>
                    <select
                        v-model="campaignForm.channel"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"
                    >
                        <option value="email">Email</option>
                        <option value="sms">SMS</option>
                        <option value="whatsapp">WhatsApp</option>
                    </select>
                </div>

                <div v-if="campaignForm.channel === 'email'">
                    <label class="mb-1 block text-sm font-semibold text-slate-700">
                        Email subject
                    </label>
                    <input
                        v-model="campaignForm.subject"
                        required
                        maxlength="190"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"
                    />
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">
                        Message template
                    </label>
                    <textarea
                        v-model="campaignForm.message"
                        required
                        maxlength="10000"
                        rows="5"
                        placeholder="Write your campaign message..."
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"
                    ></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        @click="showForm = false"
                        class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm"
                    >
                        Cancel
                    </button>

                    <button
                        :disabled="processing"
                        class="rounded-lg bg-teal-600 px-5 py-2.5 text-sm font-bold text-white disabled:opacity-50"
                    >
                        Save draft
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
