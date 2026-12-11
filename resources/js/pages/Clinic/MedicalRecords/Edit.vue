<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../../layouts/AuthenticatedLayout.vue';

defineOptions({
    layout: AuthenticatedLayout,
});

const props = defineProps({
    unit: Object,
    patient: Object,
    medicalRecord: Object,
});

const form = useForm({
    record_date: props.medicalRecord.record_date,
    diagnosis: props.medicalRecord.diagnosis || '',
    symptoms: props.medicalRecord.symptoms || '',
    clinical_notes: props.medicalRecord.clinical_notes || '',
    treatment_plan: props.medicalRecord.treatment_plan || '',
    follow_up_date: props.medicalRecord.follow_up_date || '',
});

function submit() {
    form.put(
        `/clinic/${props.unit.id}/patients/${props.patient.id}/medical-records/${props.medicalRecord.id}`
    );
}
</script>

<template>
    <Head title="Edit Medical Record" />

    <div class="min-h-screen bg-[#0d0d0d] p-6 text-white md:p-8">
        <div class="mb-8">
            <p class="mb-2 text-sm text-teal-400">{{ unit.name }}</p>

            <h1 class="text-3xl font-bold">Edit Medical Record</h1>

            <p class="mt-2 text-sm text-gray-400">
                {{ patient.first_name }} {{ patient.last_name }}
                · Record ID #{{ medicalRecord.id }}
            </p>
        </div>

        <form
            @submit.prevent="submit"
            class="max-w-4xl rounded-xl border border-[#292929] bg-[#171717] p-6 md:p-8"
        >
            <div class="mb-6 rounded-lg border border-amber-700/40 bg-amber-950/20 p-4">
                <p class="font-semibold text-amber-300">
                    Medical Record Version History
                </p>

                <p class="mt-1 text-sm text-amber-200/80">
                    Saving changes creates a new historical version.
                    Previous saved versions are preserved.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-300">
                        Consultation Date *
                    </label>

                    <input
                        v-model="form.record_date"
                        type="date"
                        :max="new Date().toISOString().slice(0, 10)"
                        required
                        class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
                    />

                    <p v-if="form.errors.record_date" class="mt-2 text-sm text-red-400">
                        {{ form.errors.record_date }}
                    </p>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-300">
                        Follow-up Date
                    </label>

                    <input
                        v-model="form.follow_up_date"
                        type="date"
                        :min="form.record_date || undefined"
                        class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
                    />

                    <p v-if="form.errors.follow_up_date" class="mt-2 text-sm text-red-400">
                        {{ form.errors.follow_up_date }}
                    </p>
                </div>

                <div class="md:col-span-2">
                    <label class="mb-2 block text-sm font-medium text-gray-300">
                        Diagnosis *
                    </label>

                    <textarea
                        v-model="form.diagnosis"
                        rows="3"
                        maxlength="10000"
                        required
                        class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
                    ></textarea>

                    <p v-if="form.errors.diagnosis" class="mt-2 text-sm text-red-400">
                        {{ form.errors.diagnosis }}
                    </p>
                </div>

                <div class="md:col-span-2">
                    <label class="mb-2 block text-sm font-medium text-gray-300">
                        Symptoms
                    </label>

                    <textarea
                        v-model="form.symptoms"
                        rows="3"
                        maxlength="10000"
                        placeholder="Describe the patient's symptoms..."
                        class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
                    ></textarea>

                    <p v-if="form.errors.symptoms" class="mt-2 text-sm text-red-400">
                        {{ form.errors.symptoms }}
                    </p>
                </div>

                <div class="md:col-span-2">
                    <label class="mb-2 block text-sm font-medium text-gray-300">
                        Clinical Notes
                    </label>

                    <textarea
                        v-model="form.clinical_notes"
                        rows="5"
                        maxlength="20000"
                        placeholder="Enter clinical observations..."
                        class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
                    ></textarea>

                    <p v-if="form.errors.clinical_notes" class="mt-2 text-sm text-red-400">
                        {{ form.errors.clinical_notes }}
                    </p>
                </div>

                <div class="md:col-span-2">
                    <label class="mb-2 block text-sm font-medium text-gray-300">
                        Treatment Plan
                    </label>

                    <textarea
                        v-model="form.treatment_plan"
                        rows="4"
                        maxlength="20000"
                        placeholder="Enter the treatment plan..."
                        class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-teal-500"
                    ></textarea>

                    <p v-if="form.errors.treatment_plan" class="mt-2 text-sm text-red-400">
                        {{ form.errors.treatment_plan }}
                    </p>
                </div>
            </div>

            <div class="mt-8 flex flex-col-reverse gap-3 border-t border-[#292929] pt-6 sm:flex-row sm:justify-end">
                <Link
                    :href="`/clinic/${unit.id}/patients/${patient.id}/medical-records/${medicalRecord.id}`"
                    class="rounded-lg border border-[#444] px-6 py-3 text-center font-medium text-gray-300 hover:bg-[#252525]"
                >
                    Cancel
                </Link>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded-lg bg-teal-600 px-6 py-3 font-semibold text-white transition hover:bg-teal-700 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {{ form.processing ? 'Updating...' : 'Save New Version' }}
                </button>
            </div>
        </form>
    </div>
</template>
