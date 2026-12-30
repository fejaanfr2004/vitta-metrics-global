<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref, watch } from 'vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps({
    unit: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    canManageCategories: { type: Boolean, default: false },
});

const page = usePage();
const showForm = ref(false);
const editingId = ref(null);
const processing = ref(false);

const form = reactive({
    name: '',
    entry_type: 'income',
    dre_classification: '',
    dfc_classification: '',
    parent_id: '',
    description: '',
});

const errors = computed(() => page.props.errors ?? {});

const classificationOptions = {
    income: [
        { value: 'revenue', label: 'Gross revenue' },
        { value: 'other_income', label: 'Other income' },
    ],
    expense: [
        { value: 'discount', label: 'Discounts' },
        { value: 'variable_cost', label: 'Variable costs' },
        { value: 'operating_expense', label: 'Operating expenses' },
        { value: 'administrative_expense', label: 'Administrative expenses' },
        { value: 'commercial_expense', label: 'Commercial expenses' },
        { value: 'depreciation_amortization', label: 'Depreciation and amortization' },
        { value: 'financial_expense', label: 'Financial expenses' },
        { value: 'tax', label: 'Taxes' },
    ],
};

const availableClassifications = computed(() =>
    classificationOptions[form.entry_type] ?? []
);

const dfcOptions = [
    { value: 'operating', label: 'Operating activities' },
    { value: 'investing', label: 'Investing activities' },
    { value: 'financing', label: 'Financing activities' },
];

const classificationLabels = Object.fromEntries(
    Object.values(classificationOptions)
        .flat()
        .map(option => [option.value, option.label])
);

function classificationLabel(category, parent = null) {
    const classification =
        category.dre_classification || parent?.dre_classification || null;

    if (!classification) return 'Unclassified';

    const label = classificationLabels[classification] ?? classification;

    return category.dre_classification
        ? label
        : `${label} (inherited)`;
}

watch(() => form.entry_type, (newType) => {
    const allowed = classificationOptions[newType] ?? [];

    if (!allowed.some(option => option.value === form.dre_classification)) {
        form.dre_classification = '';
    }

    form.parent_id = '';
});

const parentOptions = computed(() => {
    return props.categories.filter(category =>
        category.parent_id === null &&
        category.entry_type === form.entry_type &&
        category.is_active &&
        category.id !== editingId.value
    );
});

const incomeCategories = computed(() =>
    props.categories.filter(category => category.entry_type === 'income')
);

const expenseCategories = computed(() =>
    props.categories.filter(category => category.entry_type === 'expense')
);

function resetForm() {
    Object.assign(form, {
        name: '',
        entry_type: 'income',
        dre_classification: '',
        dfc_classification: '',
        parent_id: '',
        description: '',
    });
}

function openCreate() {
    editingId.value = null;
    resetForm();
    showForm.value = true;
}

function openEdit(category) {
    editingId.value = category.id;

    Object.assign(form, {
        name: category.name,
        entry_type: category.entry_type,
        dre_classification: category.dre_classification ?? '',
        dfc_classification: category.dfc_classification ?? '',
        parent_id: category.parent_id ? String(category.parent_id) : '',
        description: category.description ?? '',
    });

    showForm.value = true;
}

function saveCategory() {
    if (processing.value) return;

    processing.value = true;

    const payload = {
        ...form,
        dre_classification: form.dre_classification || null,
        dfc_classification: form.dfc_classification || null,
        parent_id: form.parent_id || null,
        description: form.description || null,
    };

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            showForm.value = false;
            editingId.value = null;
            resetForm();
        },
        onFinish: () => {
            processing.value = false;
        },
    };

    if (editingId.value) {
        router.put(
            `/clinic/${props.unit.id}/finance/categories/${editingId.value}`,
            payload,
            options
        );
    } else {
        router.post(
            `/clinic/${props.unit.id}/finance/categories`,
            payload,
            options
        );
    }
}

function toggleStatus(category) {
    const action = category.is_active ? 'deactivate' : 'activate';

    if (!window.confirm(`${action.charAt(0).toUpperCase() + action.slice(1)} "${category.name}"?`)) {
        return;
    }

    router.patch(
        `/clinic/${props.unit.id}/finance/categories/${category.id}/status`,
        {},
        { preserveScroll: true }
    );
}

