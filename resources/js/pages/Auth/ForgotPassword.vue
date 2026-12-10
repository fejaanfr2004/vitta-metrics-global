
<script setup>
import { useForm, Head } from '@inertiajs/vue3';

const form = useForm({
    email: '',
});

const submit = () => {
    form.post('/forgot-password');
};
</script>

<template>
    <Head title="Forgot Password | Vitta Metrics Global" />

    <div class="min-h-screen flex items-center justify-center bg-slate-50 px-6 py-12">
        <div class="w-full max-w-md">

            <div class="text-center mb-8">
                <div class="mx-auto w-14 h-14 rounded-2xl bg-teal-500 flex items-center justify-center text-white font-bold text-2xl">
                    V
                </div>

                <h1 class="mt-5 text-2xl font-bold text-slate-900">
                    Forgot your password?
                </h1>

                <p class="mt-3 text-slate-500">
                    Enter your registered email address. We'll send you a link to reset your password.
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">

                <div
                    v-if="form.recentlySuccessful"
                    class="mb-5 rounded-xl bg-teal-50 border border-teal-200 p-4 text-sm text-teal-800"
                >
                    If an account exists with that email address, a password reset link has been sent.
                </div>

                <form @submit.prevent="submit" class="space-y-5">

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
                            autofocus
                            placeholder="name@company.com"
                            class="w-full rounded-xl border border-slate-200 px-4 py-3.5 outline-none focus:border-teal-500 focus:ring-4 focus:ring-teal-500/10"
                            :class="{ 'border-red-500': form.errors.email }"
                        />

                        <p v-if="form.errors.email" class="mt-2 text-sm text-red-600">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full rounded-xl bg-slate-950 px-5 py-4 font-semibold text-white hover:bg-teal-700 disabled:opacity-60"
                    >
                        {{ form.processing ? 'Sending...' : 'Send reset link' }}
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

            <p class="mt-8 text-center text-xs text-slate-400">
                Vitta Metrics Global · Secure healthcare management
            </p>
        </div>
    </div>
</template>
