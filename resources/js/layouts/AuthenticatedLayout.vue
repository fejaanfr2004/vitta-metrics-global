<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';

const page = usePage();
const menuOpen = ref(false);

const user = computed(() => page.props.auth?.user ?? null);
const workspace = computed(() => page.props.workspace ?? {});
const isPlatformAdmin = computed(
    () => user.value?.is_platform_administrator === true
);

const dashboardUrl = computed(
    () => workspace.value.dashboard_url ?? '/dashboard'
);

const patientsUrl = computed(() => {
    const unitId = workspace.value.unit?.id;

    return unitId ? `/clinic/${unitId}/patients` : null;
});

const staffUrl = computed(() => {
    const unitId = workspace.value.unit?.id;

    return unitId ? `/clinic/${unitId}/staff` : null;
});

const appointmentsUrl = computed(() => {
    const unitId = workspace.value.unit?.id;

    return unitId ? `/clinic/${unitId}/appointments` : null;
});

const crmUrl = computed(() => {
    const unitId = workspace.value.unit?.id;
    return unitId ? `/clinic/${unitId}/crm` : null;
});

const recallUrl = computed(() => {
    const unitId = workspace.value.unit?.id;
    return unitId ? `/clinic/${unitId}/crm/recall` : null;
});

const marketingUrl = computed(() => {
    const unitId = workspace.value.unit?.id;
    return unitId ? `/clinic/${unitId}/crm/marketing` : null;
});

const surveysUrl = computed(() => {
    const unitId = workspace.value.unit?.id;
    return unitId ? `/clinic/${unitId}/crm/surveys` : null;
});

const marketingPerformanceUrl = computed(() => {
    const unitId = workspace.value.unit?.id;
    return unitId ? `/clinic/${unitId}/crm/marketing/performance` : null;
});

const canViewCrm = computed(
    () => workspace.value.can_view_crm === true
);

const canViewAppointments = computed(
    () => workspace.value.can_view_appointments === true
);

const canManageStaff = computed(
    () => workspace.value.can_manage_staff === true
);

function signOut() {
    router.post('/logout');
}
</script>

