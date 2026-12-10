
<script setup>
import AuthenticatedLayout from '../../../layouts/AuthenticatedLayout.vue'

defineOptions({
    layout: AuthenticatedLayout,
})

import { Head, Link, useForm } from '@inertiajs/vue3'

const props = defineProps({
    unit: Object,
    patient: Object,
})

const form = useForm({
    first_name: props.patient.first_name || '',
    last_name: props.patient.last_name || '',
    date_of_birth: props.patient.date_of_birth || '',
    sex: props.patient.sex || '',
    email: props.patient.email || '',
    phone: props.patient.phone || '',
    address: props.patient.address || '',
})

function submit() {
    form.put(`/clinic/${props.unit.id}/patients/${props.patient.id}`)
}
</script>

<template>
    <Head title="Edit Patient" />

    <div class="min-h-screen bg-[#0d0d0d] p-6 text-white md:p-8">

        <!-- Header -->
        <div class="mb-8">
            <p class="mb-2 text-sm text-[#d4af72]">
                {{ unit.name }}
            </p>

            <h1 class="text-3xl font-bold">
                Edit Patient
            </h1>

            <p class="mt-2 text-sm text-gray-400">
                Update the patient's registered information.
            </p>
        </div>

        <!-- Form -->
        <form
            @submit.prevent="submit"
            class="max-w-3xl rounded-xl border border-[#292929] bg-[#171717] p-6 md:p-8"
        >
            <div class="mb-6 border-b border-[#292929] pb-5">
                <p class="text-sm text-gray-400">Patient ID</p>
                <p class="mt-1 font-semibold text-[#d4af72]">
                    #{{ patient.id }}
                </p>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

                <!-- First Name -->
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-300">
                        First Name *
                    </label>

                    <input
                        v-model="form.first_name"
                        type="text"
                        maxlength="100"
                        required
                        class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-[#d4af72]"
                    />

                    <p v-if="form.errors.first_name" class="mt-2 text-sm text-red-400">
                        {{ form.errors.first_name }}
                    </p>
                </div>

                <!-- Last Name -->
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-300">
                        Last Name
                    </label>

                    <input
                        v-model="form.last_name"
                        type="text"
                        maxlength="100"
                        class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-[#d4af72]"
                    />

                    <p v-if="form.errors.last_name" class="mt-2 text-sm text-red-400">
                        {{ form.errors.last_name }}
                    </p>
                </div>

                <!-- Date of Birth -->
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-300">
                        Date of Birth
                    </label>

                    <input
                        v-model="form.date_of_birth"
                        type="date"
                        :max="new Date().toISOString().split('T')[0]"
                        class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-[#d4af72]"
                    />

                    <p v-if="form.errors.date_of_birth" class="mt-2 text-sm text-red-400">
                        {{ form.errors.date_of_birth }}
                    </p>
                </div>

                <!-- Sex -->
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-300">
                        Sex
                    </label>

                    <select
                        v-model="form.sex"
                        class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-[#d4af72]"
                    >
                        <option value="">Select</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                        <option value="other">Other</option>
                        <option value="prefer_not_to_say">Prefer not to say</option>
                    </select>

                    <p v-if="form.errors.sex" class="mt-2 text-sm text-red-400">
                        {{ form.errors.sex }}
                    </p>
                </div>

                <!-- Email -->
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-300">
                        Email Address
                    </label>

                    <input
                        v-model="form.email"
                        type="email"
                        maxlength="190"
                        class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-[#d4af72]"
                    />

                    <p v-if="form.errors.email" class="mt-2 text-sm text-red-400">
                        {{ form.errors.email }}
                    </p>
                </div>

                <!-- Phone -->
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-300">
                        Phone Number
                    </label>

                    <input
                        v-model="form.phone"
                        type="tel"
                        maxlength="30"
                        class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-[#d4af72]"
                    />

                    <p v-if="form.errors.phone" class="mt-2 text-sm text-red-400">
                        {{ form.errors.phone }}
                    </p>
                </div>

                <div class="md:col-span-2">
                    <label class="mb-2 block text-sm font-medium text-gray-300">
                        Address (Optional)
                    </label>

                    <textarea
                        v-model="form.address"
                        maxlength="2000"
                        rows="3"
                        placeholder="Enter patient's full address"
                        class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-[#d4af72]"
                    ></textarea>

                    <p v-if="form.errors.address" class="mt-2 text-sm text-red-400">
                        {{ form.errors.address }}
                    </p>
                </div>

            </div>

            <!-- Buttons -->
            <div class="mt-8 flex flex-col-reverse gap-3 border-t border-[#292929] pt-6 sm:flex-row sm:justify-end">

                <Link
                    :href="`/clinic/${unit.id}/patients/${patient.id}`"
                    class="rounded-lg border border-[#444] px-6 py-3 text-center font-medium text-gray-300 transition hover:bg-[#252525]"
                >
                    Cancel
                </Link>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded-lg bg-[#d4af72] px-6 py-3 font-semibold text-black transition hover:bg-[#f0d39e] disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {{ form.processing ? 'Updating...' : 'Update Patient' }}
                </button>

            </div>
        </form>

    </div>
</template>

