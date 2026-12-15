<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import AuthenticatedLayout from '../../../layouts/AuthenticatedLayout.vue';

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps({
    unit: Object,
    leads: Object,
    stages: Array,
    staff: Array,
    campaigns: Array,
    tags: Array,
    filters: Object,
    permissions: Object,
});

const showLeadForm = ref(false);
const editingLeadId = ref(null);
const showActivityForm = ref(false);
const showTagForm = ref(false);
const editingTagId = ref(null);
const tagFilter = ref(props.filters?.tag_id ? String(props.filters.tag_id) : '');
const selectedLead = ref(null);
const processing = ref(false);
const search = ref(props.filters?.search ?? '');

const leadForm = reactive({
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    source: '',
    source_details: '',
    crm_campaign_id: '',
    notes: '',
    assigned_to: '',
});

const activityForm = reactive({
    activity_type: 'call',
    subject: '',
    description: '',
    due_at: '',
    completed: false,
});

const tagForm = reactive({
    name: '',
    color: '#d4af72',
});

const leadsList = computed(() => props.leads?.data ?? []);

function stageLeads(stage) {
    return leadsList.value.filter(lead => lead.stage === stage);
}

function stageClass(stage) {
    const classes = {
        new_lead: 'border-blue-500',
        contacted: 'border-cyan-500',
        interested: 'border-violet-500',
        appointment_booked: 'border-amber-500',
        converted: 'border-emerald-500',
        lost: 'border-rose-500',
    };

    return classes[stage] ?? 'border-slate-600';
}

function formatDate(value) {
    if (!value) return '—';

    return new Intl.DateTimeFormat('en-IN', {
        dateStyle: 'medium',
    }).format(new Date(value));
}

