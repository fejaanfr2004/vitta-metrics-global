<script setup>
import AuthenticatedLayout from '../../../../layouts/AuthenticatedLayout.vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { computed } from 'vue'

defineOptions({
    layout: AuthenticatedLayout,
})

const props = defineProps({
    unit: Object,
    patient: Object,
    events: Array,
    latestStates: Array,
    canManage: Boolean,
})

const consentTypes = [
    { value: 'treatment', label: 'Treatment' },
    { value: 'data_processing', label: 'Data Processing' },
    { value: 'marketing', label: 'Marketing' },
    { value: 'data_sharing', label: 'Data Sharing' },
    { value: 'other', label: 'Other' },
]

const form = useForm({
    consent_type: 'treatment',
    action: 'granted',
    policy_version: '',
    notes: '',
})

const latestStateByType = computed(() => {
    return Object.fromEntries(
        props.latestStates.map(event => [event.consent_type, event])
    )
})

const withdrawalAllowed = computed(() => {
    return latestStateByType.value[form.consent_type]?.action === 'granted'
})

function typeLabel(value) {
    return consentTypes.find(type => type.value === value)?.label || value
}

function formatDate(value) {
    if (!value) return 'Date unavailable'

    return new Intl.DateTimeFormat(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value))
}

function submit() {
    form.post(
        `/clinic/${props.unit.id}/patients/${props.patient.id}/consents`,
        {
            preserveScroll: true,
            onSuccess: () => {
                form.reset('notes')
            },
        }
    )
}
</script>

