<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import AuthenticatedLayout from '../../../layouts/AuthenticatedLayout.vue';

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps({
    unit: Object,
    patients: Object,
    filters: Object,
    canManageRecall: Boolean,
});

const days = ref(String(props.filters?.days ?? 90));
const search = ref(props.filters?.search ?? '');
const showOutreach = ref(false);
const selectedPatient = ref(null);
const processing = ref(false);

const patientsList = computed(() => props.patients?.data ?? []);

const outreachForm = reactive({
    contact_method: 'phone',
    outcome: 'no_answer',
    notes: '',
    follow_up_at: '',
});

const contactMethods = [
    { value: 'phone', label: 'Phone call' },
    { value: 'email', label: 'Email' },
    { value: 'sms', label: 'SMS' },
    { value: 'whatsapp', label: 'WhatsApp' },
    { value: 'in_person', label: 'In person' },
];

const outcomes = [
    { value: 'contacted', label: 'Successfully contacted' },
    { value: 'no_answer', label: 'No answer' },
    { value: 'left_message', label: 'Left a message' },
    { value: 'declined', label: 'Patient declined' },
    { value: 'appointment_booked', label: 'Appointment booked' },
    { value: 'invalid_contact', label: 'Invalid contact details' },
];

function submitFilters() {
    router.get(`/clinic/${props.unit.id}/crm/recall`, {
        days: days.value,
        search: search.value || undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function formatDate(value) {
    if (!value) return '—';

    return new Intl.DateTimeFormat('en-IN', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
}

function openOutreach(patient) {
    selectedPatient.value = patient;

    outreachForm.contact_method = 'phone';
    outreachForm.outcome = 'no_answer';
    outreachForm.notes = '';
    outreachForm.follow_up_at = '';

    showOutreach.value = true;
}

function saveOutreach() {
    if (!selectedPatient.value || processing.value) return;

    processing.value = true;

    router.post(
        `/clinic/${props.unit.id}/crm/recall/${selectedPatient.value.id}/outreach`,
        outreachForm,
        {
            preserveScroll: true,
            onSuccess: () => {
                showOutreach.value = false;
                selectedPatient.value = null;
                outreachForm.notes = '';
                outreachForm.follow_up_at = '';
            },
            onFinish: () => {
                processing.value = false;
            },
        }
    );
}

function visitPage(url) {
    if (url) {
        router.visit(url, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Patient Recall & Outreach" />

    <div class="min-h-screen bg-slate-100 px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-7">

            <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-teal-700">
                        Patient relationship management
                    </p>

                    <h1 class="mt-2 text-3xl font-bold text-slate-900">
                        Patient Recall & Outreach
                    </h1>

                    <p class="mt-2 text-sm text-slate-500">
                        Identify inactive patients and manage clinic follow-ups.
                        {{ unit.name }}
                    </p>
                </div>

                <a
                    :href="`/clinic/${unit.id}/crm`"
                    class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                >
                    Back to Patient CRM
                </a>
            </header>

            <section class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Inactive patients</p>
                    <p class="mt-2 text-3xl font-bold text-slate-900">
                        {{ patients.total ?? 0 }}
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Inactivity threshold</p>
                    <p class="mt-2 text-3xl font-bold text-slate-900">
                        {{ days }} days
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Current clinic</p>
                    <p class="mt-2 truncate text-xl font-bold text-slate-900">
                        {{ unit.name }}
                    </p>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <form
                    @submit.prevent="submitFilters"
                    class="flex flex-col gap-3 md:flex-row md:items-end"
                >
                    <div class="w-full md:max-w-xs">
                        <label class="mb-1 block text-sm font-semibold text-slate-700">
                            Inactive for at least
                        </label>

                        <select
                            v-model="days"
                            @change="submitFilters"
                            class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm"
                        >
                            <option value="30">30 days</option>
                            <option value="60">60 days</option>
                            <option value="90">90 days</option>
                            <option value="180">180 days</option>
                        </select>
                    </div>

                    <div class="flex-1">
                        <label class="mb-1 block text-sm font-semibold text-slate-700">
                            Search patients
                        </label>

                        <input
                            v-model="search"
                            type="search"
                            placeholder="Name, email or phone..."
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm"
                        />
                    </div>

                    <button
                        class="rounded-xl bg-slate-800 px-5 py-3 text-sm font-semibold text-white hover:bg-slate-900"
                    >
                        Search
                    </button>
                </form>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="font-bold text-slate-900">Patients requiring recall</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Patients with an older completed visit and no upcoming appointment.
                    </p>
                </div>

                <div v-if="patientsList.length" class="divide-y divide-slate-100">
                    <article
                        v-for="patient in patientsList"
                        :key="patient.id"
                        class="flex flex-col gap-4 p-5 lg:flex-row lg:items-center lg:justify-between"
                    >
                        <div class="min-w-0 flex-1">
                            <h3 class="font-bold text-slate-900">
                                {{ patient.first_name }} {{ patient.last_name }}
                            </h3>

                            <p class="mt-1 text-sm text-slate-500">
                                {{ patient.email || 'No email' }}
                                <span class="mx-1">·</span>
                                {{ patient.phone || 'No phone' }}
                            </p>

                            <div class="mt-3 grid gap-2 text-xs text-slate-500 sm:grid-cols-3">
                                <p>
                                    <span class="font-semibold text-slate-700">Last visit:</span>
                                    {{ formatDate(patient.last_visit_at) }}
                                </p>

                                <p>
                                    <span class="font-semibold text-slate-700">Inactive:</span>
                                    {{ patient.days_inactive }} days
                                </p>

                                <p>
                                    <span class="font-semibold text-slate-700">Last outreach:</span>
                                    {{ formatDate(patient.last_recalled_at) }}
                                </p>

                                <p v-if="patient.next_follow_up_at" class="sm:col-span-3">
                                    <span class="font-semibold text-teal-700">Next follow-up:</span>
                                    {{ formatDate(patient.next_follow_up_at) }}
                                </p>
                            </div>
                        </div>

                        <button
                            v-if="canManageRecall"
                            type="button"
                            @click="openOutreach(patient)"
                            class="rounded-xl bg-teal-600 px-5 py-3 text-sm font-bold text-white hover:bg-teal-700"
                        >
                            Record outreach
                        </button>
                    </article>
                </div>

                <div v-else class="px-5 py-14 text-center">
                    <h3 class="font-semibold text-slate-800">
                        No inactive patients found
                    </h3>

                    <p class="mt-2 text-sm text-slate-500">
                        Try a different inactivity period or search term.
                    </p>
                </div>

                <div
                    v-if="patients.last_page > 1"
                    class="flex flex-wrap justify-center gap-2 border-t border-slate-200 p-4"
                >
                    <button
                        v-for="link in patients.links"
                        :key="link.label"
                        type="button"
                        :disabled="!link.url"
                        @click="visitPage(link.url)"
                        class="rounded-lg border px-3 py-2 text-xs font-semibold disabled:cursor-not-allowed disabled:opacity-40"
                        :class="link.active ? 'border-teal-600 bg-teal-600 text-white' : 'border-slate-200 bg-white text-slate-700'"
                    >
                        {{ link.label.replace('&laquo;', '«').replace('&raquo;', '»') }}
                    </button>
                </div>
            </section>
        </div>
    </div>

    <!-- Outreach form -->
    <div
        v-if="showOutreach"
        class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4"
    >
        <div class="my-6 w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
            <div class="mb-5">
                <h2 class="text-xl font-bold text-slate-900">Record patient outreach</h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ selectedPatient?.first_name }} {{ selectedPatient?.last_name }}
                </p>
            </div>

            <form @submit.prevent="saveOutreach" class="space-y-4">
                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">
                        Contact method
                    </label>

                    <select
                        v-model="outreachForm.contact_method"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"
                    >
                        <option
                            v-for="method in contactMethods"
                            :key="method.value"
                            :value="method.value"
                        >
                            {{ method.label }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">
                        Outcome
                    </label>

                    <select
                        v-model="outreachForm.outcome"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"
                    >
                        <option
                            v-for="option in outcomes"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">
                        Outreach notes
                    </label>

                    <textarea
                        v-model="outreachForm.notes"
                        maxlength="2000"
                        rows="3"
                        placeholder="Record a brief communication note. Do not enter medical details."
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"
                    ></textarea>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">
                        Next follow-up (optional, clinic local time)
                    </label>

                    <input
                        v-model="outreachForm.follow_up_at"
                        type="datetime-local"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"
                    />
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        @click="showOutreach = false"
                        class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm"
                    >
                        Cancel
                    </button>

                    <button
                        :disabled="processing"
                        class="rounded-lg bg-teal-600 px-5 py-2.5 text-sm font-bold text-white disabled:opacity-50"
                    >
                        Save outreach
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