function submitSearch() {
    router.get(`/clinic/${props.unit.id}/crm`, {
        search: search.value || undefined,
        tag_id: tagFilter.value || undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function resetLeadForm() {
    Object.assign(leadForm, {
        first_name: '',
        last_name: '',
        email: '',
        phone: '',
        source: '',
        source_details: '',
        crm_campaign_id: '',
        notes: '',
        assigned_to: '',
    });
}

function openCreateLead() {
    editingLeadId.value = null;
    resetLeadForm();
    showLeadForm.value = true;
}

function editLead(lead) {
    editingLeadId.value = lead.id;
    Object.assign(leadForm, {
        first_name: lead.first_name ?? '',
        last_name: lead.last_name ?? '',
        email: lead.email ?? '',
        phone: lead.phone ?? '',
        source: lead.source ?? '',
        source_details: lead.source_details ?? '',
        crm_campaign_id: lead.crm_campaign_id ? String(lead.crm_campaign_id) : '',
        notes: lead.notes ?? '',
        assigned_to: lead.assigned_to ? String(lead.assigned_to) : '',
    });
    showLeadForm.value = true;
}

function saveLead() {
    if (processing.value) return;

    processing.value = true;

    const payload = {
        ...leadForm,
        crm_campaign_id: leadForm.crm_campaign_id || null,
    };

    if (props.permissions?.canAssign) {
        payload.assigned_to = leadForm.assigned_to || null;
    } else {
        delete payload.assigned_to;
    }

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            showLeadForm.value = false;
            editingLeadId.value = null;
            resetLeadForm();
        },
        onFinish: () => {
            processing.value = false;
        },
    };

    if (editingLeadId.value) {
        router.put(
            `/clinic/${props.unit.id}/crm/leads/${editingLeadId.value}`,
            payload,
            options
        );
    } else {
        router.post(
            `/clinic/${props.unit.id}/crm/leads`,
            {
                ...payload,
                assigned_to: props.permissions?.canAssign
                    ? (leadForm.assigned_to || null)
                    : null,
            },
            options
        );
    }
}

function deleteLead(lead) {
    const fullName = [lead.first_name, lead.last_name].filter(Boolean).join(' ');
    const confirmed = window.confirm(
        `Archive "${fullName}"? The lead will disappear from the active CRM board, but its history will be preserved.`
    );

    if (!confirmed) return;

    router.delete(`/clinic/${props.unit.id}/crm/leads/${lead.id}`, {
        preserveScroll: true,
    });
}

function changeStage(lead, event) {
    const stage = event.target.value;
    if (!stage || stage === lead.stage) return;

    let lost_reason = '';

    if (stage === 'lost') {
        lost_reason = window.prompt('Why was this lead lost?') ?? '';

        if (!lost_reason.trim()) {
            event.target.value = lead.stage;
            return;
        }
    }

    router.patch(
        `/clinic/${props.unit.id}/crm/leads/${lead.id}/stage`,
        { stage, lost_reason },
        {
            preserveScroll: true,
            onError: () => event.target.value = lead.stage,
        }
    );
}

function assignLead(lead, event) {
    router.patch(
        `/clinic/${props.unit.id}/crm/leads/${lead.id}/assign`,
        { assigned_to: event.target.value || null },
        { preserveScroll: true }
    );
}

function openActivity(lead) {
    selectedLead.value = lead;
    Object.assign(activityForm, {
        activity_type: 'call',
        subject: '',
        description: '',
        due_at: '',
        completed: false,
    });
    showActivityForm.value = true;
}

function saveActivity() {
    if (!selectedLead.value || processing.value) return;
    processing.value = true;

    router.post(
        `/clinic/${props.unit.id}/crm/leads/${selectedLead.value.id}/activities`,
        activityForm,
        {
            preserveScroll: true,
            onSuccess: () => showActivityForm.value = false,
            onFinish: () => processing.value = false,
        }
    );
}

function resetTagForm() {
    tagForm.name = '';
    tagForm.color = '#d4af72';
    editingTagId.value = null;
}

function editTag(tag) {
    editingTagId.value = tag.id;
    tagForm.name = tag.name;
    tagForm.color = tag.color || '#d4af72';
}

function saveTag() {
    if (processing.value) return;
    processing.value = true;

    const options = {
        preserveScroll: true,
        onSuccess: () => resetTagForm(),
        onFinish: () => processing.value = false,
    };

    if (editingTagId.value) {
        router.patch(
            `/clinic/${props.unit.id}/crm/tags/${editingTagId.value}`,
            tagForm,
            options
        );
    } else {
        router.post(
            `/clinic/${props.unit.id}/crm/tags`,
            tagForm,
            options
        );
    }
}

function deleteTag(tag) {
    if (!window.confirm(`Delete the tag "${tag.name}"? It will be removed from all leads.`)) {
        return;
    }

    router.delete(`/clinic/${props.unit.id}/crm/tags/${tag.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            if (editingTagId.value === tag.id) resetTagForm();
        },
    });
}

function updateLeadTags(lead, event) {
    const tagIds = Array.from(event.target.selectedOptions)
        .map(option => Number(option.value));

    router.put(
        `/clinic/${props.unit.id}/crm/leads/${lead.id}/tags`,
        { tag_ids: tagIds },
        { preserveScroll: true }
    );
}

function convertLead(lead) {
    if (!window.confirm(`Convert ${lead.first_name} into a registered patient?`)) {
        return;
    }

    router.post(
        `/clinic/${props.unit.id}/crm/leads/${lead.id}/convert`,
        { create_patient: true },
        { preserveScroll: true }
    );
}
</script>

<template>
    <Head title="Patient CRM" />

    <div class="min-h-screen bg-slate-100 px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-7">

            <header class="flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-teal-700">
                        Patient relationship management
                    </p>
                    <h1 class="mt-2 text-3xl font-bold text-slate-900">
                        Patient CRM
                    </h1>
                    <p class="mt-1 text-sm text-slate-500">
                        Manage enquiries, follow-ups and patient conversions.
                        {{ unit.name }}
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button
                        v-if="permissions.canManageTags"
                        @click="showTagForm = true"
                        class="rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Manage tags
                    </button>

                    <button
                        v-if="permissions.canCreate"
                        @click="openCreateLead()"
                        class="rounded-xl bg-teal-600 px-5 py-3 text-sm font-bold text-white shadow hover:bg-teal-700"
                    >
                        + Add new lead
                    </button>
                </div>
            </header>

            <section class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                <div
                    v-for="stage in stages"
                    :key="stage.value"
                    class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm"
                >
                    <p class="text-xs font-semibold text-slate-500">
                        {{ stage.label }}
                    </p>
                    <p class="mt-2 text-2xl font-bold text-slate-900">
                        {{ stageLeads(stage.value).length }}
                    </p>
                </div>
            </section>

            <section class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Lead pipeline</h2>
                    <p class="text-sm text-slate-500">
                        Move leads through your clinic's enquiry process.
                    </p>
                </div>

                <form @submit.prevent="submitSearch" class="flex flex-wrap gap-2">
                    <select
                        v-model="tagFilter"
                        @change="submitSearch"
                        class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm"
                    >
                        <option value="">All tags</option>
                        <option v-for="tag in tags" :key="tag.id" :value="String(tag.id)">
                            {{ tag.name }}
                        </option>
                    </select>
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Search leads..."
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 outline-none focus:border-teal-500 sm:w-64"
                    />
                    <button class="rounded-xl bg-slate-800 px-4 py-2 text-sm font-semibold text-white">
                        Search
                    </button>
                </form>
            </section>

            <section class="flex gap-4 overflow-x-auto pb-4">
                <div
                    v-for="stage in stages"
                    :key="stage.value"
                    class="w-[300px] min-w-[300px] shrink-0 rounded-2xl border-t-4 bg-slate-200/70 p-3"
                    :class="stageClass(stage.value)"
                >
                    <div class="mb-3 flex items-center justify-between px-1">
                        <h3 class="font-bold text-slate-800">
                            {{ stage.label }}
                        </h3>
                        <span class="rounded-full bg-white px-3 py-1 text-xs font-bold text-slate-600">
                            {{ stageLeads(stage.value).length }}
                        </span>
                    </div>

                    <div class="space-y-3">
                        <article
                            v-for="lead in stageLeads(stage.value)"
                            :key="lead.id"
                            class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h4 class="truncate font-bold text-slate-900">
                                        {{ lead.first_name }} {{ lead.last_name }}
                                    </h4>
                                    <p class="mt-1 break-all text-xs text-slate-500">
                                        {{ lead.email || 'No email provided' }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ lead.phone || 'No phone provided' }}
                                    </p>
                                </div>
                                <span class="shrink-0 rounded-lg bg-slate-100 px-2 py-1 text-[10px] font-semibold uppercase text-slate-500">
                                    #{{ lead.id }}
                                </span>
                            </div>

                            <div class="mt-3 flex flex-wrap gap-1">
                                <span
                                    v-for="tag in lead.tags"
                                    :key="tag.id"
                                    class="rounded-full px-2 py-1 text-[10px] font-semibold"
                                    :style="{
                                        backgroundColor: tag.color + '22',
                                        color: tag.color
                                    }"
                                >
                                    {{ tag.name }}
                                </span>
                            </div>

                            <div v-if="permissions.canManageTags" class="mt-3">
                                <label class="mb-1 block text-xs font-semibold text-slate-600">
                                    Assign tags (Ctrl/Cmd for multiple)
                                </label>
                                <select
                                    multiple
                                    :value="(lead.tags || []).map(tag => String(tag.id))"
                                    @change="updateLeadTags(lead, $event)"
                                    class="w-full rounded-lg border border-slate-200 bg-white px-2 py-2 text-xs"
                                    size="3"
                                >
                                    <option v-for="tag in tags" :key="tag.id" :value="String(tag.id)">
                                        {{ tag.name }}
                                    </option>
                                </select>
                            </div>

                            <div class="mt-3 border-t border-slate-100 pt-3 text-xs text-slate-500">
                                <p>Source: {{ lead.source || 'Not specified' }}</p>
                                <p class="mt-1">
                                    Assigned: {{ lead.assignee?.name || 'Unassigned' }}
                                </p>
                                <p class="mt-1">
                                    Created: {{ formatDate(lead.created_at) }}
                                </p>
                            </div>

                            <div v-if="permissions.canUpdate && !['converted', 'lost'].includes(lead.stage)" class="mt-3">
                                <label class="mb-1 block text-xs font-semibold text-slate-600">
                                    Move to stage
                                </label>
                                <select
                                    :value="lead.stage"
                                    @change="changeStage(lead, $event)"
                                    class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700"
                                >
                                    <option
                                        v-for="option in stages.filter(s => !['converted', 'lost'].includes(s.value))"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </option>
                                    <option value="lost">Lost</option>
                                </select>
                            </div>

                            <div v-if="permissions.canAssign" class="mt-2">
                                <select
                                    :value="lead.assigned_to ?? ''"
                                    @change="assignLead(lead, $event)"
                                    class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700"
                                >
                                    <option value="">Unassigned</option>
                                    <option
                                        v-for="member in staff"
                                        :key="member.id"
                                        :value="member.id"
                                    >
                                        {{ member.name }}
                                    </option>
                                </select>
                            </div>

                            <div class="mt-3 flex flex-wrap gap-2">
                                <button
                                    v-if="permissions.canUpdate && lead.stage !== 'converted'"
                                    type="button"
                                    class="rounded-lg border border-slate-600 px-3 py-2 text-sm font-medium text-slate-200 hover:bg-slate-700"
                                    @click="editLead(lead)"
                                >
                                    Edit
                                </button>
                                <button
                                    v-if="permissions.canDelete && lead.stage !== 'converted'"
                                    type="button"
                                    class="rounded-lg border border-red-500/40 px-3 py-2 text-sm font-medium text-red-300 hover:bg-red-500/10"
                                    @click="deleteLead(lead)"
                                >
                                    Archive
                                </button>
                                <button
                                    v-if="permissions.canManageActivities"
                                    @click="openActivity(lead)"
                                    class="rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-200"
                                >
                                    + Activity
                                </button>

                                <button
                                    v-if="permissions.canConvert && !['converted', 'lost'].includes(lead.stage)"
                                    @click="convertLead(lead)"
                                    class="rounded-lg bg-teal-50 px-3 py-2 text-xs font-semibold text-teal-700 hover:bg-teal-100"
                                >
                                    Convert to patient
                                </button>
                            </div>

                            <div
                                v-if="lead.activities?.length"
                                class="mt-3 border-t border-slate-100 pt-2"
                            >
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                    Latest activity
                                </p>
                                <p class="mt-1 truncate text-xs text-slate-600">
                                    {{ lead.activities[0].subject || lead.activities[0].activity_type }}
                                </p>
                            </div>
                        </article>

                        <div
                            v-if="stageLeads(stage.value).length === 0"
                            class="rounded-xl border border-dashed border-slate-300 px-3 py-8 text-center text-xs text-slate-400"
                        >
                            No leads in this stage
                        </div>
                    </div>
                </div>
            </section>

            <p class="text-center text-xs text-slate-400">
                Showing {{ leadsList.length }} of {{ leads.total }} leads
            </p>
        </div>
    </div>

    <!-- New lead modal -->
    <div v-if="showLeadForm" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4">
        <div class="my-8 w-full max-w-xl rounded-2xl bg-white p-6 shadow-2xl">
            <div class="mb-5 flex items-center justify-between">
                <h2 class="text-xl font-bold text-slate-900">{{ editingLeadId ? 'Edit lead' : 'Register new lead' }}</h2>
                <button @click="showLeadForm = false" class="text-2xl text-slate-400">&times;</button>
            </div>

            <form @submit.prevent="saveLead" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-semibold text-slate-700">First name *</label>
                        <input v-model="leadForm.first_name" required maxlength="100" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-semibold text-slate-700">Last name</label>
                        <input v-model="leadForm.last_name" maxlength="100" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-semibold text-slate-700">Email</label>
                        <input v-model="leadForm.email" type="email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-semibold text-slate-700">Phone</label>
                        <input v-model="leadForm.phone" maxlength="40" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-semibold text-slate-700">Lead source</label>
                        <select v-model="leadForm.source" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Select source</option>
                            <option>Website</option>
                            <option>Google</option>
                            <option>Social Media</option>
                            <option>Referral</option>
                            <option>Walk-in</option>
                            <option>Phone</option>
                            <option>Advertisement</option>
                            <option>Other</option>
                        </select>
                    </div>
                    <div v-if="permissions.canAssign">
                        <label class="mb-1 block text-sm font-semibold text-slate-700">Assign to</label>
                        <select v-model="leadForm.assigned_to" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Unassigned</option>
                            <option v-for="member in staff" :key="member.id" :value="member.id">
                                {{ member.name }}
                            </option>
                        </select>
                    </div>
                </div>

                <div v-if="campaigns?.length">
                    <label class="mb-1 block text-sm font-semibold text-slate-700">
                        Acquisition campaign (optional)
                    </label>
                    <select
                        v-model="leadForm.crm_campaign_id"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    >
                        <option value="">No campaign attribution</option>
                        <option v-for="campaign in campaigns" :key="campaign.id" :value="String(campaign.id)">
                            {{ campaign.name }}
                        </option>
                    </select>
                    <p class="mt-1 text-xs text-slate-500">
                        Link this enquiry to the campaign that generated it.
                    </p>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Source details</label>
                    <input v-model="leadForm.source_details" maxlength="2000" placeholder="Campaign or referral details" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Administrative notes</label>
                    <textarea v-model="leadForm.notes" rows="3" maxlength="5000" placeholder="Enquiry and follow-up information only. Do not enter clinical information." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showLeadForm = false" class="rounded-lg border px-4 py-2 text-sm">Cancel</button>
                    <button :disabled="processing" class="rounded-lg bg-teal-600 px-5 py-2 text-sm font-bold text-white disabled:opacity-50">
                        {{ processing ? 'Saving...' : (editingLeadId ? 'Save changes' : 'Create lead') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Activity modal -->
    <div v-if="showActivityForm" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4">
        <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
            <h2 class="mb-4 text-xl font-bold text-slate-900">
                Record activity — {{ selectedLead?.first_name }}
            </h2>

            <form @submit.prevent="saveActivity" class="space-y-4">
                <div>
                    <label class="mb-1 block text-sm font-semibold">Activity type</label>
                    <select v-model="activityForm.activity_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="call">Call</option>
                        <option value="email">Email</option>
                        <option value="meeting">Meeting</option>
                        <option value="follow_up">Follow-up</option>
                        <option value="note">Note</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-semibold">Subject</label>
                    <input v-model="activityForm.subject" maxlength="150" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-semibold">Description</label>
                    <textarea v-model="activityForm.description" maxlength="2000" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-semibold">Follow-up due</label>
                    <input v-model="activityForm.due_at" type="datetime-local" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input v-model="activityForm.completed" type="checkbox" />
                    Mark as completed
                </label>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="showActivityForm = false" class="rounded-lg border px-4 py-2 text-sm">Cancel</button>
                    <button :disabled="processing" class="rounded-lg bg-teal-600 px-5 py-2 text-sm font-bold text-white">Save activity</button>
                </div>
            </form>
        </div>
    </div>

    <!-- CRM tag manager -->
    <div v-if="showTagForm" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4">
        <div class="my-6 w-full max-w-xl rounded-2xl bg-white p-6 shadow-2xl">
            <div class="mb-5 flex items-center justify-between">
                <h2 class="text-xl font-bold text-slate-900">Manage clinic tags</h2>
                <button
                    type="button"
                    @click="showTagForm = false; resetTagForm()"
                    class="rounded-lg border px-3 py-2 text-sm"
                >
                    Close
                </button>
            </div>

            <div class="mb-6 space-y-2">
                <div
                    v-for="tag in tags"
                    :key="tag.id"
                    class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 p-3"
                >
                    <div class="flex items-center gap-2">
                        <span
                            class="h-3 w-3 rounded-full"
                            :style="{ backgroundColor: tag.color || '#d4af72' }"
                        ></span>
                        <span class="text-sm font-semibold text-slate-800">{{ tag.name }}</span>
                    </div>

                    <div class="flex gap-2">
                        <button
                            type="button"
                            @click="editTag(tag)"
                            class="rounded-lg border px-3 py-1.5 text-xs"
                        >
                            Edit
                        </button>
                        <button
                            type="button"
                            @click="deleteTag(tag)"
                            class="rounded-lg border border-red-200 px-3 py-1.5 text-xs text-red-600"
                        >
                            Delete
                        </button>
                    </div>
                </div>

                <p v-if="!tags?.length" class="text-sm text-slate-500">
                    No clinic tags have been created yet.
                </p>
            </div>

            <div class="border-t border-slate-200 pt-5">
                <h3 class="mb-3 font-semibold text-slate-900">
                    {{ editingTagId ? 'Edit tag' : 'Create new tag' }}
                </h3>

                <form @submit.prevent="saveTag" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-sm font-semibold">Tag name</label>
                        <input
                            v-model="tagForm.name"
                            required
                            maxlength="80"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-semibold">Tag color</label>
                        <input
                            v-model="tagForm.color"
                            type="color"
                            class="h-10 w-full rounded-lg border border-slate-300 p-1"
                        />
                    </div>

                    <div class="flex justify-end gap-2">
                        <button
                            v-if="editingTagId"
                            type="button"
                            @click="resetTagForm"
                            class="rounded-lg border px-4 py-2 text-sm"
                        >
                            Cancel edit
                        </button>

                        <button
                            :disabled="processing"
                            class="rounded-lg bg-teal-600 px-5 py-2 text-sm font-bold text-white disabled:opacity-50"
                        >
                            {{ editingTagId ? 'Save changes' : 'Create tag' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
