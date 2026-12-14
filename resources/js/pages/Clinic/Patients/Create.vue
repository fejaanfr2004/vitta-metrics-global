<script setup>
import AuthenticatedLayout from '../../../layouts/AuthenticatedLayout.vue'

defineOptions({
    layout: AuthenticatedLayout,
})

import { Head, Link, useForm } from '@inertiajs/vue3'

const props = defineProps({
    unit: Object,
})

const form = useForm({
    first_name: '',
    last_name: '',
    date_of_birth: '',
    sex: '',
    email: '',
    phone: '',
    address: '',
    confirm_duplicate: false,
})

function submit() {
    form.post(`/clinic/${props.unit.id}/patients`, {
        onError: (errors) => {
            if (errors.duplicate_confirmation) {
                form.confirm_duplicate = false
            }
        },
    })
}
</script>

<template>
    <Head title="Register Patient" />

    <div class="min-h-screen bg-[#0d0d0d] p-6 text-white md:p-8">

        <!-- Header -->
        <div class="mb-8">
            <p class="mb-2 text-sm text-[#d4af72]">
                {{ unit.name }}
            </p>

            <h1 class="text-3xl font-bold">
                Register New Patient
            </h1>

            <p class="mt-2 text-sm text-gray-400">
                Enter the patient's basic information below.
            </p>
        </div>

        <!-- Form -->
        <form
            @submit.prevent="submit"
            class="max-w-3xl rounded-xl border border-[#292929] bg-[#171717] p-6 md:p-8"
        >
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
                        placeholder="Enter first name"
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
                        placeholder="Enter last name"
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
                        placeholder="patient@example.com"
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
                        placeholder="Enter phone number"
                        class="w-full rounded-lg border border-[#333] bg-[#0d0d0d] px-4 py-3 text-white outline-none focus:border-[#d4af72]"
                    />

                    <p v-if="form.errors.phone" class="mt-2 text-sm text-red-400">
                        {{ form.errors.phone }}
                    </p>
                </div>

                <!-- Address -->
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

            <!-- Duplicate warning -->
            <div
                v-if="form.errors.duplicate_confirmation"
                class="mt-8 rounded-xl border border-amber-500/40 bg-amber-500/10 p-5"
            >
                <div class="flex items-start gap-3">
                    <div class="text-xl text-amber-400">
                        ⚠
                    </div>

                    <div>
                        <h2 class="font-semibold text-amber-300">
                            Possible Duplicate Patient
                        </h2>

                        <p class="mt-2 text-sm leading-6 text-gray-300">
                            {{ form.errors.duplicate_confirmation }}
                        </p>

                        <label class="mt-4 flex cursor-pointer items-start gap-3">
                            <input
                                v-model="form.confirm_duplicate"
                                type="checkbox"
                                class="mt-1 h-4 w-4 accent-[#d4af72]"
                            />

                            <span class="text-sm text-gray-200">
                                I have reviewed the possible duplicate warning
                                and confirm that this should be registered as
                                a separate patient record.
                            </span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Buttons -->
            <div class="mt-8 flex flex-col-reverse gap-3 border-t border-[#292929] pt-6 sm:flex-row sm:justify-end">

                <Link
                    :href="`/clinic/${unit.id}/patients`"
                    class="rounded-lg border border-[#444] px-6 py-3 text-center font-medium text-gray-300 transition hover:bg-[#252525]"
                >
                    Cancel
                </Link>

                <button
                    type="submit"
                    :disabled="form.processing || (form.errors.duplicate_confirmation && !form.confirm_duplicate)"
                    class="rounded-lg bg-[#d4af72] px-6 py-3 font-semibold text-black transition hover:bg-[#f0d39e] disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {{ form.processing ? 'Saving...' : 'Save Patient' }}
                </button>

            </div>
        </form>

    </div>
</template>
