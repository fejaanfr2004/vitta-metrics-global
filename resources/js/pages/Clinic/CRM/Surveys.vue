<script setup>
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../../layouts/AuthenticatedLayout.vue';

defineOptions({ layout: AuthenticatedLayout });

defineProps({
    unit: Object,
    metrics: Object,
    invitations: Object,
});

function formatDate(value) {
    if (!value) return '—';

    return new Intl.DateTimeFormat('en-IN', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
}

async function copySurveyLink(url) {
    try {
        await navigator.clipboard.writeText(url);
        window.alert('Patient feedback link copied.');
    } catch {
        window.prompt('Copy this patient feedback link:', url);
    }
}

function visitPage(url) {
    if (url) router.visit(url, { preserveScroll: true });
}
</script>

<template>
    <Head title="NPS & Patient Satisfaction" />

    <div class="min-h-screen bg-slate-100 px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-7">

            <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-teal-700">
                        Patient relationship management
                    </p>

                    <h1 class="mt-2 text-3xl font-bold text-slate-900">
                        NPS & Patient Satisfaction
                    </h1>

                    <p class="mt-2 text-sm text-slate-500">
                        Feedback reports and patient survey links · {{ unit.name }}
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
                <p class="font-bold">Survey links are generated automatically when appointments are completed.</p>
                <p class="mt-1">
                    Share the private patient link manually. Email, SMS and WhatsApp delivery are not connected.
                    Each invitation expires after 30 days and accepts one response.
                </p>
            </div>

            <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Total responses</p>
                    <p class="mt-2 text-3xl font-bold text-slate-900">
                        {{ metrics.total_responses }}
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Net Promoter Score</p>
                    <p class="mt-2 text-3xl font-bold text-teal-700">
                        {{ metrics.nps === null ? '—' : metrics.nps }}
                    </p>
                    <p class="mt-1 text-xs text-slate-400">Promoter percentage minus detractor percentage</p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Average satisfaction</p>
                    <p class="mt-2 text-3xl font-bold text-slate-900">
                        {{ metrics.average_satisfaction === null ? '—' : `${metrics.average_satisfaction} / 5` }}
                    </p>
                </div>
            </section>

            <section class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
                    <p class="text-sm font-semibold text-emerald-800">Promoters · 9–10</p>
                    <p class="mt-2 text-3xl font-bold text-emerald-900">
                        {{ metrics.promoters }}
                    </p>
                </div>

                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
                    <p class="text-sm font-semibold text-amber-800">Passives · 7–8</p>
                    <p class="mt-2 text-3xl font-bold text-amber-900">
                        {{ metrics.passives }}
                    </p>
                </div>

                <div class="rounded-2xl border border-rose-200 bg-rose-50 p-5">
                    <p class="text-sm font-semibold text-rose-800">Detractors · 0–6</p>
                    <p class="mt-2 text-3xl font-bold text-rose-900">
                        {{ metrics.detractors }}
                    </p>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="font-bold text-slate-900">Patient survey invitations</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Survey links created after completed appointments.
                    </p>
                </div>

                <div v-if="invitations.data?.length" class="overflow-x-auto">
                    <table class="w-full min-w-[850px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Patient</th>
                                <th class="px-5 py-3">Created</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">NPS</th>
                                <th class="px-5 py-3">Satisfaction</th>
                                <th class="px-5 py-3">Patient link</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="invitation in invitations.data" :key="invitation.id">
                                <td class="px-5 py-4 font-semibold text-slate-900">
                                    {{ invitation.patient_name }}
                                </td>

                                <td class="px-5 py-4 text-slate-500">
                                    {{ formatDate(invitation.created_at) }}
                                </td>

                                <td class="px-5 py-4">
                                    <span
                                        class="rounded-full px-3 py-1 text-xs font-semibold"
                                        :class="{
                                            'bg-amber-100 text-amber-800': invitation.status === 'pending',
                                            'bg-emerald-100 text-emerald-800': invitation.status === 'responded',
                                            'bg-rose-100 text-rose-800': invitation.status === 'expired'
                                        }"
                                    >
                                        {{ invitation.status }}
                                    </span>
                                </td>

                                <td class="px-5 py-4 text-slate-700">
                                    {{ invitation.response?.nps_score ?? '—' }}
                                </td>

                                <td class="px-5 py-4 text-slate-700">
                                    {{ invitation.response?.satisfaction_score ?? '—' }}
                                    <span v-if="invitation.response">/ 5</span>
                                </td>

                                <td class="px-5 py-4">
                                    <button
                                        v-if="invitation.status === 'pending'"
                                        type="button"
                                        @click="copySurveyLink(invitation.survey_url)"
                                        class="rounded-lg border border-teal-200 bg-teal-50 px-3 py-2 text-xs font-semibold text-teal-700 hover:bg-teal-100"
                                    >
                                        Copy patient link
                                    </button>
                                    <span v-else class="text-xs text-slate-400">Unavailable</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="px-5 py-14 text-center">
                    <h3 class="font-semibold text-slate-800">No survey invitations yet</h3>
                    <p class="mt-2 text-sm text-slate-500">
                        Complete an appointment to generate the first feedback invitation.
                    </p>
                </div>

                <div
                    v-if="invitations.last_page > 1"
                    class="flex flex-wrap justify-center gap-2 border-t border-slate-200 p-4"
                >
                    <button
                        v-for="link in invitations.links"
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
</template>
