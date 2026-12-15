<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';

const page = usePage();

const collapsed = ref(false);
const mobileOpen = ref(false);

const user = computed(() => page.props.auth?.user ?? null);
const workspace = computed(() => page.props.workspace ?? {});

const isPlatformAdmin = computed(
    () => user.value?.is_platform_administrator === true
);

const dashboardUrl = computed(
    () => workspace.value.dashboard_url ?? '/dashboard'
);

const unitId = computed(() => workspace.value.unit?.id);

const navItems = computed(() => [
    {
        label: 'Dashboard',
        short: 'DB',
        icon: '▦',
        href: dashboardUrl.value,
        visible: true,
        exact: true,
    },
    {
        label: 'Patients',
        short: 'PT',
        icon: '♙',
        href: unitId.value ? `/clinic/${unitId.value}/patients` : null,
        visible: !isPlatformAdmin.value,
    },
    {
        label: 'Staff Management',
        short: 'ST',
        icon: '♧',
        href: unitId.value ? `/clinic/${unitId.value}/staff` : null,
        visible: !isPlatformAdmin.value && workspace.value.can_manage_staff === true,
    },
    {
        label: 'Appointments',
        short: 'AP',
        icon: '▣',
        href: unitId.value ? `/clinic/${unitId.value}/appointments` : null,
        visible: !isPlatformAdmin.value && workspace.value.can_view_appointments === true,
    },
    {
        label: 'Patient CRM',
        short: 'CRM',
        icon: '◇',
        href: unitId.value ? `/clinic/${unitId.value}/crm` : null,
        visible: !isPlatformAdmin.value && workspace.value.can_view_crm === true,
    },
    {
        label: 'Patient Recall',
        short: 'RC',
        icon: '↻',
        href: unitId.value ? `/clinic/${unitId.value}/crm/recall` : null,
        visible: !isPlatformAdmin.value && workspace.value.can_view_crm === true,
    },
    {
        label: 'Birthday & Campaigns',
        short: 'MK',
        icon: '✧',
        href: unitId.value ? `/clinic/${unitId.value}/crm/marketing` : null,
        visible: !isPlatformAdmin.value && workspace.value.can_view_crm === true,
    },
    {
        label: 'NPS & Surveys',
        short: 'NP',
        icon: '◎',
        href: unitId.value ? `/clinic/${unitId.value}/crm/surveys` : null,
        visible: !isPlatformAdmin.value && workspace.value.can_view_crm === true,
    },
    {
        label: 'Marketing Performance',
        short: 'ROI',
        icon: '↗',
        href: unitId.value ? `/clinic/${unitId.value}/crm/marketing/performance` : null,
        visible: !isPlatformAdmin.value && workspace.value.can_view_crm === true,
    },
    {
        label: 'Finance',
        short: 'FIN',
        icon: '₹',
        href: unitId.value ? `/clinic/${unitId.value}/finance` : null,
        visible: !isPlatformAdmin.value && workspace.value.can_view_finance === true,
    },
]);

const visibleItems = computed(
    () => navItems.value.filter(item => item.visible && item.href)
);

const currentUserRole = computed(() =>
    isPlatformAdmin.value ? 'Platform Administrator' : 'Clinic Workspace'
);

function isActive(item) {
    const current = page.url.split('?')[0];

    if (item.exact) {
        return current === item.href;
    }

    return current === item.href || current.startsWith(`${item.href}/`);
}

function navigateMobile() {
    mobileOpen.value = false;
}

function signOut() {
    router.post('/logout');
}
</script>