function categoryCount(list) {
    return list.reduce(
        (total, category) => total + 1 + (category.children?.length ?? 0),
        0
    );
}
</script>

<template>
    <Head title="Financial Categories" />

    <div class="min-h-full space-y-6 bg-slate-950 p-4 text-slate-100 sm:p-6 lg:p-8">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.22em] text-cyan-400">
                    Financial management
                </p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                    Financial categories
                </h1>
                <p class="mt-1 text-sm text-slate-400">
                    Organise income and expenses for {{ unit.name }}.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <Link
                    :href="`/clinic/${unit.id}/finance`"
                    class="rounded-xl border border-slate-700 px-4 py-2.5 text-sm font-medium text-slate-300 transition hover:bg-slate-800"
                >
                    Back to Finance
                </Link>

                <button
                    v-if="canManageCategories"
                    type="button"
                    @click="openCreate"
                    class="rounded-xl bg-cyan-500 px-4 py-2.5 text-sm font-semibold text-slate-950 transition hover:bg-cyan-400"
                >
                    + Add category
                </button>
            </div>
        </div>

        <div
            v-if="page.props.flash?.success"
            class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300"
        >
            {{ page.props.flash.success }}
        </div>

        <section
            v-if="showForm && canManageCategories"
            class="rounded-2xl border border-cyan-500/30 bg-slate-900 p-5 shadow-xl"
        >
            <div class="mb-5 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-white">
                        {{ editingId ? 'Edit category' : 'Create financial category' }}
                    </h2>
                    <p class="mt-1 text-xs text-slate-400">
                        Create a parent category or assign this category as a subcategory.
                    </p>
                </div>

                <button
                    type="button"
                    @click="showForm = false"
                    class="rounded-lg px-3 py-2 text-sm text-slate-400 hover:bg-slate-800 hover:text-white"
                >
                    Close
                </button>
            </div>

            <form @submit.prevent="saveCategory" class="space-y-4">
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-300">
                            Category name *
                        </label>
                        <input
                            v-model="form.name"
                            type="text"
                            maxlength="120"
                            required
                            placeholder="e.g. Consultations"
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white outline-none transition focus:border-cyan-400"
                        />
                        <p v-if="errors.name" class="mt-1 text-xs text-rose-400">
                            {{ errors.name }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-300">
                            Entry type *
                        </label>
                        <select
                            v-model="form.entry_type"
                            required
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white outline-none focus:border-cyan-400"
                        >
                            <option value="income">Income</option>
                            <option value="expense">Expense</option>
                        </select>
                        <p v-if="errors.entry_type" class="mt-1 text-xs text-rose-400">
                            {{ errors.entry_type }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-300">
                            Parent category
                        </label>
                        <select
                            v-model="form.parent_id"
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white outline-none focus:border-cyan-400"
                        >
                            <option value="">None — create a parent category</option>
                            <option
                                v-for="parent in parentOptions"
                                :key="parent.id"
                                :value="String(parent.id)"
                            >
                                {{ parent.name }}
                            </option>
                        </select>
                        <p v-if="errors.parent_id" class="mt-1 text-xs text-rose-400">
                            {{ errors.parent_id }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-300">
                            DRE classification
                        </label>
                        <select
                            v-model="form.dre_classification"
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white outline-none focus:border-cyan-400"
                        >
                            <option value="">Unclassified</option>
                            <option
                                v-for="option in availableClassifications"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                        <p class="mt-1 text-xs text-slate-500">
                            Choose how this category is included in the profit and loss statement.
                            Subcategories can inherit the parent classification.
                        </p>
                        <p v-if="errors.dre_classification" class="mt-1 text-xs text-rose-400">
                            {{ errors.dre_classification }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-300">
                            DFC classification
                        </label>
                        <select
                            v-model="form.dfc_classification"
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white outline-none focus:border-cyan-400"
                        >
                            <option value="">Unclassified</option>
                            <option
                                v-for="option in dfcOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                        <p class="mt-1 text-xs text-slate-500">
                            Choose the cash flow statement activity for this category.
                            Subcategories can inherit the parent classification.
                        </p>
                        <p v-if="errors.dfc_classification" class="mt-1 text-xs text-rose-400">
                            {{ errors.dfc_classification }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-300">
                            Description
                        </label>
                        <input
                            v-model="form.description"
                            type="text"
                            maxlength="500"
                            placeholder="Optional description"
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white outline-none focus:border-cyan-400"
                        />
                        <p v-if="errors.description" class="mt-1 text-xs text-rose-400">
                            {{ errors.description }}
                        </p>
                    </div>
                </div>

                <p v-if="errors.category" class="text-sm text-rose-400">
                    {{ errors.category }}
                </p>

                <div class="flex flex-wrap justify-end gap-3 border-t border-slate-800 pt-4">
                    <button
                        type="button"
                        @click="showForm = false"
                        class="rounded-xl border border-slate-700 px-5 py-2.5 text-sm text-slate-300 hover:bg-slate-800"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        :disabled="processing"
                        class="rounded-xl bg-cyan-500 px-5 py-2.5 text-sm font-semibold text-slate-950 transition hover:bg-cyan-400 disabled:opacity-50"
                    >
                        {{ processing ? 'Saving...' : (editingId ? 'Save changes' : 'Create category') }}
                    </button>
                </div>
            </form>
        </section>

        <div class="grid gap-5 xl:grid-cols-2">
            <section class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900/80">
                <div class="flex items-center justify-between border-b border-slate-800 px-5 py-4">
                    <div>
                        <h2 class="font-semibold text-emerald-300">Income categories</h2>
                        <p class="mt-1 text-xs text-slate-500">
                            Revenue classification
                        </p>
                    </div>
                    <span class="rounded-lg bg-emerald-500/10 px-3 py-1.5 text-sm font-semibold text-emerald-300">
                        {{ categoryCount(incomeCategories) }}
                    </span>
                </div>

                <div v-if="incomeCategories.length" class="divide-y divide-slate-800">
                    <div
                        v-for="category in incomeCategories"
                        :key="category.id"
                        class="p-4"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-semibold text-white">
                                        {{ category.name }}
                                    </h3>
                                    <span
                                        class="rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase"
                                        :class="category.is_active
                                            ? 'bg-emerald-500/10 text-emerald-300'
                                            : 'bg-slate-700 text-slate-400'"
                                    >
                                        {{ category.is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </div>
                                <p v-if="category.description" class="mt-1 text-xs text-slate-400">
                                    {{ category.description }}
                                </p>
                                <span class="mt-2 inline-flex rounded-full border border-cyan-500/20 bg-cyan-500/10 px-2 py-1 text-[10px] font-medium text-cyan-300">
                                    DRE: {{ classificationLabel(category) }}
                                </span>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ category.entries_count }} financial entries
                                </p>
                            </div>

                            <div v-if="canManageCategories" class="flex shrink-0 gap-2">
                                <button
                                    type="button"
                                    @click="openEdit(category)"
                                    class="rounded-lg border border-slate-700 px-3 py-1.5 text-xs text-slate-300 hover:bg-slate-800"
                                >
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    @click="toggleStatus(category)"
                                    class="rounded-lg border border-slate-700 px-3 py-1.5 text-xs text-slate-300 hover:bg-slate-800"
                                >
                                    {{ category.is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </div>
                        </div>

                        <div
                            v-if="category.children?.length"
                            class="mt-3 space-y-2 border-l border-slate-700 pl-4"
                        >
                            <div
                                v-for="child in category.children"
                                :key="child.id"
                                class="flex items-start justify-between gap-3 rounded-lg bg-slate-950/70 p-3"
                            >
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-medium text-slate-200">
                                            {{ child.name }}
                                        </span>
                                        <span
                                            class="rounded-full px-2 py-0.5 text-[10px] uppercase"
                                            :class="child.is_active
                                                ? 'bg-emerald-500/10 text-emerald-300'
                                                : 'bg-slate-700 text-slate-400'"
                                        >
                                            {{ child.is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </div>
                                    <span class="mt-2 inline-flex rounded-full border border-cyan-500/20 bg-cyan-500/10 px-2 py-1 text-[10px] font-medium text-cyan-300">
                                        DRE: {{ classificationLabel(child, category) }}
                                    </span>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ child.entries_count }} financial entries
                                    </p>
                                </div>

                                <div v-if="canManageCategories" class="flex shrink-0 gap-2">
                                    <button
                                        type="button"
                                        @click="openEdit(child)"
                                        class="text-xs text-cyan-300 hover:text-cyan-200"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        @click="toggleStatus(child)"
                                        class="text-xs text-slate-400 hover:text-white"
                                    >
                                        {{ child.is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else class="px-5 py-10 text-center text-sm text-slate-500">
                    No income categories configured.
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900/80">
                <div class="flex items-center justify-between border-b border-slate-800 px-5 py-4">
                    <div>
                        <h2 class="font-semibold text-rose-300">Expense categories</h2>
                        <p class="mt-1 text-xs text-slate-500">
                            Cost and expense classification
                        </p>
                    </div>
                    <span class="rounded-lg bg-rose-500/10 px-3 py-1.5 text-sm font-semibold text-rose-300">
                        {{ categoryCount(expenseCategories) }}
                    </span>
                </div>

                <div v-if="expenseCategories.length" class="divide-y divide-slate-800">
                    <div
                        v-for="category in expenseCategories"
                        :key="category.id"
                        class="p-4"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-semibold text-white">
                                        {{ category.name }}
                                    </h3>
                                    <span
                                        class="rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase"
                                        :class="category.is_active
                                            ? 'bg-emerald-500/10 text-emerald-300'
                                            : 'bg-slate-700 text-slate-400'"
                                    >
                                        {{ category.is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </div>
                                <p v-if="category.description" class="mt-1 text-xs text-slate-400">
                                    {{ category.description }}
                                </p>
                                <span class="mt-2 inline-flex rounded-full border border-cyan-500/20 bg-cyan-500/10 px-2 py-1 text-[10px] font-medium text-cyan-300">
                                    DRE: {{ classificationLabel(category) }}
                                </span>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ category.entries_count }} financial entries
                                </p>
                            </div>

                            <div v-if="canManageCategories" class="flex shrink-0 gap-2">
                                <button
                                    type="button"
                                    @click="openEdit(category)"
                                    class="rounded-lg border border-slate-700 px-3 py-1.5 text-xs text-slate-300 hover:bg-slate-800"
                                >
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    @click="toggleStatus(category)"
                                    class="rounded-lg border border-slate-700 px-3 py-1.5 text-xs text-slate-300 hover:bg-slate-800"
                                >
                                    {{ category.is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </div>
                        </div>

                        <div
                            v-if="category.children?.length"
                            class="mt-3 space-y-2 border-l border-slate-700 pl-4"
                        >
                            <div
                                v-for="child in category.children"
                                :key="child.id"
                                class="flex items-start justify-between gap-3 rounded-lg bg-slate-950/70 p-3"
                            >
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-medium text-slate-200">
                                            {{ child.name }}
                                        </span>
                                        <span
                                            class="rounded-full px-2 py-0.5 text-[10px] uppercase"
                                            :class="child.is_active
                                                ? 'bg-emerald-500/10 text-emerald-300'
                                                : 'bg-slate-700 text-slate-400'"
                                        >
                                            {{ child.is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </div>
                                    <span class="mt-2 inline-flex rounded-full border border-cyan-500/20 bg-cyan-500/10 px-2 py-1 text-[10px] font-medium text-cyan-300">
                                        DRE: {{ classificationLabel(child, category) }}
                                    </span>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ child.entries_count }} financial entries
                                    </p>
                                </div>

                                <div v-if="canManageCategories" class="flex shrink-0 gap-2">
                                    <button
                                        type="button"
                                        @click="openEdit(child)"
                                        class="text-xs text-cyan-300 hover:text-cyan-200"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        @click="toggleStatus(child)"
                                        class="text-xs text-slate-400 hover:text-white"
                                    >
                                        {{ child.is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else class="px-5 py-10 text-center text-sm text-slate-500">
                    No expense categories configured.
                </div>
            </section>
        </div>

        <p class="text-xs leading-relaxed text-slate-500">
            Categories used by financial entries are retained. Deactivation prevents
            future use without removing historical classifications.
        </p>
    </div>
</template>
