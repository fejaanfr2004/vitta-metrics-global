<script setup>
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    clinicName: String,
    patientFirstName: String,
    status: String,
    expiresAt: String,
});

const token = window.location.pathname.split('/').filter(Boolean).pop();

const form = useForm({
    nps_score: null,
    satisfaction_score: '',
    feedback: '',
});

function submit() {
    form.post(`/patient-feedback/${token}`, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Patient Feedback" />

    <main class="flex min-h-screen items-center justify-center bg-slate-100 px-4 py-10">
        <section class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-9">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-teal-700">
                Patient experience
            </p>

            <h1 class="mt-3 text-2xl font-bold text-slate-900">
                {{ clinicName }}
            </h1>

            <div v-if="status === 'responded'" class="mt-8 rounded-xl bg-emerald-50 p-6 text-center">
                <h2 class="text-xl font-bold text-emerald-900">Thank you for your feedback!</h2>
                <p class="mt-2 text-sm text-emerald-800">
                    Your response has been securely recorded.
                </p>
            </div>

            <div v-else-if="status !== 'pending'" class="mt-8 rounded-xl bg-amber-50 p-6 text-center">
                <h2 class="text-xl font-bold text-amber-900">This survey link is no longer active.</h2>
                <p class="mt-2 text-sm text-amber-800">
                    Please contact the clinic if you need another feedback link.
                </p>
            </div>

            <div v-else class="mt-7">
                <p class="text-sm leading-6 text-slate-600">
                    Hello {{ patientFirstName }}. Thank you for visiting us.
                    Please share your experience to help us improve our service.
                </p>

                <form @submit.prevent="submit" class="mt-7 space-y-7">
                    <div>
                        <label class="block font-bold text-slate-900">
                            How likely are you to recommend our clinic to friends or family?
                        </label>
                        <p class="mt-1 text-xs text-slate-500">
                            0 means not at all likely. 10 means extremely likely.
                        </p>

                        <div class="mt-4 grid grid-cols-6 gap-2 sm:grid-cols-11">
                            <button
                                v-for="score in 11"
                                :key="score - 1"
                                type="button"
                                @click="form.nps_score = score - 1"
                                class="rounded-lg border py-3 text-sm font-bold transition"
                                :class="form.nps_score === score - 1 ? 'border-teal-600 bg-teal-600 text-white' : 'border-slate-200 bg-white text-slate-700 hover:border-teal-400'"
                            >
                                {{ score - 1 }}
                            </button>
                        </div>

                        <p v-if="form.errors.nps_score" class="mt-2 text-sm text-red-600">
                            {{ form.errors.nps_score }}
                        </p>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-900">
                            How satisfied were you with your experience?
                        </label>

                        <select
                            v-model="form.satisfaction_score"
                            required
                            class="mt-3 w-full rounded-lg border border-slate-300 px-3 py-3 text-sm"
                        >
                            <option value="">Select a rating</option>
                            <option value="1">1 — Very dissatisfied</option>
                            <option value="2">2 — Dissatisfied</option>
                            <option value="3">3 — Neither satisfied nor dissatisfied</option>
                            <option value="4">4 — Satisfied</option>
                            <option value="5">5 — Very satisfied</option>
                        </select>

                        <p v-if="form.errors.satisfaction_score" class="mt-2 text-sm text-red-600">
                            {{ form.errors.satisfaction_score }}
                        </p>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-900">
                            Additional feedback (optional)
                        </label>

                        <textarea
                            v-model="form.feedback"
                            maxlength="2000"
                            rows="4"
                            placeholder="Tell us about your experience..."
                            class="mt-3 w-full rounded-lg border border-slate-300 px-3 py-3 text-sm"
                        ></textarea>

                        <p v-if="form.errors.feedback" class="mt-2 text-sm text-red-600">
                            {{ form.errors.feedback }}
                        </p>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing || form.nps_score === null || !form.satisfaction_score"
                        class="w-full rounded-xl bg-teal-600 px-5 py-3 font-bold text-white hover:bg-teal-700 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ form.processing ? 'Submitting...' : 'Submit feedback' }}
                    </button>
                </form>
            </div>

            <p class="mt-8 border-t border-slate-100 pt-5 text-xs leading-5 text-slate-400">
                Your feedback is used to evaluate service quality. Please do not include
                medical records, passwords, or other sensitive personal information.
            </p>
        </section>
    </main>
</template>