<template>
    <Head>
        <title>Vitta Metrics Global</title>
    </Head>

    <div class="min-h-screen bg-slate-100">

        <!-- Mobile top bar -->
        <header class="sticky top-0 z-40 flex h-16 items-center justify-between border-b border-slate-800 bg-slate-950 px-4 text-white shadow-lg lg:hidden">
            <Link :href="dashboardUrl" class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-400 text-xl font-black text-slate-950 shadow-lg shadow-teal-500/20">
                    V
                </div>
                <div>
                    <p class="text-sm font-black tracking-wider">VITTA METRICS</p>
                    <p class="text-[9px] tracking-[0.2em] text-slate-400">GLOBAL HEALTHCARE</p>
                </div>
            </Link>

            <button
                type="button"
                @click="mobileOpen = !mobileOpen"
                class="flex h-10 w-10 items-center justify-center rounded-xl border border-slate-700 bg-slate-900 text-xl transition hover:border-teal-400 hover:bg-teal-400 hover:text-slate-950 active:scale-90"
                :aria-label="mobileOpen ? 'Close navigation' : 'Open navigation'"
                :aria-expanded="mobileOpen"
            >
                {{ mobileOpen ? '✕' : '☰' }}
            </button>
        </header>

        <div class="flex min-h-screen">

            <!-- Desktop sidebar -->
            <aside
                class="sticky top-0 hidden h-screen shrink-0 flex-col overflow-hidden border-r border-slate-800 bg-gradient-to-b from-slate-950 via-slate-950 to-[#071d2b] text-white shadow-2xl transition-all duration-300 ease-in-out lg:flex"
                :class="collapsed ? 'w-[88px]' : 'w-[280px]'"
            >
                <!-- Brand -->
                <div class="flex h-24 shrink-0 items-center gap-3 border-b border-white/10 px-5">
                    <Link :href="dashboardUrl" class="flex min-w-0 items-center gap-3">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-teal-300 to-teal-500 text-2xl font-black text-slate-950 shadow-lg shadow-teal-500/20 transition duration-300 hover:rotate-6 hover:scale-110">
                            V
                        </div>

                        <div v-if="!collapsed" class="min-w-0">
                            <p class="whitespace-nowrap text-base font-black tracking-wider">VITTA METRICS</p>
                            <p class="mt-1 whitespace-nowrap text-[9px] tracking-[0.19em] text-teal-300">
                                GLOBAL HEALTHCARE
                            </p>
                        </div>
                    </Link>
                </div>

                <!-- Workspace heading -->
                <div v-if="!collapsed" class="px-5 pb-3 pt-6">
                    <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-slate-500">
                        Workspace navigation
                    </p>
                </div>

                <div v-else class="px-3 pb-3 pt-6 text-center text-[9px] font-bold tracking-widest text-slate-600">
                    MENU
                </div>

                <!-- Navigation -->
                <nav class="min-h-0 flex-1 space-y-1 overflow-y-auto overflow-x-hidden px-3 pb-5">
                    <Link
                        v-for="item in visibleItems"
                        :key="item.label"
                        :href="item.href"
                        class="group relative flex items-center gap-3 overflow-hidden rounded-xl px-3 py-3 transition-all duration-200 ease-out hover:translate-x-1 hover:bg-white/[0.07] active:scale-[0.97]"
                        :class="isActive(item)
                            ? 'bg-gradient-to-r from-teal-400/20 to-teal-400/[0.04] text-teal-300 shadow-lg shadow-teal-950/30 ring-1 ring-teal-400/20'
                            : 'text-slate-400 hover:text-white'"
                        :title="collapsed ? item.label : undefined"
                        @click="navigateMobile"
                    >
                        <!-- Active indicator -->
                        <span
                            v-if="isActive(item)"
                            class="absolute bottom-2 left-0 top-2 w-1 rounded-r-full bg-teal-400 shadow-[0_0_12px_rgba(45,212,191,0.9)]"
                        ></span>

                        <!-- Icon -->
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-xl transition-all duration-200 group-hover:scale-110"
                            :class="isActive(item)
                                ? 'bg-teal-400 text-slate-950 shadow-lg shadow-teal-500/20'
                                : 'bg-white/[0.06] text-slate-300 group-hover:bg-teal-400/15 group-hover:text-teal-300'"
                        >
                            {{ item.icon }}
                        </span>

                        <span v-if="!collapsed" class="min-w-0 flex-1 truncate text-[13px] font-semibold tracking-wide">
                            {{ item.label }}
                        </span>

                        <span
                            v-if="!collapsed && isActive(item)"
                            class="h-2 w-2 shrink-0 rounded-full bg-teal-300 shadow-[0_0_10px_rgba(45,212,191,0.9)]"
                        ></span>

                        <span
                            v-if="collapsed"
                            class="pointer-events-none absolute left-full z-50 ml-3 whitespace-nowrap rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-xs font-semibold text-white opacity-0 shadow-xl transition-opacity group-hover:opacity-100"
                        >
                            {{ item.label }}
                        </span>
                    </Link>
                </nav>

                <!-- Collapse button -->
                <div class="shrink-0 border-t border-white/10 p-3">
                    <button
                        type="button"
                        @click="collapsed = !collapsed"
                        class="flex w-full items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold text-slate-400 transition-all duration-200 hover:bg-teal-400/10 hover:text-teal-300 active:scale-95"
                    >
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/[0.06] text-lg transition-transform duration-300">
                            {{ collapsed ? '⇥' : '⇤' }}
                        </span>
                        <span v-if="!collapsed">Collapse sidebar</span>
                    </button>
                </div>

                <!-- User profile -->
                <div class="shrink-0 border-t border-white/10 bg-black/20 p-3">
                    <div class="flex items-center gap-3 rounded-xl p-2 transition hover:bg-white/[0.05]">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-teal-300/40 bg-gradient-to-br from-teal-300 to-cyan-500 font-black text-slate-950 shadow-lg shadow-teal-500/10">
                            {{ (user?.name ?? 'U').charAt(0).toUpperCase() }}
                        </div>

                        <div v-if="!collapsed" class="min-w-0 flex-1">
                            <p class="truncate text-xs font-bold text-white">
                                {{ user?.name ?? 'User' }}
                            </p>
                            <p class="mt-1 truncate text-[10px] text-slate-400">
                                {{ workspace.unit?.name ?? currentUserRole }}
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="signOut"
                        class="mt-2 flex w-full items-center gap-3 rounded-xl border border-transparent px-3 py-3 text-sm font-semibold text-rose-300 transition-all duration-200 hover:border-rose-400/20 hover:bg-rose-500/10 hover:text-rose-200 active:scale-95"
                        :title="collapsed ? 'Sign out' : undefined"
                    >
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rose-400/10 text-lg transition group-hover:scale-110">
                            ↪
                        </span>
                        <span v-if="!collapsed">Sign out</span>
                    </button>
                </div>
            </aside>

            <!-- Mobile drawer backdrop -->
            <Transition name="fade">
                <div
                    v-if="mobileOpen"
                    class="fixed inset-0 z-40 bg-slate-950/70 backdrop-blur-sm lg:hidden"
                    @click="mobileOpen = false"
                ></div>
            </Transition>

            <!-- Mobile sidebar -->
            <Transition name="drawer">
                <aside
                    v-if="mobileOpen"
                    class="fixed bottom-0 left-0 top-16 z-50 flex w-[min(84vw,310px)] flex-col border-r border-slate-800 bg-gradient-to-b from-slate-950 to-[#071d2b] text-white shadow-2xl lg:hidden"
                >
                    <div class="border-b border-white/10 p-5">
                        <p class="text-sm font-black tracking-wider">VITTA METRICS</p>
                        <p class="mt-1 text-[9px] tracking-[0.2em] text-teal-300">GLOBAL HEALTHCARE INTELLIGENCE</p>
                    </div>

                    <nav class="flex-1 space-y-1 overflow-y-auto p-3">
                        <Link
                            v-for="item in visibleItems"
                            :key="item.label"
                            :href="item.href"
                            @click="navigateMobile"
                            class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition-all duration-200 active:scale-[0.97]"
                            :class="isActive(item)
                                ? 'bg-teal-400/15 text-teal-300 ring-1 ring-teal-400/20'
                                : 'text-slate-300 hover:translate-x-1 hover:bg-white/[0.07] hover:text-white'"
                        >
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/[0.06] text-xl">
                                {{ item.icon }}
                            </span>
                            {{ item.label }}
                            <span v-if="isActive(item)" class="ml-auto h-2 w-2 rounded-full bg-teal-300"></span>
                        </Link>
                    </nav>

                    <div class="border-t border-white/10 p-4">
                        <p class="truncate text-sm font-bold">{{ user?.name ?? 'User' }}</p>
                        <p class="mt-1 truncate text-xs text-slate-400">
                            {{ workspace.unit?.name ?? currentUserRole }}
                        </p>
                        <button
                            type="button"
                            @click="signOut"
                            class="mt-4 w-full rounded-xl bg-rose-500/10 px-4 py-3 text-left text-sm font-bold text-rose-300 transition hover:bg-rose-500/20 active:scale-95"
                        >
                            ↪ Sign out
                        </button>
                    </div>
                </aside>
            </Transition>

            <!-- Main content -->
            <div class="flex min-h-screen min-w-0 flex-1 flex-col">
                <main class="mx-auto w-full max-w-[1600px] flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                    <slot />
                </main>

                <footer class="border-t border-slate-200 bg-white px-4 py-5 text-center text-xs text-slate-500">
                    © 2026 Vitta Metrics Global. All rights reserved.
                    <span class="mx-1 text-teal-500">•</span>
                    <span class="font-semibold text-slate-600">Healthcare intelligence, connected.</span>
                </footer>
            </div>
        </div>
    </div>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 220ms ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

.drawer-enter-active,
.drawer-leave-active {
    transition: transform 260ms cubic-bezier(0.2, 0.8, 0.2, 1);
}

.drawer-enter-from,
.drawer-leave-to {
    transform: translateX(-100%);
}
</style>
