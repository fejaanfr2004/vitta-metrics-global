<script setup>
import AuthenticatedLayout from '../../../../layouts/AuthenticatedLayout.vue'
import { Head, Link } from '@inertiajs/vue3'

defineOptions({
    layout: AuthenticatedLayout,
})

defineProps({
    unit: Object,
    patient: Object,
    events: Object,
})

const fieldLabels = {
    first_name: 'First Name',
    last_name: 'Last Name',
    date_of_birth: 'Date of Birth',
    sex: 'Sex',
    email: 'Email Address',
    phone: 'Phone Number',
    address: 'Address',
}

function actionLabel(action) {
    if (action === 'created') return 'Patient Registered'
    if (action === 'updated') return 'Patient Information Updated'
    return action
}

function fieldLabel(field) {
    return fieldLabels[field] || field
}
</script>

<template>
    <Head title="Patient Audit History" />

    <div class="min-h-screen bg-[#0d0d0d] p-6 text-white md:p-8">
        <div class="mb-8 flex flex-col justify-between gap-4 md:flex-row md:items-center">
            <div>
                <p class="mb-2 text-sm text-[#d4af72]">
                    {{ unit.name }}
                </p>

                <h1 class="text-3xl font-bold">
                    Patient Audit History
                </h1>

                <p class="mt-2 text-sm text-gray-400">
                    Read-only history of patient registration and information changes.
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

        <section class="rounded-xl border border-[#292929] bg-[#171717] p-6 md:p-8">
            <div class="mb-6 border-b border-[#292929] pb-5">
                <h2 class="text-xl font-semibold">
                    Audit Events
                </h2>

                <p class="mt-2 text-sm text-gray-400">
                    Events are shown newest first. Times use the clinic timezone:
                    {{ unit.timezone || 'UTC' }}.
                </p>
            </div>

            <div
                v-if="events.data.length === 0"
                class="rounded-lg border border-dashed border-[#444] p-8 text-center"
            >
                <p class="font-medium text-gray-300">
                    No audit events found.
                </p>

                <p class="mt-2 text-sm text-gray-500">
                    Patient registration and future profile changes will appear here.
                </p>
            </div>

            <div v-else class="space-y-4">
                <article
                    v-for="event in events.data"
                    :key="event.id"
                    class="rounded-lg border border-[#303030] bg-[#101010] p-5"
                >
                    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                        <div>
                            <span
                                class="inline-flex rounded-full px-3 py-1 text-xs font-semibold"
                                :class="event.action === 'created'
                                    ? 'bg-emerald-900/40 text-emerald-400'
                                    : 'bg-blue-900/40 text-blue-400'"
                            >
                                {{ actionLabel(event.action) }}
                            </span>

                            <p class="mt-3 text-sm text-gray-400">
                                Recorded by
                            </p>

                            <p class="mt-1 font-medium text-white">
                                {{ event.recorded_by }}
                            </p>
                        </div>

                        <div class="sm:text-right">
                            <p class="text-xs text-gray-500">
                                Event time
                            </p>

                            <p class="mt-1 text-sm font-medium text-gray-300">
                                {{ event.occurred_at }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-5 border-t border-[#292929] pt-4">
                        <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-500">
                            Recorded fields
                        </p>

                        <div class="flex flex-wrap gap-2">
                            <span
                                v-for="field in event.changed_fields"
                                :key="field"
                                class="rounded-md border border-[#454545] bg-[#202020] px-3 py-2 text-sm text-gray-300"
                            >
                                {{ fieldLabel(field) }}
                            </span>

                            <span
                                v-if="!event.changed_fields?.length"
                                class="text-sm text-gray-500"
                            >
                                No field details recorded.
                            </span>
                        </div>
                    </div>
                </article>
            </div>

            <div
                v-if="events.links.length > 3"
                class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-[#292929] pt-5"
            >
                <p class="text-sm text-gray-500">
                    Showing {{ events.from }}–{{ events.to }} of {{ events.total }} events
                </p>

                <div class="flex flex-wrap gap-2">
                    <template
                        v-for="link in events.links"
                        :key="link.label"
                    >
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            class="rounded-lg border px-3 py-2 text-sm transition"
                            :class="link.active
                                ? 'border-[#d4af72] bg-[#d4af72] text-black'
                                : 'border-[#444] text-gray-300 hover:bg-[#252525]'"
                        >
                            <span v-html="link.label"></span>
                        </Link>

                        <span
                            v-else
                            class="rounded-lg border border-[#292929] px-3 py-2 text-sm text-gray-600"
                        >
                            <span v-html="link.label"></span>
                        </span>
                    </template>
                </div>
            </div>
        </section>

        <div class="mt-6 rounded-lg border border-[#292929] bg-[#171717] p-5">
            <h3 class="font-semibold text-[#d4af72]">
                Audit privacy
            </h3>

            <p class="mt-2 text-sm leading-6 text-gray-400">
                This history records the names of changed fields, the staff member
                responsible, and the event time. It deliberately does not display
                previous or new patient information values. Audit events are
                intended to be append-only and cannot be edited or deleted here.
            </p>
        </div>
    </div>
</template>