<template>
    <Head>
        <title>Vitta Metrics Global</title>
    </Head>

    <div class="min-h-screen bg-slate-100">
        <header class="sticky top-0 z-40 border-b border-slate-800 bg-slate-950 text-white shadow-lg">
            <div class="mx-auto flex min-h-20 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6">

                <Link :href="dashboardUrl" class="flex shrink-0 items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-teal-400 text-xl font-bold text-slate-950">
                        V
                    </div>

                    <div>
                        <p class="text-base font-bold tracking-wide">
                            VITTA METRICS
                        </p>
                        <p class="text-[10px] tracking-widest text-slate-400">
                            GLOBAL HEALTHCARE INTELLIGENCE
                        </p>
                    </div>
                </Link>

                <button
                    type="button"
                    class="rounded-lg border border-slate-700 px-3 py-2 text-sm md:hidden"
                    @click="menuOpen = !menuOpen"
                    :aria-expanded="menuOpen"
                >
                    {{ menuOpen ? 'Close' : 'Menu' }}
                </button>

                <nav class="hidden items-center gap-2 md:flex">
                    <Link
                        :href="dashboardUrl"
                        class="rounded-lg px-3 py-2 text-sm text-slate-300 transition hover:bg-slate-800 hover:text-white"
                    >
                        Dashboard
                    </Link>

                    <Link
                        v-if="!isPlatformAdmin && patientsUrl"
                        :href="patientsUrl"
                        class="rounded-lg px-3 py-2 text-sm text-slate-300 transition hover:bg-slate-800 hover:text-white"
                    >
                        Patients
                    </Link>

                    <Link
                        v-if="!isPlatformAdmin && canManageStaff && staffUrl"
                        :href="staffUrl"
                        class="rounded-lg px-3 py-2 text-sm text-slate-300 transition hover:bg-slate-800 hover:text-white"
                    >
                        Staff
                    </Link>

                    <Link
                        v-if="!isPlatformAdmin && canViewAppointments && appointmentsUrl"
                        :href="appointmentsUrl"
                        class="rounded-lg px-3 py-2 text-sm text-slate-300 transition hover:bg-slate-800 hover:text-white"
                    >
                        Appointments
                    </Link>

                    <Link
                        v-if="!isPlatformAdmin && canViewCrm && crmUrl"
                        :href="crmUrl"
                        class="rounded-lg px-3 py-2 text-sm text-slate-300 transition hover:bg-slate-800 hover:text-white"
                    >
                        Patient CRM
                    </Link>

                    <Link
                        v-if="!isPlatformAdmin && canViewCrm && recallUrl"
                        :href="recallUrl"
                        class="rounded-lg px-3 py-2 text-sm text-slate-300 transition hover:bg-slate-800 hover:text-white"
                    >
                        Patient Recall
                    </Link>

                    <Link
                        v-if="!isPlatformAdmin && canViewCrm && marketingUrl"
                        :href="marketingUrl"
                        class="rounded-lg px-3 py-2 text-sm text-slate-300 transition hover:bg-slate-800 hover:text-white"
                    >
                        Birthday & Campaigns
                    </Link>

                    <Link
                        v-if="!isPlatformAdmin && canViewCrm && surveysUrl"
                        :href="surveysUrl"
                        class="rounded-lg px-3 py-2 text-sm text-slate-300 transition hover:bg-slate-800 hover:text-white"
                    >
                        NPS & Surveys
                    </Link>

                    <Link
                        v-if="!isPlatformAdmin && canViewCrm && marketingPerformanceUrl"
                        :href="marketingPerformanceUrl"
                        class="rounded-lg px-3 py-2 text-sm text-slate-300 transition hover:bg-slate-800 hover:text-white"
                    >
                        Marketing Performance
                    </Link>

                    <div class="mx-2 h-8 border-l border-slate-700"></div>

                    <div class="max-w-44">
                        <p class="truncate text-sm font-semibold">
                            {{ user?.name ?? 'User' }}
                        </p>
                        <p class="truncate text-xs text-slate-400">
                            {{ workspace.unit?.name ?? (isPlatformAdmin ? 'Platform Administrator' : user?.email) }}
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="signOut"
                        class="rounded-lg bg-teal-500 px-4 py-2 text-sm font-semibold text-slate-950 transition hover:bg-teal-400"
                    >
                        Sign out
                    </button>
                </nav>
            </div>

            <nav
                v-if="menuOpen"
                class="space-y-1 border-t border-slate-800 bg-slate-950 px-4 py-4 md:hidden"
            >
                <Link :href="dashboardUrl" @click="menuOpen = false" class="block rounded-lg px-3 py-3 text-sm text-slate-200 hover:bg-slate-800">
                    Dashboard
                </Link>

                <Link
                    v-if="!isPlatformAdmin && patientsUrl"
                    :href="patientsUrl"
                    @click="menuOpen = false"
                    class="block rounded-lg px-3 py-3 text-sm text-slate-200 hover:bg-slate-800"
                >
                    Patients
                </Link>

                <Link
                    v-if="!isPlatformAdmin && canManageStaff && staffUrl"
                    :href="staffUrl"
                    @click="menuOpen = false"
                    class="block rounded-lg px-3 py-3 text-sm text-slate-200 hover:bg-slate-800"
                >
                    Staff Management
                </Link>

                <Link
                    v-if="!isPlatformAdmin && canViewAppointments && appointmentsUrl"
                    :href="appointmentsUrl"
                    @click="menuOpen = false"
                    class="block rounded-lg px-3 py-3 text-sm text-slate-200 hover:bg-slate-800"
                >
                    Appointment Management
                </Link>

                <Link
                    v-if="!isPlatformAdmin && canViewCrm && crmUrl"
                    :href="crmUrl"
                    @click="menuOpen = false"
                    class="block rounded-lg px-3 py-3 text-sm text-slate-200 hover:bg-slate-800"
                >
                    Patient CRM
                </Link>

                <Link
                    v-if="!isPlatformAdmin && canViewCrm && recallUrl"
                    :href="recallUrl"
                    @click="menuOpen = false"
                    class="block rounded-lg px-3 py-3 text-sm text-slate-200 hover:bg-slate-800"
                >
                    Patient Recall & Outreach
                </Link>

                <Link
                    v-if="!isPlatformAdmin && canViewCrm && marketingUrl"
                    :href="marketingUrl"
                    @click="menuOpen = false"
                    class="block rounded-lg px-3 py-3 text-sm text-slate-200 hover:bg-slate-800"
                >
                    Birthday Reminders & Campaigns
                </Link>

                <Link
                    v-if="!isPlatformAdmin && canViewCrm && surveysUrl"
                    :href="surveysUrl"
                    @click="menuOpen = false"
                    class="block rounded-lg px-3 py-3 text-sm text-slate-200 hover:bg-slate-800"
                >
                    NPS & Patient Surveys
                </Link>

                <Link
                    v-if="!isPlatformAdmin && canViewCrm && marketingPerformanceUrl"
                    :href="marketingPerformanceUrl"
                    @click="menuOpen = false"
                    class="block rounded-lg px-3 py-3 text-sm text-slate-200 hover:bg-slate-800"
                >
                    Marketing Performance
                </Link>

                <div class="border-t border-slate-800 pt-3">
                    <p class="px-3 text-sm font-semibold text-white">
                        {{ user?.name ?? 'User' }}
                    </p>
                    <p class="px-3 text-xs text-slate-400">
                        {{ workspace.unit?.name ?? user?.email }}
                    </p>
                </div>

                <button
                    type="button"
                    @click="signOut"
                    class="mt-2 w-full rounded-lg bg-teal-500 px-4 py-3 text-left text-sm font-semibold text-slate-950 hover:bg-teal-400"
                >
                    Sign out
                </button>
            </nav>
        </header>

        <main class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6">
            <slot />
        </main>

        <footer class="border-t border-slate-200 bg-white px-4 py-5 text-center text-xs text-slate-500">
            © 2026 Vitta Metrics Global. All rights reserved.
        </footer>
    </div>
</template>
