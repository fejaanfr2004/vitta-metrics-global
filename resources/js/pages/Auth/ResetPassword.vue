
<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    token: String,
    email: String,
});

const showPassword = ref(false);
const showConfirmation = ref(false);

const form = useForm({
    token: props.token,
    email: props.email || '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post('/reset-password', {
        onSuccess: () => {
            form.reset('password', 'password_confirmation');
        },
    });
};
</script>

<template>
    <Head title="Reset Password | Vitta Metrics Global" />

    <div class="min-h-screen flex items-center justify-center bg-slate-50 px-6 py-12">
        <div class="w-full max-w-md">

            <div class="text-center mb-8">
                <div class="mx-auto w-14 h-14 rounded-2xl bg-teal-500 flex items-center justify-center text-white font-bold text-2xl">
                    V
                </div>

                <h1 class="mt-5 text-2xl font-bold text-slate-900">
                    Create a new password
                </h1>

                <p class="mt-3 text-slate-500">
                    Choose a strong password for your Vitta Metrics account.
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">

                <form @submit.prevent="submit" class="space-y-5">

                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-sm font-semibold text-slate-700 mb-2">
                            Email address
                        </label>

                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            autocomplete="email"
                            required
                            class="w-full rounded-xl border border-slate-200 px-4 py-3.5 outline-none focus:border-teal-500 focus:ring-4 focus:ring-teal-500/10"
                            :class="{ 'border-red-500': form.errors.email }"
                        />

                        <p v-if="form.errors.email" class="mt-2 text-sm text-red-600">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <!-- New password -->
                    <div>
                        <label for="password" class="block text-sm font-semibold text-slate-700 mb-2">
                            New password
                        </label>

                        <div class="relative">
                            <input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                autocomplete="new-password"
                                required
                                placeholder="Enter new password"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3.5 pr-14 outline-none focus:border-teal-500 focus:ring-4 focus:ring-teal-500/10"
                                :class="{ 'border-red-500': form.errors.password }"
                            />

                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                class="absolute inset-y-0 right-0 px-4 text-sm font-semibold text-teal-700"
                            >
                                {{ showPassword ? 'Hide' : 'Show' }}
                            </button>
                        </div>

                        <p v-if="form.errors.password" class="mt-2 text-sm text-red-600">
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <!-- Confirm password -->
                    <div>
                        <label for="password_confirmation" class="block text-sm font-semibold text-slate-700 mb-2">
                            Confirm new password
                        </label>

                        <div class="relative">
                            <input
                                id="password_confirmation"
                                v-model="form.password_confirmation"
                                :type="showConfirmation ? 'text' : 'password'"
                                autocomplete="new-password"
                                required
                                placeholder="Enter password again"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3.5 pr-14 outline-none focus:border-teal-500 focus:ring-4 focus:ring-teal-500/10"
                            />

                            <button
                                type="button"
                                @click="showConfirmation = !showConfirmation"
                                class="absolute inset-y-0 right-0 px-4 text-sm font-semibold text-teal-700"
                            >
                                {{ showConfirmation ? 'Hide' : 'Show' }}
                            </button>
                        </div>

                        <p v-if="form.errors.password_confirmation" class="mt-2 text-sm text-red-600">
                            {{ form.errors.password_confirmation }}
                        </p>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full rounded-xl bg-slate-950 px-5 py-4 font-semibold text-white hover:bg-teal-700 disabled:opacity-60"
                    >
                        {{ form.processing ? 'Updating password...' : 'Reset password' }}
                    </button>

                </form>

                <div class="mt-6 text-center">
                    <a
                        href="/login"
                        class="text-sm font-semibold text-teal-700 hover:text-teal-800"
                    >
                        ← Back to sign in
                    </a>
                </div>

            </div>
        </div>
    </div>
</template>