<template>
    <Head title="Patient Consent History" />

    <div class="min-h-screen bg-[#0d0d0d] p-6 text-white md:p-8">
        <!-- Header -->
        <div class="mb-8 flex flex-col justify-between gap-4 md:flex-row md:items-center">
            <div>
                <p class="mb-2 text-sm text-[#d4af72]">
                    {{ unit.name }}
                </p>

                <h1 class="text-3xl font-bold">
                    Consent Management
                </h1>

                <p class="mt-2 text-sm text-gray-400">
                    Review and manage recorded patient consent decisions.
                </p>

                <p class="mt-3 text-sm text-gray-300">
                    Patient:
                    <span class="font-semibold text-white">
                        {{ patient.first_name }} {{ patient.last_name }}
                    </span>
                    <span class="ml-2 text-gray-500">
                        #{{ patient.id }}
                    </span>
                </p>
            </div>

            <Link
                :href="`/clinic/${unit.id}/patients/${patient.id}`"
                class="rounded-lg border border-[#444] px-5 py-3 text-center font-medium text-gray-300 transition hover:bg-[#252525]"
            >
                Back to Patient Profile
            </Link>
        </div>

        <!-- Current consent status -->
        <section class="mb-8">
            <div class="mb-4">
                <h2 class="text-xl font-semibold">
                    Current Consent Status
                </h2>

                <p class="mt-1 text-sm text-gray-400">
                    Latest recorded decision for each consent category.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <div
                    v-for="type in consentTypes"
                    :key="type.value"
                    class="rounded-xl border border-[#292929] bg-[#171717] p-5"
                >
                    <p class="text-sm font-medium text-gray-400">
                        {{ type.label }}
                    </p>

                    <template v-if="latestStateByType[type.value]">
                        <span
                            class="mt-3 inline-flex rounded-full px-3 py-1 text-xs font-semibold"
                            :class="latestStateByType[type.value].action === 'granted'
                                ? 'bg-emerald-900/40 text-emerald-400'
                                : 'bg-red-900/40 text-red-400'"
                        >
                            {{ latestStateByType[type.value].action === 'granted'
                                ? 'Granted'
                                : 'Withdrawn' }}
                        </span>

                        <p class="mt-3 text-xs text-gray-500">
                            {{ formatDate(latestStateByType[type.value].occurred_at) }}
                        </p>
                    </template>

                    <template v-else>
                        <span class="mt-3 inline-flex rounded-full bg-gray-800 px-3 py-1 text-xs font-semibold text-gray-400">
                            Not recorded
                        </span>

                        <p class="mt-3 text-xs text-gray-500">
                            No consent event available.
                        </p>
                    </template>
                </div>
            </div>
        </section>

        <!-- Record consent form -->
        <section
            v-if="canManage"
            class="mb-8 rounded-xl border border-[#292929] bg-[#171717] p-6 md:p-8"
        >
            <div class="mb-6 border-b border-[#292929] pb-5">
                <h2 class="text-xl font-semibold">
                    Record Consent Decision
                </h2>

                <p class="mt-2 text-sm text-gray-400">
                    Record a new consent grant or withdrawal. Previous events are preserved.
                </p>
            </div>

            <form @submit.prevent="submit">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-300">
                            Consent Category *
                        </label>

                        <select
                            v-model="form.consent_type"
                            class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-[#d4af72]"
                        >
                            <option
                                v-for="type in consentTypes"
                                :key="type.value"
                                :value="type.value"
                            >
                                {{ type.label }}
                            </option>
                        </select>

                        <p v-if="form.errors.consent_type" class="mt-2 text-sm text-red-400">
                            {{ form.errors.consent_type }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-300">
                            Decision *
                        </label>

                        <select
                            v-model="form.action"
                            class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-[#d4af72]"
                        >
                            <option value="granted">
                                Grant Consent
                            </option>

                            <option
                                value="withdrawn"
                                :disabled="!withdrawalAllowed"
                            >
                                Withdraw Consent
                            </option>
                        </select>

                        <p v-if="form.errors.action" class="mt-2 text-sm text-red-400">
                            {{ form.errors.action }}
                        </p>

                        <p
                            v-if="form.action === 'withdrawn' && !withdrawalAllowed"
                            class="mt-2 text-xs text-amber-400"
                        >
                            This category has no currently recorded grant to withdraw.
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-300">
                            Policy Version *
                        </label>

                        <input
                            v-model="form.policy_version"
                            type="text"
                            maxlength="50"
                            required
                            placeholder="Example: policy-v1.0"
                            class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-[#d4af72]"
                        />

                        <p v-if="form.errors.policy_version" class="mt-2 text-sm text-red-400">
                            {{ form.errors.policy_version }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-300">
                            Notes
                        </label>

                        <textarea
                            v-model="form.notes"
                            rows="3"
                            maxlength="2000"
                            placeholder="Optional supporting notes"
                            class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-[#d4af72]"
                        ></textarea>

                        <p v-if="form.errors.notes" class="mt-2 text-sm text-red-400">
                            {{ form.errors.notes }}
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex justify-end border-t border-[#292929] pt-6">
                    <button
                        type="submit"
                        :disabled="form.processing || (form.action === 'withdrawn' && !withdrawalAllowed)"
                        class="rounded-lg bg-[#d4af72] px-6 py-3 font-semibold text-black transition hover:bg-[#f0d39e] disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ form.processing ? 'Saving...' : 'Record Consent Decision' }}
                    </button>
                </div>
            </form>
        </section>

        <!-- Read-only information -->
        <div
            v-else
            class="mb-8 rounded-xl border border-[#292929] bg-[#171717] p-5 text-sm text-gray-400"
        >
            You have read-only access to this patient's consent history.
        </div>

        <!-- Event history -->
        <section class="rounded-xl border border-[#292929] bg-[#171717] p-6 md:p-8">
            <div class="mb-6 border-b border-[#292929] pb-5">
                <h2 class="text-xl font-semibold">
                    Consent Event History
                </h2>

                <p class="mt-2 text-sm text-gray-400">
                    Chronological record of consent decisions.
                </p>
            </div>

            <div
                v-if="events.length === 0"
                class="rounded-lg border border-dashed border-[#444] px-5 py-12 text-center"
            >
                <h3 class="font-semibold text-gray-300">
                    No Consent Events
                </h3>

                <p class="mt-2 text-sm text-gray-500">
                    No consent decisions have been recorded for this patient.
                </p>
            </div>

            <div v-else class="space-y-4">
                <article
                    v-for="event in events"
                    :key="event.id"
                    class="rounded-lg border border-[#303030] bg-[#101010] p-5"
                >
                    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                        <div>
                            <h3 class="font-semibold text-white">
                                {{ typeLabel(event.consent_type) }}
                            </h3>

                            <span
                                class="mt-2 inline-flex rounded-full px-3 py-1 text-xs font-semibold"
                                :class="event.action === 'granted'
                                    ? 'bg-emerald-900/40 text-emerald-400'
                                    : 'bg-red-900/40 text-red-400'"
                            >
                                {{ event.action === 'granted' ? 'Granted' : 'Withdrawn' }}
                            </span>
                        </div>

                        <p class="text-sm text-gray-400">
                            {{ formatDate(event.occurred_at) }}
                        </p>
                    </div>

                    <div class="mt-5 grid grid-cols-1 gap-4 border-t border-[#292929] pt-4 sm:grid-cols-2">
                        <div>
                            <p class="text-xs text-gray-500">
                                Policy Version
                            </p>

                            <p class="mt-1 text-sm text-gray-200">
                                {{ event.policy_version }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-gray-500">
                                Recorded By
                            </p>

                            <p class="mt-1 text-sm text-gray-200">
                                {{ event.recorded_by || 'Unknown user' }}
                            </p>
                        </div>

                        <div v-if="event.notes" class="sm:col-span-2">
                            <p class="text-xs text-gray-500">
                                Notes
                            </p>

                            <p class="mt-1 whitespace-pre-line break-words text-sm text-gray-300">
                                {{ event.notes }}
                            </p>
                        </div>
                    </div>
                </article>
            </div>
        </section>

        <p class="mt-6 text-xs leading-relaxed text-gray-500">
            This event history records decisions entered into the system. It does not
            independently establish that consent was legally valid or that all
            jurisdiction-specific compliance obligations have been met.
        </p>
    </div>
</template>
