
<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';

const showPassword = ref(false);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post('/login');
};
</script>

<template>
    <Head title="Sign In | Vitta Metrics Global" />

    <div class="min-h-screen bg-slate-50 flex">

        <!-- Left branding panel -->
        <aside class="hidden lg:flex lg:w-1/2 bg-slate-950 text-white p-12 flex-col justify-between relative overflow-hidden">

            <div class="absolute -top-32 -right-32 w-96 h-96 rounded-full bg-teal-500/10 blur-3xl"></div>
            <div class="absolute -bottom-32 -left-32 w-96 h-96 rounded-full bg-blue-500/10 blur-3xl"></div>

            <div class="relative z-10 flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-teal-400 flex items-center justify-center text-slate-950 font-bold text-xl">
                    V
                </div>

                <div>
                    <h1 class="text-xl font-bold tracking-wide">VITTA METRICS</h1>
                    <p class="text-xs text-slate-400 tracking-widest">
                        GLOBAL HEALTHCARE INTELLIGENCE
                    </p>
                </div>
            </div>

            <div class="relative z-10 max-w-xl">
                <div class="inline-flex items-center gap-2 rounded-full border border-teal-400/30 bg-teal-400/10 px-4 py-2 text-sm text-teal-300 mb-8">
                    <span class="w-2 h-2 rounded-full bg-teal-400"></span>
                    Smarter healthcare management
                </div>

                <h2 class="text-5xl xl:text-6xl font-bold leading-tight">
                    Better insights.<br />
                    <span class="text-teal-400">Better healthcare.</span>
                </h2>

                <p class="mt-6 text-lg leading-8 text-slate-400">
                    One connected platform to manage clinics, understand performance
                    and make informed decisions with confidence.
                </p>

                <div class="grid grid-cols-2 gap-4 mt-12">
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                        <p class="text-2xl font-bold text-teal-400">Unified</p>
                        <p class="text-sm text-slate-400 mt-1">Clinic operations</p>
                    </div>

                    <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                        <p class="text-2xl font-bold text-teal-400">Insightful</p>
                        <p class="text-sm text-slate-400 mt-1">Business intelligence</p>
                    </div>
                </div>
            </div>

            <p class="relative z-10 text-sm text-slate-500">
                © 2026 Vitta Metrics Global. All rights reserved.
            </p>
        </aside>

        <!-- Login panel -->
        <main class="flex-1 flex items-center justify-center px-6 py-12">
            <div class="w-full max-w-md">

                <div class="lg:hidden flex items-center gap-3 mb-12">
                    <div class="w-11 h-11 rounded-xl bg-teal-500 flex items-center justify-center text-white font-bold text-xl">
                        V
                    </div>

                    <div>
                        <h1 class="text-lg font-bold text-slate-900">VITTA METRICS</h1>
                        <p class="text-xs text-slate-500 tracking-wider">
                            GLOBAL HEALTHCARE INTELLIGENCE
                        </p>
                    </div>
                </div>

                <div class="mb-9">
                    <p class="text-sm font-semibold uppercase tracking-widest text-teal-600 mb-3">
                        Welcome back
                    </p>

                    <h2 class="text-3xl font-bold text-slate-900">
                        Sign in to your account
                    </h2>

                    <p class="mt-3 text-slate-500">
                        Enter your credentials to access your workspace.
                    </p>
                </div>

                <form @submit.prevent="submit" class="space-y-6">

                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-sm font-semibold text-slate-700 mb-2">
                            Email address
                        </label>

                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            autocomplete="username"
                            required
                            autofocus
                            placeholder="name@company.com"
                            class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3.5 text-slate-900 outline-none transition focus:border-teal-500 focus:ring-4 focus:ring-teal-500/10"
                            :class="{ 'border-red-500': form.errors.email }"
                        />

                        <p v-if="form.errors.email" class="mt-2 text-sm text-red-600">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <!-- Password -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label for="password" class="block text-sm font-semibold text-slate-700">
                                Password
                            </label>

                            <a
                                href="/forgot-password"
                                class="text-sm font-semibold text-teal-700 hover:text-teal-800"
                            >
                                Forgot password?
                            </a>
                        </div>

                        <div class="relative">
                            <input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                autocomplete="current-password"
                                required
                                placeholder="Enter your password"
                                class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3.5 pr-14 text-slate-900 outline-none transition focus:border-teal-500 focus:ring-4 focus:ring-teal-500/10"
                                :class="{ 'border-red-500': form.errors.password }"
                            />

                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                :aria-pressed="showPassword"
                                class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-500 hover:text-teal-700 focus:outline-none"
                            >
                                <svg
                                    v-if="!showPassword"
                                    xmlns="http://www.w3.org/2000/svg"
                                    class="h-5 w-5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M2.25 12s3.5-7 9.75-7 9.75 7 9.75 7-3.5 7-9.75 7-9.75-7-9.75-7z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>

                                <svg
                                    v-else
                                    xmlns="http://www.w3.org/2000/svg"
                                    class="h-5 w-5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M3 3l18 18M10.58 10.59a2 2 0 002.83 2.83M9.88 5.12A10.8 10.8 0 0112 5c6.25 0 9.75 7 9.75 7a16.6 16.6 0 01-3.1 3.93M6.23 6.23C3.7 8.03 2.25 12 2.25 12s3.5 7 9.75 7c1.2 0 2.3-.25 3.3-.66" />
                                </svg>
                            </button>
                        </div>

                        <p v-if="form.errors.password" class="mt-2 text-sm text-red-600">
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <!-- Remember me -->
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input
                            v-model="form.remember"
                            type="checkbox"
                            class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500"
                        />

                        <span class="text-sm text-slate-600">Remember me</span>
                    </label>

                    <!-- Submit -->
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full rounded-xl bg-slate-950 px-5 py-4 font-semibold text-white transition hover:bg-teal-700 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {{ form.processing ? 'Signing in...' : 'Sign in to workspace' }}
                    </button>
                </form>

                <div class="mt-8 rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-sm text-slate-600 text-center">
                        Need access to Vitta Metrics Global?
                        <br />
                        <span class="font-semibold text-slate-800">
                            Contact your platform administrator.
                        </span>
                    </p>
                </div>

                <p class="mt-8 text-center text-xs text-slate-400">
                    Secure healthcare management platform
                </p>

            </div>
        </main>
    </div>
</template>
